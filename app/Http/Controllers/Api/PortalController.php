<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Libro;
use App\Models\Prestamo;
use App\Models\Reserva;
use App\Models\Socio;
use App\Models\User;
use App\Services\Reservas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Portal web del socio: sus préstamos, renovaciones y reservas.
 * Usa el guard "socio", independiente de la sesión del personal.
 */
class PortalController extends Controller
{
    private const LIBRO = 'libro:id,titulo,autor_id,categoria_id,portada_url,ejemplares_disponibles,ejemplares_total,ubicacion';

    public function __construct(private Reservas $reservas)
    {
    }

    // ---------------------------------------------------------------- Sesión

    public function login(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'usuario' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        $campo = str_contains($datos['usuario'], '@') ? 'email' : 'documento';

        $ok = Auth::guard('socio')->attempt(
            [$campo => trim($datos['usuario']), 'password' => $datos['password'], 'activo' => true],
            $request->boolean('remember'),
        );

        if (! $ok) {
            // ¿Es una cuenta del personal? Solo se avisa si la contraseña es correcta,
            // para no revelar qué correos existen.
            $personal = User::where('email', trim($datos['usuario']))->first();
            if ($personal && Hash::check($datos['password'], $personal->password)) {
                return response()->json([
                    'message' => 'Esta es una cuenta del personal. Entra por el acceso del panel de gestión.',
                    'errors' => ['usuario' => ['Esta es una cuenta del personal. Entra por el acceso del panel de gestión.']],
                    'es_personal' => true,
                ], 422);
            }

            throw ValidationException::withMessages([
                'usuario' => 'Correo o contraseña incorrectos.',
            ]);
        }

        $request->session()->regenerate();

        return response()->json(['socio' => $this->datosSocio(Auth::guard('socio')->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('socio')->logout();

        // Si nadie del personal usa esta misma sesión, se invalida por completo
        if (! Auth::guard('web')->check()) {
            $request->session()->invalidate();
        }
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Sesión cerrada']);
    }

    /** Devuelve 200 con socio = null si no hay sesión (evita 401 en cada visita). */
    public function me(): JsonResponse
    {
        $socio = Auth::guard('socio')->user();

        return response()->json(['socio' => $socio ? $this->datosSocio($socio) : null]);
    }

    public function cambiarPassword(Request $request): JsonResponse
    {
        $socio = $this->socio();

        $datos = $request->validate([
            'actual' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        if (! Hash::check($datos['actual'], $socio->password)) {
            throw ValidationException::withMessages(['actual' => 'La contraseña actual no es correcta.']);
        }

        $socio->update(['password' => $datos['password']]);

        return response()->json(['message' => 'Contraseña actualizada.']);
    }

    // ---------------------------------------------------------------- Mi cuenta

    public function resumen(): JsonResponse
    {
        $socio = $this->socio();
        $relacionLibro = [self::LIBRO, 'libro.autor:id,nombre', 'libro.categoria:id,nombre'];

        $activos = $socio->prestamos()->activos()->with($relacionLibro)
            ->orderBy('fecha_devolucion_prevista')->get()
            ->map(fn (Prestamo $p) => $this->conRenovacion($p, $socio));

        $historial = $socio->prestamos()->where('estado', Prestamo::ESTADO_DEVUELTO)
            ->with($relacionLibro)->orderByDesc('fecha_devolucion')->limit(30)->get();

        $reservas = $socio->reservas()
            ->with($relacionLibro)
            ->where(fn ($q) => $q->vigentes()->orWhere('updated_at', '>=', now()->subDays(30)))
            ->orderByRaw("CASE estado WHEN 'disponible' THEN 0 WHEN 'pendiente' THEN 1 ELSE 2 END")
            ->latest('updated_at')
            ->get()
            ->map(fn (Reserva $r) => [...$r->toArray(), 'posicion' => $r->posicion()]);

        $leidos = $socio->prestamos()->where('estado', Prestamo::ESTADO_DEVUELTO);

        return response()->json([
            'socio' => $this->datosSocio($socio),
            'prestamos' => $activos,
            'historial' => $historial,
            'reservas' => $reservas,
            'estadisticas' => [
                'leidos' => (clone $leidos)->count(),
                'leidos_este_anio' => (clone $leidos)->whereYear('fecha_devolucion', now()->year)->count(),
                'categoria_favorita' => DB::table('prestamos')
                    ->join('libros', 'libros.id', '=', 'prestamos.libro_id')
                    ->join('categorias', 'categorias.id', '=', 'libros.categoria_id')
                    ->where('prestamos.socio_id', $socio->id)
                    ->groupBy('categorias.nombre')
                    ->orderByRaw('COUNT(*) DESC')
                    ->value('categorias.nombre'),
                'socio_desde' => $socio->created_at?->year,
            ],
            'reglas' => [
                'max_prestamos' => Socio::MAX_PRESTAMOS_ACTIVOS,
                'max_reservas' => config('biblioteca.max_reservas'),
                'max_renovaciones' => config('biblioteca.max_renovaciones'),
                'dias_prestamo' => config('biblioteca.dias_prestamo'),
                'horas_recogida' => config('biblioteca.horas_recogida_reserva'),
            ],
        ]);
    }

    /** Qué relación tiene el socio con un libro (para la ficha pública). */
    public function estadoLibro(Libro $libro): JsonResponse
    {
        $socio = Auth::guard('socio')->user();

        if (! $socio) {
            return response()->json(['sesion' => false]);
        }

        $prestamo = $socio->prestamos()->activos()->where('libro_id', $libro->id)->first();
        $reserva = $socio->reservas()->vigentes()->where('libro_id', $libro->id)->first();

        return response()->json([
            'sesion' => true,
            'prestamo' => $prestamo,
            'reserva' => $reserva ? [...$reserva->toArray(), 'posicion' => $reserva->posicion()] : null,
            'bloqueo' => $this->motivoBloqueo($socio),
        ]);
    }

    // ---------------------------------------------------------------- Acciones

    public function renovar(Prestamo $prestamo): JsonResponse
    {
        $socio = $this->socio();
        abort_unless($prestamo->socio_id === $socio->id, 404);

        DB::transaction(function () use ($prestamo, $socio) {
            $actual = Prestamo::lockForUpdate()->findOrFail($prestamo->id);

            if ($motivo = $this->motivoNoRenovable($actual, $socio)) {
                throw ValidationException::withMessages(['prestamo' => $motivo]);
            }

            $actual->update([
                'fecha_devolucion_prevista' => $actual->fecha_devolucion_prevista->copy()->addDays(config('biblioteca.dias_prestamo')),
                'renovaciones' => $actual->renovaciones + 1,
                'recordatorio_enviado_at' => null,
            ]);
        });

        $prestamo->refresh()->load([self::LIBRO, 'libro.autor:id,nombre', 'libro.categoria:id,nombre']);

        return response()->json([
            'message' => 'Préstamo renovado hasta el '.$prestamo->fecha_devolucion_prevista->locale('es')->isoFormat('D [de] MMMM').'.',
            'prestamo' => $this->conRenovacion($prestamo, $socio),
        ]);
    }

    public function reservar(Request $request): JsonResponse
    {
        $socio = $this->socio();
        $datos = $request->validate(['libro_id' => ['required', 'integer', 'exists:libros,id']]);

        $reserva = DB::transaction(function () use ($socio, $datos) {
            $libro = Libro::lockForUpdate()->findOrFail($datos['libro_id']);

            if ($motivo = $this->motivoBloqueo($socio)) {
                throw ValidationException::withMessages(['libro_id' => $motivo]);
            }
            if ($socio->reservas()->vigentes()->where('libro_id', $libro->id)->exists()) {
                throw ValidationException::withMessages(['libro_id' => 'Ya tienes una reserva de este libro.']);
            }
            if ($socio->prestamos()->activos()->where('libro_id', $libro->id)->exists()) {
                throw ValidationException::withMessages(['libro_id' => 'Ya tienes este libro en préstamo.']);
            }
            if ($socio->reservas()->vigentes()->count() >= config('biblioteca.max_reservas')) {
                throw ValidationException::withMessages([
                    'libro_id' => 'Puedes tener hasta '.config('biblioteca.max_reservas').' reservas a la vez.',
                ]);
            }
            if ($libro->ejemplares_disponibles > 0) {
                throw ValidationException::withMessages([
                    'libro_id' => 'Hay ejemplares disponibles ahora mismo: pásate por el mostrador a por él.',
                ]);
            }

            return Reserva::create([
                'libro_id' => $libro->id,
                'socio_id' => $socio->id,
                'estado' => Reserva::ESTADO_PENDIENTE,
            ]);
        });

        return response()->json([
            'message' => 'Te avisaremos por correo en cuanto vuelva un ejemplar.',
            'reserva' => [...$reserva->toArray(), 'posicion' => $reserva->posicion()],
        ], 201);
    }

    public function cancelarReserva(Reserva $reserva): JsonResponse
    {
        abort_unless($reserva->socio_id === $this->socio()->id, 404);

        if (! in_array($reserva->estado, Reserva::ESTADOS_VIGENTES, true)) {
            throw ValidationException::withMessages(['reserva' => 'Esta reserva ya no está activa.']);
        }

        $this->reservas->cancelar($reserva);

        return response()->json(['message' => 'Reserva cancelada.']);
    }

    // ---------------------------------------------------------------- Auxiliares

    private function socio(): Socio
    {
        return Auth::guard('socio')->user();
    }

    private function datosSocio(Socio $socio): array
    {
        return $socio->only(['id', 'documento', 'nombre', 'apellido', 'nombre_completo', 'email', 'telefono', 'direccion', 'puntos']);
    }

    private function motivoBloqueo(Socio $socio): ?string
    {
        if (! $socio->activo) {
            return 'Tu carnet está inactivo. Consulta en el mostrador.';
        }
        if ($socio->prestamos()->vencidos()->exists()) {
            return 'Tienes un préstamo vencido. Devuélvelo para poder reservar.';
        }

        return null;
    }

    private function motivoNoRenovable(Prestamo $prestamo, Socio $socio): ?string
    {
        if ($prestamo->estado !== Prestamo::ESTADO_ACTIVO) {
            return 'Este préstamo ya fue devuelto.';
        }
        if ($prestamo->vencido) {
            return 'El plazo ya venció: no se puede renovar en línea.';
        }
        if ($prestamo->renovaciones >= config('biblioteca.max_renovaciones')) {
            return 'Ya lo renovaste el máximo de veces.';
        }
        if ($this->reservas->hayColaPara($prestamo->libro ?? Libro::find($prestamo->libro_id), $socio)) {
            return 'Otro lector lo está esperando.';
        }
        if ($socio->prestamos()->vencidos()->exists()) {
            return 'Tienes otro préstamo vencido.';
        }

        return null;
    }

    private function conRenovacion(Prestamo $prestamo, Socio $socio): array
    {
        $motivo = $this->motivoNoRenovable($prestamo, $socio);

        return [
            ...$prestamo->toArray(),
            'puede_renovar' => $motivo === null,
            'motivo_no_renovable' => $motivo,
            'dias_restantes' => (int) today()->diffInDays($prestamo->fecha_devolucion_prevista, false),
        ];
    }
}
