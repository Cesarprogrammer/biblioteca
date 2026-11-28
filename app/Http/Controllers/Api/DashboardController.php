<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Libro;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Resena;
use App\Models\Socio;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $validos = fn () => Pedido::where('estado', '!=', 'cancelado');

        // Ventas de los últimos 14 días (para el gráfico)
        $porDia = $validos()
            ->where('created_at', '>=', today()->subDays(13))
            ->selectRaw('CAST(created_at AS DATE) as dia, SUM(total) as total, COUNT(*) as pedidos')
            ->groupByRaw('CAST(created_at AS DATE)')
            ->get()
            ->keyBy(fn ($f) => substr((string) $f->dia, 0, 10));

        $serie = collect(range(13, 0))->map(function ($i) use ($porDia) {
            $dia = today()->subDays($i)->toDateString();

            return [
                'dia' => $dia,
                'total' => round((float) ($porDia[$dia]->total ?? 0), 2),
                'pedidos' => (int) ($porDia[$dia]->pedidos ?? 0),
            ];
        });

        return response()->json([
            'totales' => [
                'ventas_hoy' => round((float) $validos()->where('created_at', '>=', today())->sum('total'), 2),
                'ventas_mes' => round((float) $validos()->where('created_at', '>=', today()->startOfMonth())->sum('total'), 2),
                'pedidos_mes' => $validos()->where('created_at', '>=', today()->startOfMonth())->count(),
                'por_preparar' => Pedido::whereIn('estado', ['pendiente', 'pagado'])->count(),
                'clientes' => Socio::where('activo', true)->count(),
                'libros' => Libro::count(),
                'sin_stock' => Libro::where('stock', 0)->count(),
                'resenas' => Resena::count(),
            ],
            'serie' => $serie,
            'por_preparar' => Pedido::whereIn('estado', ['pendiente', 'pagado'])
                ->withCount('items')->oldest()->limit(8)->get(),
            'stock_bajo' => Libro::where('stock', '<=', 3)->orderBy('stock')->orderBy('titulo')
                ->limit(8)->get(['id', 'titulo', 'stock']),
            'mas_vendidos' => PedidoItem::query()
                ->whereHas('pedido', fn ($q) => $q->where('estado', '!=', 'cancelado'))
                ->select('libro_id', 'titulo', DB::raw('SUM(cantidad) as unidades'), DB::raw('SUM(subtotal) as importe'))
                ->groupBy('libro_id', 'titulo')
                ->orderByDesc('unidades')
                ->limit(5)
                ->get(),
        ]);
    }
}
