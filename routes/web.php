<?php

use Illuminate\Support\Facades\Route;

// La SPA de Vue gestiona todas las rutas que no sean de la API.
Route::view('/{any?}', 'app')->where('any', '^(?!api|sanctum|up).*$');
