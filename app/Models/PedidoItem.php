<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PedidoItem extends Model
{
    public $timestamps = false;

    protected $table = 'pedido_items';

    protected $fillable = ['pedido_id', 'libro_id', 'titulo', 'precio_unitario', 'cantidad', 'subtotal'];

    protected function casts(): array
    {
        return [
            'pedido_id' => 'integer',
            'libro_id' => 'integer',
            'precio_unitario' => 'float',
            'cantidad' => 'integer',
            'subtotal' => 'float',
        ];
    }

    public function libro(): BelongsTo
    {
        return $this->belongsTo(Libro::class);
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }
}
