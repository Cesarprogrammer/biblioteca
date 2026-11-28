<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    protected $table = 'categorias';

    protected $fillable = ['nombre', 'descripcion'];

    protected function casts(): array
    {
        return [
            'libros_count' => 'integer', // SQL Server devuelve los conteos como texto
        ];
    }

    public function libros(): HasMany
    {
        return $this->hasMany(Libro::class);
    }
}
