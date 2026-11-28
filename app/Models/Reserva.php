<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reserva extends Model
{
    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_DISPONIBLE = 'disponible';
    public const ESTADO_COMPLETADA = 'completada';
    public const ESTADO_CANCELADA = 'cancelada';
    public const ESTADO_EXPIRADA = 'expirada';

    /** Estados en los que la reserva sigue viva */
    public const ESTADOS_VIGENTES = [self::ESTADO_PENDIENTE, self::ESTADO_DISPONIBLE];

    protected $table = 'reservas';

    protected $fillable = ['libro_id', 'socio_id', 'estado', 'disponible_at', 'expira_at'];

    protected function casts(): array
    {
        return [
            'libro_id' => 'integer',
            'socio_id' => 'integer',
            'disponible_at' => 'datetime',
            'expira_at' => 'datetime',
        ];
    }

    public function scopeVigentes(Builder $query): Builder
    {
        return $query->whereIn('estado', self::ESTADOS_VIGENTES);
    }

    public function scopePendientes(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_PENDIENTE);
    }

    /** Posición en la cola (1 = la siguiente). Solo tiene sentido si está pendiente. */
    public function posicion(): ?int
    {
        if ($this->estado !== self::ESTADO_PENDIENTE) {
            return null;
        }

        return static::where('libro_id', $this->libro_id)
            ->pendientes()
            ->where(fn ($q) => $q->where('created_at', '<', $this->created_at)
                ->orWhere(fn ($q) => $q->where('created_at', $this->created_at)->where('id', '<', $this->id)))
            ->count() + 1;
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
