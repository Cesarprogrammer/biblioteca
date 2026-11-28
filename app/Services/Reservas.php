<?php

namespace App\Services;

use App\Models\Libro;
use App\Models\Reserva;
use App\Models\Socio;
use App\Notifications\ReservaDisponible;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Lógica de la lista de espera.
 *
 * Cuando un ejemplar queda libre y hay socios esperando, se aparta para el primero
 * de la cola (reserva "disponible") y se descuenta de los disponibles. Si no lo
 * recoge en el plazo, la reserva expira y el ejemplar pasa al siguiente.
 */
class Reservas
{
    /**
     * Aparta ejemplares libres para los primeros de la cola.
     * Debe llamarse cuando aumentan los ejemplares disponibles de un libro.
     *
     * @return Reserva[] reservas que acaban de pasar a «disponible»
     */
    public function asignarSiguientes(int $libroId): array
    {
        $avisar = DB::transaction(function () use ($libroId) {
            $libro = Libro::lockForUpdate()->find($libroId);
            $asignadas = [];

            while ($libro && $libro->ejemplares_disponibles > 0) {
                $reserva = Reserva::where('libro_id', $libro->id)
                    ->pendientes()
                    ->orderBy('created_at')
                    ->orderBy('id')
                    ->first();

                if (! $reserva) {
                    break;
                }

                $reserva->update([
                    'estado' => Reserva::ESTADO_DISPONIBLE,
                    'disponible_at' => now(),
                    'expira_at' => now()->addHours(config('biblioteca.horas_recogida_reserva')),
                ]);
                $libro->decrement('ejemplares_disponibles');
                $asignadas[] = $reserva;
            }

            return $asignadas;
        });

        foreach ($avisar as $reserva) {
            $this->notificar($reserva->socio, new ReservaDisponible($reserva->load('libro')));
        }

        return $avisar;
    }

    /** Anula una reserva vigente. Si tenía un ejemplar apartado, lo libera. */
    public function cancelar(Reserva $reserva, string $estado = Reserva::ESTADO_CANCELADA): void
    {
        $liberada = DB::transaction(function () use ($reserva, $estado) {
            $actual = Reserva::lockForUpdate()->findOrFail($reserva->id);

            if (! in_array($actual->estado, Reserva::ESTADOS_VIGENTES, true)) {
                return false;
            }

            $teniaEjemplar = $actual->estado === Reserva::ESTADO_DISPONIBLE;
            $actual->update(['estado' => $estado]);

            if ($teniaEjemplar) {
                Libro::whereKey($actual->libro_id)->increment('ejemplares_disponibles');
            }

            return $teniaEjemplar;
        });

        if ($liberada) {
            $this->asignarSiguientes($reserva->libro_id);
        }
    }

    /** Expira las reservas apartadas que no se recogieron a tiempo. Devuelve cuántas. */
    public function expirarVencidas(): int
    {
        $vencidas = Reserva::where('estado', Reserva::ESTADO_DISPONIBLE)
            ->where('expira_at', '<', now())
            ->get();

        foreach ($vencidas as $reserva) {
            $this->cancelar($reserva, Reserva::ESTADO_EXPIRADA);
        }

        return $vencidas->count();
    }

    /**
     * Al prestar un libro: si el socio tenía un ejemplar apartado, se usa ese
     * (devuelve true y no hay que descontar otro). Si solo estaba en la cola,
     * su reserva se da por cumplida.
     */
    public function consumirParaPrestamo(Socio $socio, Libro $libro): bool
    {
        $reserva = Reserva::where('socio_id', $socio->id)
            ->where('libro_id', $libro->id)
            ->vigentes()
            ->lockForUpdate()
            ->first();

        if (! $reserva) {
            return false;
        }

        $teniaEjemplar = $reserva->estado === Reserva::ESTADO_DISPONIBLE;
        $reserva->update(['estado' => Reserva::ESTADO_COMPLETADA]);

        return $teniaEjemplar;
    }

    /** Ejemplares que se pueden prestar a cualquiera, descontando la cola de espera. */
    public function hayColaPara(Libro $libro, ?Socio $excepto = null): bool
    {
        return Reserva::where('libro_id', $libro->id)
            ->pendientes()
            ->when($excepto, fn ($q) => $q->where('socio_id', '!=', $excepto->id))
            ->exists();
    }

    /** Un fallo del correo nunca debe romper la operación principal. */
    private function notificar(?Socio $socio, $notificacion): void
    {
        try {
            $socio?->notify($notificacion);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
