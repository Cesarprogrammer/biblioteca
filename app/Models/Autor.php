<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Autor extends Model
{
    protected $table = 'autores';

    protected $fillable = ['nombre', 'nacionalidad', 'fecha_nacimiento', 'biografia'];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date:Y-m-d',
        ];
    }

    public function libros(): HasMany
    {
        return $this->hasMany(Libro::class);
    }
}
