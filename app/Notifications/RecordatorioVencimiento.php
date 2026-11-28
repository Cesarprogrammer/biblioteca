<?php

namespace App\Notifications;

use App\Models\Prestamo;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RecordatorioVencimiento extends Notification
{
    public function __construct(public Prestamo $prestamo)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $fecha = $this->prestamo->fecha_devolucion_prevista->locale('es')->isoFormat('dddd D [de] MMMM');

        return (new MailMessage)
            ->subject("Recordatorio: devuelve «{$this->prestamo->libro->titulo}» antes del {$fecha}")
            ->greeting("¡Hola, {$notifiable->nombre}!")
            ->line("Te recordamos que el plazo de «{$this->prestamo->libro->titulo}» termina el **{$fecha}**.")
            ->line('¿Necesitas más tiempo? Si nadie lo ha reservado, puedes renovarlo con un clic desde tu cuenta.')
            ->action('Renovar o ver mis préstamos', url('/mi-cuenta'))
            ->salutation('¡Felices lecturas!');
    }
}
