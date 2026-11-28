<?php

namespace App\Services;

use App\Models\MovimientoPunto;
use App\Models\Socio;
use Illuminate\Support\Facades\DB;

/**
 * Club de lectores: puntos que se ganan comprando, reseñando y jugando,
 * y que se canjean por descuentos. El nivel depende de los puntos acumulados.
 */
class Club
{
    /** $sumaAlNivel = false para devoluciones de puntos canjeados (no son puntos nuevos) */
    public function otorgar(Socio $socio, int $puntos, string $motivo, string $concepto, bool $sumaAlNivel = true): void
    {
        if ($puntos <= 0) {
            return;
        }

        DB::transaction(function () use ($socio, $puntos, $motivo, $concepto, $sumaAlNivel) {
            MovimientoPunto::create([
                'socio_id' => $socio->id,
                'puntos' => $puntos,
                'motivo' => $motivo,
                'concepto' => $concepto,
            ]);
            Socio::whereKey($socio->id)->update(array_filter([
                'puntos' => DB::raw("puntos + {$puntos}"),
                'puntos_historicos' => $sumaAlNivel ? DB::raw("puntos_historicos + {$puntos}") : null,
            ]));
        });

        $socio->refresh();
    }

    /** Resta puntos del saldo (canje o anulación). No afecta al nivel salvo $tambienHistorico. */
    public function descontar(Socio $socio, int $puntos, string $motivo, string $concepto, bool $tambienHistorico = false): void
    {
        if ($puntos <= 0) {
            return;
        }

        MovimientoPunto::create([
            'socio_id' => $socio->id,
            'puntos' => -$puntos,
            'motivo' => $motivo,
            'concepto' => $concepto,
        ]);

        $cambios = ['puntos' => DB::raw("CASE WHEN puntos >= {$puntos} THEN puntos - {$puntos} ELSE 0 END")];
        if ($tambienHistorico) {
            $cambios['puntos_historicos'] = DB::raw("CASE WHEN puntos_historicos >= {$puntos} THEN puntos_historicos - {$puntos} ELSE 0 END");
        }
        Socio::whereKey($socio->id)->update($cambios);
        $socio->refresh();
    }

    /** Puntos que se ganan por un importe pagado */
    public function puntosPorCompra(float $total): int
    {
        return (int) floor($total / config('tienda.puntos.por_cada'));
    }

    /** Cuántos puntos se pueden canjear como máximo en un subtotal dado */
    public function maximoCanjeable(Socio $socio, float $subtotal): int
    {
        $tope = $subtotal * config('tienda.puntos.canje_max_porcentaje') / 100;

        return (int) min($socio->puntos, floor($tope / config('tienda.puntos.valor_canje')));
    }

    public function valorDe(int $puntos): float
    {
        return round($puntos * config('tienda.puntos.valor_canje'), 2);
    }

    /** Nivel actual, siguiente y progreso (0-100) hacia él */
    public function nivel(Socio $socio): array
    {
        $niveles = config('tienda.niveles');
        $total = $socio->puntos_historicos;
        $indice = 0;

        foreach ($niveles as $i => $n) {
            if ($total >= $n['desde']) {
                $indice = $i;
            }
        }

        $actual = $niveles[$indice];
        $siguiente = $niveles[$indice + 1] ?? null;

        return [
            'actual' => [...$actual, 'numero' => $indice + 1],
            'siguiente' => $siguiente,
            'faltan' => $siguiente ? $siguiente['desde'] - $total : 0,
            'progreso' => $siguiente
                ? (int) round(($total - $actual['desde']) / ($siguiente['desde'] - $actual['desde']) * 100)
                : 100,
            'niveles' => $niveles,
        ];
    }

    /** Aciertos premiados hoy en el juego */
    public function aciertosDeHoy(Socio $socio): int
    {
        return MovimientoPunto::where('socio_id', $socio->id)
            ->where('motivo', 'juego')
            ->where('created_at', '>=', today())
            ->count();
    }
}
