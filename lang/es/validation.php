<?php

// Solo las reglas usadas en la aplicación; el resto cae en lang/en/validation.php
return [
    'after_or_equal' => 'El campo :attribute debe ser una fecha posterior o igual a :date.',
    'before' => 'El campo :attribute debe ser una fecha anterior a :date.',
    'boolean' => 'El campo :attribute debe ser verdadero o falso.',
    'date' => 'El campo :attribute no es una fecha válida.',
    'email' => 'El campo :attribute debe ser un correo electrónico válido.',
    'exists' => 'El :attribute seleccionado no es válido.',
    'in' => 'El :attribute seleccionado no es válido.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'max' => [
        'numeric' => 'El campo :attribute no debe ser mayor que :max.',
        'string' => 'El campo :attribute no debe tener más de :max caracteres.',
    ],
    'min' => [
        'numeric' => 'El campo :attribute debe ser al menos :min.',
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'password' => [
        'min' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser texto.',
    'unique' => 'El :attribute ya está registrado.',
    'url' => 'El campo :attribute debe ser una URL válida.',

    'attributes' => [
        'name' => 'nombre',
        'email' => 'correo electrónico',
        'password' => 'contraseña',
        'role' => 'rol',
        'titulo' => 'título',
        'isbn' => 'ISBN',
        'autor_id' => 'autor',
        'categoria_id' => 'categoría',
        'anio_publicacion' => 'año de publicación',
        'ejemplares_total' => 'ejemplares',
        'ubicacion' => 'ubicación',
        'portada_url' => 'URL de portada',
        'descripcion' => 'descripción',
        'fecha_nacimiento' => 'fecha de nacimiento',
        'biografia' => 'biografía',
        'telefono' => 'teléfono',
        'direccion' => 'dirección',
        'libro_id' => 'libro',
        'socio_id' => 'socio',
        'fecha_prestamo' => 'fecha de préstamo',
        'fecha_devolucion_prevista' => 'fecha de devolución prevista',
        'fecha_devolucion' => 'fecha de devolución',
    ],
];
