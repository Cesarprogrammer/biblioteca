<?php

// Reglas de la librería en línea
return [
    'moneda' => env('TIENDA_MONEDA', 'MXN'),

    // Envío gratis a partir de este subtotal; si no, se cobra la tarifa fija
    'envio_gratis_desde' => (float) env('TIENDA_ENVIO_GRATIS_DESDE', 599),
    'costo_envio' => (float) env('TIENDA_COSTO_ENVIO', 79),

    // Descuento del «Libro del día» (porcentaje)
    'descuento_libro_del_dia' => (int) env('TIENDA_DESCUENTO_DIA', 25),

    // Club de lectores
    'puntos' => [
        'por_cada' => 10,          // 1 punto por cada 10 de moneda pagados
        'valor_canje' => 0.10,     // 1 punto = 0,10 de descuento (100 puntos = 10)
        'canje_max_porcentaje' => 50, // como máximo, la mitad del subtotal
        'bienvenida' => 50,
        'resena' => 30,
        'juego_acierto' => 10,
        'juego_max_diario' => 5,   // aciertos con premio por día
    ],

    // «Mente activa»: cada actividad se premia una vez al día.
    // minimo_segundos: tiempo real (medido en el servidor) para que cuente.
    'mente' => [
        'memorama' => ['puntos' => 15, 'minimo_segundos' => 20, 'nombre' => 'Memorama'],
        'crucigrama' => ['puntos' => 25, 'minimo_segundos' => 60, 'nombre' => 'Crucigrama'],
        'sopa' => ['puntos' => 20, 'minimo_segundos' => 40, 'nombre' => 'Sopa de letras'],
        'lectura' => ['puntos' => 30, 'minimo_segundos' => 20 * 60, 'nombre' => 'Reto 20 minutos sin pantalla'],
        // Habilidades cognitivas (el juego solo pide los puntos si se supera su mínimo de aciertos)
        'asociativa' => ['puntos' => 15, 'minimo_segundos' => 25, 'nombre' => 'Memoria asociativa'],
        'matematico' => ['puntos' => 20, 'minimo_segundos' => 40, 'nombre' => 'Razonamiento matemático'],
        'logica' => ['puntos' => 20, 'minimo_segundos' => 40, 'nombre' => 'Deducción lógica'],
        'atencion' => ['puntos' => 15, 'minimo_segundos' => 25, 'nombre' => 'Atención selectiva'],
        'visual' => ['puntos' => 15, 'minimo_segundos' => 25, 'nombre' => 'Memoria visual'],
    ],

    // Niveles según los puntos acumulados en total (no el saldo)
    'niveles' => [
        ['desde' => 0, 'nombre' => 'Lector curioso', 'icono' => 'mdi-sprout', 'color' => '#5FB3A1'],
        ['desde' => 300, 'nombre' => 'Lector ávido', 'icono' => 'mdi-book-open-variant', 'color' => '#2F7FC1'],
        ['desde' => 1000, 'nombre' => 'Devorador de libros', 'icono' => 'mdi-fire', 'color' => '#E07A3F'],
        ['desde' => 2500, 'nombre' => 'Leyenda de las letras', 'icono' => 'mdi-crown', 'color' => '#C9A227'],
    ],
];
