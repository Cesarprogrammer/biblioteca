<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Certificados para peticiones HTTPS salientes (ver config/biblioteca.php)
        if ($ca = config('biblioteca.ca_bundle')) {
            if (is_file($ca)) {
                Http::globalOptions(['verify' => $ca]);
            }
        }

        Gate::define('admin', fn (User $user) => $user->isAdmin());

        $this->limitesDePeticiones();
    }

    /**
     * Límites con nombre: cada uno lleva su propio contador. Con «throttle:6,1» todas las
     * rutas comparten el mismo contador por IP, y navegar el catálogo agotaba los intentos de login.
     */
    private function limitesDePeticiones(): void
    {
        $porIp = fn (string $nombre, int $porMinuto) => RateLimiter::for(
            $nombre,
            fn (Request $r) => Limit::perMinute($porMinuto)->by($nombre.'|'.$r->ip()),
        );

        // Login: por IP y por cuenta, para frenar ataques a una cuenta concreta
        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(10)->by('login|'.$r->ip()),
            Limit::perMinute(5)->by('login|'.mb_strtolower((string) ($r->input('email') ?? $r->input('usuario')))),
        ]);

        $porIp('registro', 5);
        $porIp('publico', 240);
        $porIp('juego', 40);
        $porIp('compras', 10);
        $porIp('resenas', 10);
        $porIp('isbn', 30);
    }
}
