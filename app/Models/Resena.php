<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Resena extends Model
{
    protected $table = 'resenas';

    protected $fillable = ['libro_id', 'socio_id', 'puntuacion', 'titulo', 'texto'];

    protected function casts(): array
    {
        return [
            'libro_id' => 'integer',
            'socio_id' => 'integer',
            'puntuacion' => 'integer',
        ];
    }

    public function libro(): BelongsTo
    {
        return $this->belongsTo(Libro::class);
    }

    public function socio(): BelongsTo
    {
        return $this->belongsTo(Socio::class);
    }
}
