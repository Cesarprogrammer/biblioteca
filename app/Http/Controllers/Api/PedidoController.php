<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\PaginaListados;
use App\Http\Controllers\Controller;
use App\Models\Libro;
use App\Models\Pedido;
use App\Services\Club;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Pedidos de la tienda, vistos desde el panel. */
class PedidoController extends Controller
{
    use PaginaListados;

    /** Transiciones permitidas entre estados */
    private const FLUJO = [
        'pendiente' => ['pagado', 'cancelado'],
        'pagado' => ['enviado', 'cancelado'],
        'enviado' => ['entregado'],
        'entregado' => [],
        'cancelado' => [],
    ];

    public function __construct(private Club $club)
    {
    }

    public function index(Request $request)
    {
        $query = Pedido::query()->with('socio:id,nombre,apellido,email')->withCount('items');

        if ($request->filled('estado') && $request->query('estado') !== 'todos') {
            $query->where('estado', $request->query('estado'));
        }

        return $this->paginar(
            $query,
            $request,
            ['codigo', 'nombre', 'ciudad', 'socio.email'],
            ['id', 'codigo', 'created_at', 'total', 'estado'],
        );
    }

    public function show(Pedido $pedido): Pedido
    {
        return $pedido->load(['items', 'socio:id,nombre,apellido,email,telefono']);
    }

    public function cambiarEstado(Request $request, Pedido $pedido): Pedido
    {
        $datos = $request->validate(['estado' => ['required', Rule::in(Pedido::ESTADOS)]]);
        $nuevo = $datos['estado'];

        DB::transaction(function () use ($pedido, $nuevo) {
            $actual = Pedido::lockForUpdate()->with('items', 'socio')->findOrFail($pedido->id);

            if (! in_array($nuevo, self::FLUJO[$actual->estado], true)) {
                throw ValidationException::withMessages([
                    'estado' => "Un pedido «{$actual->estado}» no puede pasar a «{$nuevo}».",
                ]);
            }

            // Al cancelar: devolver stock y deshacer los puntos
            if ($nuevo === 'cancelado') {
                foreach ($actual->items as $item) {
                    Libro::whereKey($item->libro_id)->increment('stock', $item->cantidad);
                }
                if ($actual->socio) {
                    $this->club->descontar($actual->socio, $actual->puntos_ganados, 'ajuste', "Pedido {$actual->codigo} cancelado", true);
                    $this->club->otorgar($actual->socio, $actual->puntos_usados, 'ajuste', "Devolución de puntos del pedido {$actual->codigo}", false);
                }
            }

            $actual->update(['estado' => $nuevo]);
        });

        Libro::olvidarLibroDelDia();

        return $this->show($pedido->refresh());
    }
}
