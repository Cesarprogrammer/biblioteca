<?php

namespace App\Notifications;

use App\Models\Prestamo;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PrestamoVencido extends Notification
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
        $fecha = $this->prestamo->fecha_devolucion_prevista->locale('es')->isoFormat('D [de] MMMM');

        return (new MailMessage)
            ->subject("Préstamo vencido: «{$this->prestamo->libro->titulo}»")
            ->greeting("Hola, {$notifiable->nombre}")
            ->line("El plazo de «{$this->prestamo->libro->titulo}» terminó el {$fecha} y todavía figura como no devuelto.")
            ->line('Mientras tengas un préstamo vencido no podrás llevarte otros libros ni hacer reservas. Otros lectores pueden estar esperándolo.')
            ->action('Ver mis préstamos', url('/mi-cuenta'))
            ->line('Si ya lo devolviste, ignora este mensaje.')
            ->salutation('Gracias por tu colaboración');
    }
}
