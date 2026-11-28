<?php

use App\Models\Prestamo;
use App\Notifications\PrestamoVencido;
use App\Notifications\RecordatorioVencimiento;
use App\Services\Reservas;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
 * Avisos automáticos a los socios. En producción, programar en el sistema:
 *   * * * * * php artisan schedule:run   (cron)   o   php artisan schedule:work (desarrollo)
 */
Artisan::command('biblioteca:avisos', function (Reservas $reservas) {
    $enviar = function ($prestamo, $notificacion, string $campo) {
        try {
            $prestamo->socio->notify($notificacion);
        } catch (Throwable $e) {
            report($e);

            return false;
        }
        $prestamo->update([$campo => now()]);

        return true;
    };

    // 1. Recordatorio unos días antes del vencimiento
    $proximos = Prestamo::activos()
        ->with(['socio', 'libro'])
        ->whereNull('recordatorio_enviado_at')
        ->whereDate('fecha_devolucion_prevista', '>=', today())
        ->whereDate('fecha_devolucion_prevista', '<=', today()->addDays(config('biblioteca.dias_aviso_vencimiento')))
        ->whereHas('socio', fn ($q) => $q->whereNotNull('email'))
        ->get();

    $r = $proximos->filter(fn ($p) => $enviar($p, new RecordatorioVencimiento($p), 'recordatorio_enviado_at'))->count();

    // 2. Aviso de préstamo vencido (una vez por préstamo)
    $vencidos = Prestamo::vencidos()
        ->with(['socio', 'libro'])
        ->whereNull('aviso_retraso_at')
        ->whereHas('socio', fn ($q) => $q->whereNotNull('email'))
        ->get();

    $v = $vencidos->filter(fn ($p) => $enviar($p, new PrestamoVencido($p), 'aviso_retraso_at'))->count();

    // 3. Reservas apartadas que nadie recogió: pasan al siguiente de la cola
    $e = $reservas->expirarVencidas();

    $this->info("Recordatorios: {$r} · Avisos de retraso: {$v} · Reservas expiradas: {$e}");
})->purpose('Envía recordatorios y avisos de retraso, y expira reservas no recogidas');

Schedule::command('biblioteca:avisos')->hourly()->withoutOverlapping();
