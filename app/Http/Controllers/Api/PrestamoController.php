<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\PaginaListados;
use App\Http\Controllers\Controller;
use App\Models\Libro;
use App\Models\Prestamo;
use App\Models\Socio;
use App\Services\Reservas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PrestamoController extends Controller
{
    use PaginaListados;

    public function __construct(private Reservas $reservas)
    {
    }

    private const RELACIONES = ['libro:id,titulo,isbn', 'socio:id,documento,nombre,apellido', 'user:id,name'];

    public function index(Request $request)
    {
        $query = Prestamo::query()->with(self::RELACIONES);

        match ($request->query('estado')) {
            'activo' => $query->activos(),
            'vencido' => $query->vencidos(),
            'devuelto' => $query->where('estado', Prestamo::ESTADO_DEVUELTO),
            default => null,
        };

        return $this->paginar(
            $query,
            $request,
            ['libro.titulo', 'libro.isbn', 'socio.nombre', 'socio.apellido', 'socio.documento'],
            ['id', 'fecha_prestamo', 'fecha_devolucion_prevista', 'fecha_devolucion', 'estado'],
        );
    }

    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'libro_id' => ['required', 'integer', 'exists:libros,id'],
            'socio_id' => ['required', 'integer', 'exists:socios,id'],
            'fecha_prestamo' => ['required', 'date'],
            'fecha_devolucion_prevista' => ['required', 'date', 'after_or_equal:fecha_prestamo'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ]);

        $prestamo = DB::transaction(function () use ($datos, $request) {
            $libro = Libro::lockForUpdate()->findOrFail($datos['libro_id']);
            $socio = Socio::findOrFail($datos['socio_id']);

            if (! $socio->activo) {
                throw ValidationException::withMessages(['socio_id' => 'El socio está inactivo.']);
            }

            if ($socio->prestamos()->vencidos()->exists()) {
                throw ValidationException::withMessages(['socio_id' => 'El socio tiene préstamos vencidos sin devolver.']);
            }

            if ($socio->prestamos()->activos()->count() >= Socio::MAX_PRESTAMOS_ACTIVOS) {
                throw ValidationException::withMessages([
                    'socio_id' => 'El socio alcanzó el máximo de '.Socio::MAX_PRESTAMOS_ACTIVOS.' préstamos activos.',
                ]);
            }

            // Si el socio tenía un ejemplar apartado por reserva, se usa ese
            if (! $this->reservas->consumirParaPrestamo($socio, $libro)) {
                if ($libro->ejemplares_disponibles < 1) {
                    throw ValidationException::withMessages([
                        'libro_id' => 'No hay ejemplares libres de este libro (los apartados por reserva no cuentan).',
                    ]);
                }

                $libro->decrement('ejemplares_disponibles');
            }

            return Prestamo::create([
                ...$datos,
                'user_id' => $request->user()->id,
                'estado' => Prestamo::ESTADO_ACTIVO,
            ]);
        });

        return response()->json($prestamo->load(self::RELACIONES), 201);
    }

    public function show(Prestamo $prestamo): Prestamo
    {
        return $prestamo->load(self::RELACIONES);
    }

    public function devolver(Request $request, Prestamo $prestamo): Prestamo
    {
        $datos = $request->validate([
            'fecha_devolucion' => ['nullable', 'date', 'after_or_equal:'.$prestamo->fecha_prestamo->toDateString()],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($prestamo, $datos) {
            $actual = Prestamo::lockForUpdate()->findOrFail($prestamo->id);

            if ($actual->estado !== Prestamo::ESTADO_ACTIVO) {
                throw ValidationException::withMessages(['prestamo' => 'El préstamo ya fue devuelto.']);
            }

            $actual->update([
                'estado' => Prestamo::ESTADO_DEVUELTO,
                'fecha_devolucion' => $datos['fecha_devolucion'] ?? today(),
                'observaciones' => $datos['observaciones'] ?? $actual->observaciones,
            ]);

            Libro::whereKey($actual->libro_id)->increment('ejemplares_disponibles');
        });

        // El ejemplar devuelto pasa al primero de la lista de espera, si la hay
        $asignadas = $this->reservas->asignarSiguientes($prestamo->libro_id);

        $prestamo->refresh()->load(self::RELACIONES);

        // Avisar al mostrador de que debe guardar el ejemplar
        if ($asignadas) {
            $socio = $asignadas[0]->socio;
            $prestamo->setAttribute('apartado_para', "{$socio->nombre} {$socio->apellido}");
        }

        return $prestamo;
    }
}
