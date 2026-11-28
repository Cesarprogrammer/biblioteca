<?php

namespace App\Notifications;

use App\Models\Reserva;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservaDisponible extends Notification
{
    public function __construct(public Reserva $reserva)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $limite = $this->reserva->expira_at->locale('es')->isoFormat('dddd D [de] MMMM [a las] HH:mm');

        return (new MailMessage)
            ->subject('¡Tu libro reservado ya está disponible!')
            ->greeting("¡Hola, {$notifiable->nombre}!")
            ->line("Buenas noticias: «{$this->reserva->libro->titulo}» ya te está esperando en el mostrador.")
            ->line("Te lo guardamos hasta el **{$limite}**. Pasado ese plazo pasará al siguiente lector de la lista.")
            ->action('Ver mis reservas', url('/mi-cuenta?pestana=reservas'))
            ->line('Recuerda traer tu documento de socio.')
            ->salutation('¡Felices lecturas!');
    }
}
