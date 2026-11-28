<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Libro extends Model
{
    protected $table = 'libros';

    protected $fillable = [
        'titulo',
        'isbn',
        'autor_id',
        'categoria_id',
        'editorial',
        'anio_publicacion',
        'ejemplares_total',
        'ejemplares_disponibles',
        'ubicacion',
        'sinopsis',
        'portada_url',
        'precio',
        'precio_oferta',
        'stock',
        'paginas',
        'primera_frase',
    ];

    /** Nunca se envía al navegador: es la respuesta del juego «Primeras líneas» */
    protected $hidden = ['primera_frase'];

    protected $appends = ['precio_final', 'es_libro_del_dia'];

    private static ?int $libroDelDia = null;

    protected function casts(): array
    {
        return [
            // El driver de SQL Server devuelve las FK como texto
            'autor_id' => 'integer',
            'categoria_id' => 'integer',
            'anio_publicacion' => 'integer',
            'ejemplares_total' => 'integer',
            'ejemplares_disponibles' => 'integer',
            'precio' => 'float',
            'precio_oferta' => 'float',
            'stock' => 'integer',
            'paginas' => 'integer',
            // Agregados de las consultas del catálogo
            'valoracion' => 'float',
            'resenas_count' => 'integer',
            'vendidos' => 'integer',
        ];
    }

    /**
     * El «Libro del día»: uno con stock, distinto cada día y igual para todos.
     * Se elige con la fecha como semilla y se guarda en caché hasta medianoche.
     */
    public static function idLibroDelDia(): ?int
    {
        return self::$libroDelDia ??= Cache::remember(
            'libro_del_dia_'.today()->toDateString(),
            now()->endOfDay(),
            function () {
                $ids = static::where('stock', '>', 0)->where('precio', '>', 0)->orderBy('id')->pluck('id');

                return $ids->isEmpty() ? null : $ids[crc32(today()->toDateString()) % $ids->count()];
            },
        );
    }

    /** Se llama al cambiar el catálogo, para no ofrecer un libro sin stock */
    public static function olvidarLibroDelDia(): void
    {
        Cache::forget('libro_del_dia_'.today()->toDateString());
        self::$libroDelDia = null;
    }

    protected function esLibroDelDia(): Attribute
    {
        return Attribute::get(fn () => $this->id !== null && $this->id === self::idLibroDelDia());
    }

    /** Precio que paga el cliente: el menor entre oferta y descuento del día */
    protected function precioFinal(): Attribute
    {
        return Attribute::get(function () {
            $precio = (float) ($this->attributes['precio'] ?? 0);
            $candidatos = [$precio];

            if (! empty($this->attributes['precio_oferta']) && (float) $this->attributes['precio_oferta'] > 0) {
                $candidatos[] = (float) $this->attributes['precio_oferta'];
            }
            if ($this->es_libro_del_dia) {
                $candidatos[] = round($precio * (100 - config('tienda.descuento_libro_del_dia')) / 100, 2);
            }

            return min($candidatos);
        });
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Autor::class);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function prestamos(): HasMany
    {
        return $this->hasMany(Prestamo::class);
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class);
    }

    public function resenas(): HasMany
    {
        return $this->hasMany(Resena::class);
    }

    public function vendidos(): HasMany
    {
        return $this->hasMany(PedidoItem::class);
    }
}
