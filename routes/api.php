<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AutorController;
use App\Http\Controllers\Api\CatalogoController;
use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\IsbnController;
use App\Http\Controllers\Api\JuegoController;
use App\Http\Controllers\Api\LibroController;
use App\Http\Controllers\Api\MenteController;
use App\Http\Controllers\Api\PedidoController;
use App\Http\Controllers\Api\PortalController;
use App\Http\Controllers\Api\PrestamoController;
use App\Http\Controllers\Api\ReservaController;
use App\Http\Controllers\Api\SocioController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

// ---------------------------------------------------------------- Tienda pública (sin login)
Route::prefix('publico')->middleware('throttle:publico')->group(function () {
    Route::get('/resumen', [CatalogoController::class, 'resumen']);
    Route::get('/categorias', [CatalogoController::class, 'categorias']);
    Route::get('/libros', [CatalogoController::class, 'index']);
    Route::get('/libros/{libro}', [CatalogoController::class, 'show']);
    Route::get('/libros/{libro}/resenas', [CatalogoController::class, 'resenas']);
    Route::get('/recomendar/{animo}', [CatalogoController::class, 'recomendar']);
    Route::post('/carrito', [ClienteController::class, 'cotizar']);

    // Juego «Primeras líneas» (con sesión de cliente, los aciertos suman puntos)
    Route::get('/juego', [JuegoController::class, 'ronda']);
    Route::post('/juego', [JuegoController::class, 'responder'])->middleware('throttle:juego');

    // «Mente activa»
    Route::get('/mente', [MenteController::class, 'estado']);
    Route::post('/mente/{juego}/iniciar', [MenteController::class, 'iniciar'])->middleware('throttle:juego');
});

// ---------------------------------------------------------------- Cuenta del cliente (guard "socio")
Route::prefix('portal')->group(function () {
    Route::post('/login', [PortalController::class, 'login'])->middleware('throttle:login');
    Route::post('/registro', [ClienteController::class, 'registro'])->middleware('throttle:registro');
    Route::get('/me', [PortalController::class, 'me']);

    Route::middleware('auth:socio')->group(function () {
        Route::post('/logout', [PortalController::class, 'logout']);
        Route::put('/password', [PortalController::class, 'cambiarPassword']);

        Route::post('/pedidos', [ClienteController::class, 'comprar'])->middleware('throttle:compras');
        Route::get('/pedidos', [ClienteController::class, 'pedidos']);
        Route::get('/pedidos/{codigo}', [ClienteController::class, 'pedido']);

        Route::get('/favoritos', [ClienteController::class, 'favoritos']);
        Route::post('/favoritos/{libro}', [ClienteController::class, 'alternarFavorito']);

        Route::post('/libros/{libro}/resena', [ClienteController::class, 'resenar'])->middleware('throttle:resenas');
        Route::delete('/libros/{libro}/resena', [ClienteController::class, 'borrarResena']);

        Route::get('/club', [ClienteController::class, 'club']);
        Route::post('/mente/{juego}/completar', [MenteController::class, 'completar'])->middleware('throttle:juego');
    });
});

// ---------------------------------------------------------------- Panel del personal
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'me']);

    Route::get('/dashboard', DashboardController::class);

    Route::apiResource('categorias', CategoriaController::class);
    Route::apiResource('autores', AutorController::class)->parameters(['autores' => 'autor']);
    Route::apiResource('libros', LibroController::class);
    Route::apiResource('socios', SocioController::class);

    Route::get('/pedidos', [PedidoController::class, 'index']);
    Route::get('/pedidos/{pedido}', [PedidoController::class, 'show']);
    Route::post('/pedidos/{pedido}/estado', [PedidoController::class, 'cambiarEstado']);

    Route::get('/isbn/{isbn}', IsbnController::class)->middleware('throttle:isbn');

    // Módulo de préstamos de la etapa «biblioteca» (fuera del menú; se conserva por si se reactiva)
    Route::apiResource('prestamos', PrestamoController::class)->only(['index', 'store', 'show']);
    Route::post('/prestamos/{prestamo}/devolver', [PrestamoController::class, 'devolver']);
    Route::get('/reservas', [ReservaController::class, 'index']);
    Route::post('/reservas', [ReservaController::class, 'store']);
    Route::post('/reservas/{reserva}/cancelar', [ReservaController::class, 'cancelar']);

    Route::middleware('can:admin')->group(function () {
        Route::apiResource('usuarios', UserController::class)
            ->parameters(['usuarios' => 'user'])
            ->except('show');
    });
});
