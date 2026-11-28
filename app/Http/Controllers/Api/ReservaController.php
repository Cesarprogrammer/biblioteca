<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\PaginaListados;
use App\Http\Controllers\Controller;
use App\Models\Libro;
use App\Models\Reserva;
use App\Models\Socio;
use App\Services\Reservas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Reservas vistas desde el panel del personal. */
class ReservaController extends Controller
{
    use PaginaListados;

    private const RELACIONES = ['libro:id,titulo,isbn,ubicacion', 'socio:id,documento,nombre,apellido,email,telefono'];

    public function __construct(private Reservas $reservas)
    {
    }

    public function index(Request $request)
    {
        // Mantener la cola al día cada vez que el personal la consulta
        $this->reservas->expirarVencidas();

        $query = Reserva::query()->with(self::RELACIONES);

        match ($request->query('estado')) {
            'vigentes', null, '' => $query->vigentes(),
            'todas' => null,
            default => $query->where('estado', $request->query('estado')),
        };

        $pagina = $this->paginar(
            $query,
            $request,
            ['libro.titulo', 'libro.isbn', 'socio.nombre', 'socio.apellido', 'socio.documento'],
            ['id', 'created_at', 'expira_at', 'estado'],
            'created_at',
            'asc',
        );

        $pagina->getCollection()->transform(fn (Reserva $r) => [...$r->toArray(), 'posicion' => $r->posicion()]);

        return $pagina;
    }

    /** El personal también puede apuntar a un socio en la lista de espera. */
    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'libro_id' => ['required', 'integer', 'exists:libros,id'],
            'socio_id' => ['required', 'integer', 'exists:socios,id'],
        ]);

        $reserva = DB::transaction(function () use ($datos) {
            $libro = Libro::lockForUpdate()->findOrFail($datos['libro_id']);
            $socio = Socio::findOrFail($datos['socio_id']);

            if (! $socio->activo) {
                throw ValidationException::withMessages(['socio_id' => 'El socio está inactivo.']);
            }
            if ($socio->reservas()->vigentes()->where('libro_id', $libro->id)->exists()) {
                throw ValidationException::withMessages(['libro_id' => 'El socio ya tiene una reserva de este libro.']);
            }
            if ($libro->ejemplares_disponibles > 0) {
                throw ValidationException::withMessages(['libro_id' => 'Hay ejemplares disponibles: registre directamente el préstamo.']);
            }

            return Reserva::create([...$datos, 'estado' => Reserva::ESTADO_PENDIENTE]);
        });

        return response()->json($reserva->load(self::RELACIONES), 201);
    }

    public function cancelar(Reserva $reserva): JsonResponse
    {
        if (! in_array($reserva->estado, Reserva::ESTADOS_VIGENTES, true)) {
            throw ValidationException::withMessages(['reserva' => 'La reserva ya no está activa.']);
        }

        $this->reservas->cancelar($reserva);

        return response()->json(['message' => 'Reserva cancelada.']);
    }
}
