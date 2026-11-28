<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovimientoPunto extends Model
{
    protected $table = 'movimientos_puntos';

    protected $fillable = ['socio_id', 'puntos', 'motivo', 'concepto'];

    protected function casts(): array
    {
        return [
            'socio_id' => 'integer',
            'puntos' => 'integer',
        ];
    }
}
