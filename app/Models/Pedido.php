<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    public const ESTADOS = ['pendiente', 'pagado', 'enviado', 'entregado', 'cancelado'];

    protected $table = 'pedidos';

    protected $fillable = [
        'codigo', 'socio_id', 'estado', 'metodo_pago', 'subtotal', 'descuento', 'envio', 'total',
        'puntos_usados', 'puntos_ganados', 'nombre', 'telefono', 'direccion', 'ciudad', 'codigo_postal', 'notas',
    ];

    protected function casts(): array
    {
        return [
            'socio_id' => 'integer',
            'subtotal' => 'float',
            'descuento' => 'float',
            'envio' => 'float',
            'total' => 'float',
            'puntos_usados' => 'integer',
            'puntos_ganados' => 'integer',
        ];
    }

    /** Código legible para el cliente, p. ej. LIB-7K3QX9 */
    public static function nuevoCodigo(): string
    {
        do {
            $codigo = 'LIB-'.strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 6));
        } while (static::where('codigo', $codigo)->exists());

        return $codigo;
    }

    public function items(): HasMany
    {
        return $this->hasMany(PedidoItem::class);
    }

    public function socio(): BelongsTo
    {
        return $this->belongsTo(Socio::class);
    }
}
