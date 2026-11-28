<?php

namespace App\Services;

use App\Models\Libro;
use App\Models\Socio;

/**
 * Calcula un carrito con los precios y el stock reales del servidor.
 * El navegador solo envía qué libros y cuántos: nunca precios.
 */
class Carrito
{
    public const MAX_POR_LIBRO = 10;

    public function __construct(private Club $club)
    {
    }

    /**
     * @param  array<int, array{libro_id:int, cantidad:int}>  $items
     */
    public function cotizar(array $items, ?Socio $socio = null, int $puntosSolicitados = 0, bool $bloquear = false): array
    {
        // Agrupar repetidos y acotar cantidades
        $cantidades = [];
        foreach ($items as $item) {
            $id = (int) ($item['libro_id'] ?? 0);
            if ($id > 0) {
                $cantidades[$id] = min(self::MAX_POR_LIBRO, ($cantidades[$id] ?? 0) + max(1, (int) ($item['cantidad'] ?? 1)));
            }
        }

        $consulta = Libro::with(['autor:id,nombre', 'categoria:id,nombre'])->whereIn('id', array_keys($cantidades));
        if ($bloquear) {
            $consulta->lockForUpdate();
        }
        $libros = $consulta->get()->keyBy('id');

        $lineas = [];
        $problemas = [];
        $subtotal = 0.0;

        foreach ($cantidades as $id => $cantidad) {
            $libro = $libros->get($id);

            if (! $libro) {
                $problemas[] = ['libro_id' => $id, 'mensaje' => 'Un libro del carrito ya no está en el catálogo.'];
                continue;
            }
            if ($libro->stock < 1) {
                $problemas[] = ['libro_id' => $id, 'mensaje' => "«{$libro->titulo}» se ha agotado."];
                continue;
            }
            if ($cantidad > $libro->stock) {
                $problemas[] = ['libro_id' => $id, 'mensaje' => "Solo quedan {$libro->stock} de «{$libro->titulo}»."];
                $cantidad = $libro->stock;
            }

            $importe = round($libro->precio_final * $cantidad, 2);
            $subtotal += $importe;

            $lineas[] = [
                'libro' => $libro,
                'libro_id' => $libro->id,
                'cantidad' => $cantidad,
                'precio_unitario' => $libro->precio_final,
                'precio_original' => $libro->precio,
                'subtotal' => $importe,
            ];
        }

        $subtotal = round($subtotal, 2);
        $puntos = $socio ? min(max(0, $puntosSolicitados), $this->club->maximoCanjeable($socio, $subtotal)) : 0;
        $descuento = $this->club->valorDe($puntos);
        $envio = $subtotal <= 0 || $subtotal >= config('tienda.envio_gratis_desde') ? 0.0 : (float) config('tienda.costo_envio');
        $total = round(max(0, $subtotal - $descuento) + $envio, 2);

        return [
            'lineas' => $lineas,
            'problemas' => $problemas,
            'unidades' => array_sum(array_column($lineas, 'cantidad')),
            'subtotal' => $subtotal,
            'ahorro' => round(array_sum(array_map(fn ($l) => ($l['precio_original'] - $l['precio_unitario']) * $l['cantidad'], $lineas)), 2),
            'puntos_usados' => $puntos,
            'puntos_disponibles' => $socio?->puntos ?? 0,
            'puntos_max_canje' => $socio ? $this->club->maximoCanjeable($socio, $subtotal) : 0,
            'descuento' => $descuento,
            'envio' => $envio,
            'envio_gratis_desde' => (float) config('tienda.envio_gratis_desde'),
            'falta_para_envio_gratis' => $envio > 0 ? round(config('tienda.envio_gratis_desde') - $subtotal, 2) : 0,
            'total' => $total,
            'puntos_a_ganar' => $this->club->puntosPorCompra(max(0, $subtotal - $descuento)),
        ];
    }
}
