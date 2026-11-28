<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prestamo extends Model
{
    public const ESTADO_ACTIVO = 'activo';
    public const ESTADO_DEVUELTO = 'devuelto';

    protected $table = 'prestamos';

    protected $fillable = [
        'libro_id',
        'socio_id',
        'user_id',
        'fecha_prestamo',
        'fecha_devolucion_prevista',
        'fecha_devolucion',
        'estado',
        'observaciones',
        'renovaciones',
        'recordatorio_enviado_at',
        'aviso_retraso_at',
    ];

    protected $appends = ['vencido'];

    protected function casts(): array
    {
        return [
            // El driver de SQL Server devuelve las FK como texto
            'libro_id' => 'integer',
            'socio_id' => 'integer',
            'user_id' => 'integer',
            'fecha_prestamo' => 'date:Y-m-d',
            'fecha_devolucion_prevista' => 'date:Y-m-d',
            'fecha_devolucion' => 'date:Y-m-d',
            'renovaciones' => 'integer',
            'recordatorio_enviado_at' => 'datetime',
            'aviso_retraso_at' => 'datetime',
        ];
    }

    protected function vencido(): Attribute
    {
        return Attribute::get(fn () => $this->estado === self::ESTADO_ACTIVO
            && $this->fecha_devolucion_prevista?->lt(today()));
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_ACTIVO);
    }

    public function scopeVencidos(Builder $query): Builder
    {
        return $query->activos()->whereDate('fecha_devolucion_prevista', '<', today());
    }

    public function libro(): BelongsTo
    {
        return $this->belongsTo(Libro::class);
    }

    public function socio(): BelongsTo
    {
        return $this->belongsTo(Socio::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
