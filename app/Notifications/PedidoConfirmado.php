<?php

namespace App\Notifications;

use App\Models\Pedido;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PedidoConfirmado extends Notification
{
    public function __construct(public Pedido $pedido)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $p = $this->pedido;
        $moneda = fn ($v) => '$'.number_format($v, 2, '.', ',');

        $mensaje = (new MailMessage)
            ->subject("¡Pedido {$p->codigo} confirmado! Tus libros ya están en camino")
            ->greeting("¡Gracias, {$notifiable->nombre}!")
            ->line('Hemos recibido tu pedido **'.$p->codigo.'**:');

        foreach ($p->items as $item) {
            $mensaje->line("• {$item->cantidad} × «{$item->titulo}» — ".$moneda($item->subtotal));
        }

        $mensaje->line('**Total: '.$moneda($p->total).'**'.($p->envio == 0 ? ' (envío gratis)' : ''));

        if ($p->puntos_ganados) {
            $mensaje->line("Con esta compra sumas **{$p->puntos_ganados} puntos** en el club de lectores.");
        }

        return $mensaje
            ->line($p->metodo_pago === 'contra_entrega' ? 'Pagarás al recibirlo.' : 'El pago se ha registrado correctamente.')
            ->action('Ver mi pedido', url("/pedido/{$p->codigo}"))
            ->salutation('¡Felices lecturas!');
    }
}
