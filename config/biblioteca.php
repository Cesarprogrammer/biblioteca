<?php

// Reglas de funcionamiento de la biblioteca
return [
    'dias_prestamo' => (int) env('BIBLIOTECA_DIAS_PRESTAMO', 14),
    'max_prestamos' => (int) env('BIBLIOTECA_MAX_PRESTAMOS', 3),
    'max_renovaciones' => (int) env('BIBLIOTECA_MAX_RENOVACIONES', 2),
    'max_reservas' => (int) env('BIBLIOTECA_MAX_RESERVAS', 3),
    'horas_recogida_reserva' => (int) env('BIBLIOTECA_HORAS_RECOGIDA', 48),
    'dias_aviso_vencimiento' => (int) env('BIBLIOTECA_DIAS_AVISO', 2),

    // Certificados raíz para consultas HTTPS salientes (búsqueda por ISBN).
    // Útil en Windows si PHP no tiene curl.cainfo configurado en php.ini.
    'ca_bundle' => env('HTTP_CA_BUNDLE'),

    // Opcional: Google Books como respaldo de Open Library en la búsqueda por ISBN
    'google_books_key' => env('GOOGLE_BOOKS_KEY'),
];
