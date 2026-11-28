<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Socio de la biblioteca. Puede entrar al portal web (guard "socio")
 * si el personal le ha asignado una contraseña.
 */
class Socio extends Authenticatable
{
    use Notifiable;

    /** Máximo de préstamos activos simultáneos por socio */
    public const MAX_PRESTAMOS_ACTIVOS = 3;

    protected $table = 'socios';

    protected $fillable = [
        'documento',
        'nombre',
        'apellido',
        'email',
        'password',
        'telefono',
        'direccion',
        'activo',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $appends = ['nombre_completo'];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'password' => 'hashed',
            'puntos' => 'integer',
            'puntos_historicos' => 'integer',
        ];
    }

    protected function nombreCompleto(): Attribute
    {
        return Attribute::get(fn () => trim("{$this->apellido}, {$this->nombre}", ', '));
    }

    /** Si puede iniciar sesión en el portal web */
    protected function tieneAcceso(): Attribute
    {
        return Attribute::get(fn () => ! empty($this->attributes['password'] ?? null));
    }

    public function prestamos(): HasMany
    {
        return $this->hasMany(Prestamo::class);
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class);
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class);
    }

    public function resenas(): HasMany
    {
        return $this->hasMany(Resena::class);
    }

    public function movimientosPuntos(): HasMany
    {
        return $this->hasMany(MovimientoPunto::class);
    }

    public function favoritos(): BelongsToMany
    {
        return $this->belongsToMany(Libro::class, 'favoritos')->withTimestamps();
    }
}
