<?php

namespace Database\Seeders;

use App\Models\Autor;
use App\Models\Categoria;
use App\Models\Libro;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Resena;
use App\Models\Socio;
use App\Models\User;
use App\Services\Club;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@biblioteca.com'],
            ['name' => 'Administrador', 'password' => 'password', 'role' => User::ROLE_ADMIN, 'activo' => true],
        );

        User::updateOrCreate(
            ['email' => 'bibliotecario@biblioteca.com'],
            ['name' => 'Bibliotecario', 'password' => 'password', 'role' => User::ROLE_BIBLIOTECARIO, 'activo' => true],
        );

        if (Libro::exists()) {
            return; // Datos de ejemplo ya cargados
        }

        $categorias = collect([
            'Novela' => 'Narrativa de ficción',
            'Ciencia ficción' => 'Ficción especulativa y futurista',
            'Historia' => 'Divulgación histórica y ensayo',
            'Poesía' => 'Obras en verso',
            'Infantil' => 'Literatura para los más pequeños',
            'Tecnología' => 'Informática y programación',
            'Clásicos' => 'Las obras que han marcado la literatura universal',
        ])->map(fn ($desc, $nombre) => Categoria::create(['nombre' => $nombre, 'descripcion' => $desc]));

        $autores = collect([
            ['Gabriel García Márquez', 'Colombiana', '1927-03-06'],
            ['Isabel Allende', 'Chilena', '1942-08-02'],
            ['Jorge Luis Borges', 'Argentina', '1899-08-24'],
            ['Isaac Asimov', 'Estadounidense', '1920-01-02'],
            ['Pablo Neruda', 'Chilena', '1904-07-12'],
            ['Mario Vargas Llosa', 'Peruana', '1936-03-28'],
            ['Antoine de Saint-Exupéry', 'Francesa', '1900-06-29'],
            ['Robert C. Martin', 'Estadounidense', '1952-12-05'],
            ['Julio Cortázar', 'Argentina', '1914-08-26'],
            ['Juan Rulfo', 'Mexicana', '1917-05-16'],
            ['Miguel de Cervantes', 'Española', '1547-09-29'],
            ['George Orwell', 'Británica', '1903-06-25'],
            ['Ray Bradbury', 'Estadounidense', '1920-08-22'],
            ['Federico García Lorca', 'Española', '1898-06-05'],
            ['Yuval Noah Harari', 'Israelí', '1976-02-24'],
        ])->mapWithKeys(fn ($a) => [$a[0] => Autor::create([
            'nombre' => $a[0], 'nacionalidad' => $a[1], 'fecha_nacimiento' => $a[2],
        ])]);

        // [título, isbn, autor, categoría, editorial, año, ejemplares, sinopsis]
        $libros = collect([
            ['Cien años de soledad', '9780307474728', 'Gabriel García Márquez', 'Novela', 'Sudamericana', 1967, 4,
                'La historia de siete generaciones de la familia Buendía en el pueblo de Macondo, donde lo extraordinario convive con lo cotidiano. Una obra cumbre del realismo mágico.'],
            ['El amor en los tiempos del cólera', '9780307387264', 'Gabriel García Márquez', 'Novela', 'Oveja Negra', 1985, 2,
                'Florentino Ariza espera más de cincuenta años para volver a declarar su amor a Fermina Daza. Una novela sobre la paciencia, la vejez y la persistencia del deseo.'],
            ['La casa de los espíritus', '9788401242267', 'Isabel Allende', 'Novela', 'Plaza & Janés', 1982, 3,
                'La saga de la familia Trueba a lo largo de cuatro generaciones, atravesada por la política, el amor y los dones sobrenaturales de sus mujeres.'],
            ['Ficciones', '9788420633114', 'Jorge Luis Borges', 'Clásicos', 'Sur', 1944, 2,
                'Bibliotecas infinitas, laberintos, espejos y mundos imaginarios. Cuentos que juegan con el tiempo, la identidad y los límites del conocimiento.'],
            ['Fundación', '9788497599245', 'Isaac Asimov', 'Ciencia ficción', 'Debolsillo', 1951, 3,
                'Hari Seldon prevé la caída del Imperio Galáctico y crea la Fundación para acortar la era de oscuridad que vendrá. El inicio de una saga legendaria.'],
            ['Yo, robot', '9788435021234', 'Isaac Asimov', 'Ciencia ficción', 'Edhasa', 1950, 2,
                'Relatos que exploran la convivencia entre humanos y robots a través de las Tres Leyes de la Robótica y sus inesperadas paradojas.'],
            ['Veinte poemas de amor y una canción desesperada', '9788437604184', 'Pablo Neruda', 'Poesía', 'Cátedra', 1924, 2,
                'El poemario más leído en lengua española: la intensidad del amor joven, la melancolía y la naturaleza en versos inolvidables.'],
            ['La ciudad y los perros', '9788420412146', 'Mario Vargas Llosa', 'Novela', 'Seix Barral', 1963, 1,
                'En el colegio militar Leoncio Prado, un grupo de cadetes vive bajo un código de violencia y silencio. Una novela sobre el poder y la corrupción.'],
            ['El principito', '9788498381498', 'Antoine de Saint-Exupéry', 'Infantil', 'Salamandra', 1943, 5,
                'Un aviador perdido en el desierto conoce a un pequeño príncipe venido de otro planeta. Una fábula sobre la amistad y lo esencial, que es invisible a los ojos.'],
            ['Código limpio', '9788441532106', 'Robert C. Martin', 'Tecnología', 'Anaya', 2008, 2,
                'Principios, patrones y prácticas para escribir código legible y mantenible. Un manual imprescindible para cualquier desarrollador.'],
            ['Rayuela', '9788437604572', 'Julio Cortázar', 'Novela', 'Cátedra', 1963, 2,
                'Una contranovela que puede leerse en varios órdenes. Horacio Oliveira busca su lugar entre París y Buenos Aires, y en la Maga.'],
            ['Pedro Páramo', '9788437604183', 'Juan Rulfo', 'Clásicos', 'Cátedra', 1955, 3,
                'Juan Preciado llega a Comala buscando a su padre y encuentra un pueblo habitado por murmullos y ánimas. Una obra breve e inmensa.'],
            ['Don Quijote de la Mancha', '9788420412147', 'Miguel de Cervantes', 'Clásicos', 'Alfaguara', 1605, 4,
                'Un hidalgo que ha leído demasiados libros de caballerías sale a deshacer entuertos junto a Sancho Panza. La primera novela moderna.'],
            ['1984', '9788499890944', 'George Orwell', 'Ciencia ficción', 'Debolsillo', 1949, 3,
                'Winston Smith vive bajo la vigilancia del Gran Hermano, donde la verdad se reescribe cada día. La distopía que definió nuestro vocabulario político.'],
            ['Fahrenheit 451', '9788490321478', 'Ray Bradbury', 'Ciencia ficción', 'Minotauro', 1953, 2,
                'En un futuro donde los bomberos queman libros, Guy Montag empieza a preguntarse qué hay en ellos que merezca tanto miedo.'],
            ['Romancero gitano', '9788437602202', 'Federico García Lorca', 'Poesía', 'Cátedra', 1928, 2,
                'Romances que funden la tradición popular andaluza con imágenes vanguardistas: luna, muerte, pasión y el mundo gitano.'],
            ['Sapiens. De animales a dioses', '9788499926223', 'Yuval Noah Harari', 'Historia', 'Debate', 2011, 3,
                'Cómo una especie insignificante llegó a dominar el planeta: una historia de la humanidad desde la revolución cognitiva hasta hoy.'],
            ['Crónicas marcianas', '9788445077528', 'Ray Bradbury', 'Ciencia ficción', 'Minotauro', 1950, 2,
                'La colonización de Marte contada en relatos poéticos y melancólicos, donde los humanos repiten los errores que dejaron en la Tierra.'],
        ])->map(fn ($l) => Libro::create([
            'titulo' => $l[0],
            'isbn' => $l[1],
            'autor_id' => $autores[$l[2]]->id,
            'categoria_id' => $categorias[$l[3]]->id,
            'editorial' => $l[4],
            'anio_publicacion' => $l[5],
            'ejemplares_total' => $l[6],
            'ejemplares_disponibles' => $l[6],
            'ubicacion' => 'Estante '.chr(65 + random_int(0, 5)).'-'.random_int(1, 9),
            'sinopsis' => $l[7],
        ]));

        // Datos de tienda, en el mismo orden: [precio, oferta, stock, páginas, primera frase]
        $tienda = [
            [429, 349, 24, 471, 'Muchos años después, frente al pelotón de fusilamiento, el coronel Aureliano Buendía había de recordar aquella tarde remota en que su padre lo llevó a conocer el hielo.'],
            [389, null, 12, 464, 'Era inevitable: el olor de las almendras amargas le recordaba siempre el destino de los amores contrariados.'],
            [359, null, 9, 496, 'Barrabás llegó a la familia por vía marítima, anotó la niña Clara con su delicada caligrafía.'],
            [279, null, 7, 224, 'Debo a la conjunción de un espejo y de una enciclopedia el descubrimiento de Uqbar.'],
            [339, 269, 15, 256, null],
            [299, null, 0, 272, null], // agotado
            [219, null, 18, 112, 'Cuerpo de mujer, blancas colinas, muslos blancos, te pareces al mundo en tu actitud de entrega.'],
            [369, null, 5, 448, '—Cuatro —dijo el Jaguar.'],
            [199, 159, 40, 96, 'Cuando yo tenía seis años vi una vez una lámina magnífica en un libro sobre la selva virgen.'],
            [649, null, 6, 464, null],
            [399, null, 8, 736, '¿Encontraría a la Maga?'],
            [249, null, 14, 128, 'Vine a Comala porque me dijeron que acá vivía mi padre, un tal Pedro Páramo.'],
            [549, 449, 10, 1376, 'En un lugar de la Mancha, de cuyo nombre no quiero acordarme, no ha mucho tiempo que vivía un hidalgo de los de lanza en astillero, adarga antigua, rocín flaco y galgo corredor.'],
            [319, null, 22, 352, 'Era un día luminoso y frío de abril y los relojes daban las trece.'],
            [289, 229, 3, 192, 'Era un placer quemar.'],
            [209, null, 11, 160, 'La luna vino a la fragua con su polisón de nardos.'],
            [499, null, 16, 496, null],
            [309, null, 2, 288, null],
        ];

        foreach ($libros as $i => $libro) {
            [$precio, $oferta, $stock, $paginas, $frase] = $tienda[$i];
            $libro->update([
                'precio' => $precio,
                'precio_oferta' => $oferta,
                'stock' => $stock,
                'paginas' => $paginas,
                'primera_frase' => $frase,
            ]);
        }

        // Clientes (contraseña «password»)
        $club = app(Club::class);
        $clientes = collect([
            ['12345678', 'Ana', 'García', 'ana.garcia@example.com', '600111222'],
            ['23456789', 'Luis', 'Martínez', 'luis.martinez@example.com', '600222333'],
            ['34567890', 'María', 'López', 'maria.lopez@example.com', '600333444'],
            ['45678901', 'Carlos', 'Sánchez', 'carlos.sanchez@example.com', '600444555'],
            ['56789012', 'Lucía', 'Fernández', 'lucia.fernandez@example.com', '600555666'],
        ])->map(function ($c) use ($club) {
            $socio = Socio::create([
                'documento' => $c[0], 'nombre' => $c[1], 'apellido' => $c[2], 'email' => $c[3], 'telefono' => $c[4],
                'direccion' => 'Av. de las Letras '.random_int(10, 300), 'password' => 'password',
            ]);
            $club->otorgar($socio, config('tienda.puntos.bienvenida'), 'bienvenida', '¡Bienvenido al club de lectores!');

            return $socio;
        });

        // Pedidos de ejemplo: [cliente, [[libro, cantidad]...], días atrás, estado]
        $pedidos = [
            [0, [[0, 1], [11, 1]], 40, 'entregado'],
            [0, [[13, 1], [14, 1], [8, 2]], 12, 'entregado'],
            [0, [[12, 1]], 1, 'pagado'],
            [1, [[0, 1]], 9, 'entregado'],
            [2, [[6, 2], [15, 1]], 6, 'enviado'],
            [3, [[16, 1], [9, 1]], 3, 'pagado'],
            [4, [[8, 1], [0, 1], [13, 1]], 2, 'entregado'],
            [4, [[2, 1]], 0, 'pendiente'],
            [1, [[13, 2]], 5, 'entregado'],
            [2, [[4, 1], [14, 1]], 8, 'entregado'],
        ];

        foreach ($pedidos as [$ci, $lineas, $dias, $estado]) {
            $cliente = $clientes[$ci];
            $subtotal = 0;
            $items = [];
            foreach ($lineas as [$li, $cantidad]) {
                $libro = $libros[$li]->refresh();
                $precio = $libro->precio_oferta ?: $libro->precio;
                $subtotal += $precio * $cantidad;
                $items[] = ['libro_id' => $libro->id, 'titulo' => $libro->titulo, 'precio_unitario' => $precio, 'cantidad' => $cantidad, 'subtotal' => $precio * $cantidad];
            }
            $envio = $subtotal >= config('tienda.envio_gratis_desde') ? 0 : config('tienda.costo_envio');
            $ganados = $club->puntosPorCompra($subtotal);
            $fecha = now()->subDays($dias)->subHours(random_int(1, 8));

            $pedido = Pedido::create([
                'codigo' => Pedido::nuevoCodigo(), 'socio_id' => $cliente->id, 'estado' => $estado,
                'metodo_pago' => $estado === 'pendiente' ? 'contra_entrega' : 'tarjeta',
                'subtotal' => $subtotal, 'envio' => $envio, 'total' => $subtotal + $envio, 'puntos_ganados' => $ganados,
                'nombre' => $cliente->nombre.' '.$cliente->apellido, 'telefono' => $cliente->telefono,
                'direccion' => $cliente->direccion, 'ciudad' => 'Ciudad de México', 'codigo_postal' => '06700',
            ]);
            $pedido->forceFill(['created_at' => $fecha, 'updated_at' => $fecha])->save();
            foreach ($items as $item) {
                PedidoItem::create([...$item, 'pedido_id' => $pedido->id]);
            }
            $club->otorgar($cliente, $ganados, 'compra', "Compra {$pedido->codigo}");
        }

        // Reseñas: [libro, cliente, estrellas, título, texto]
        $resenas = [
            [0, 0, 5, 'Una obra maestra', 'Macondo te atrapa desde la primera línea. Cada relectura descubro algo nuevo; imprescindible en cualquier estantería.'],
            [0, 1, 5, 'Mágico de principio a fin', 'No hay otro libro igual. La familia Buendía se queda contigo para siempre.'],
            [0, 4, 4, 'Exigente pero inolvidable', 'Hay que prestar atención a los nombres, pero merece cada página.'],
            [13, 0, 5, 'Más vigente que nunca', 'Escalofriante lo actual que resulta. Lo terminé en dos días y sigo pensando en él.'],
            [13, 1, 4, 'Inquietante', 'Una lectura necesaria. El final me dejó sin palabras.'],
            [8, 4, 5, 'Para todas las edades', 'Lo leí de niña y ahora con mis hijos. Cada vez significa algo distinto.'],
            [11, 0, 5, 'Breve e inmenso', 'Comala es un lugar que no se olvida. Ideal para leer de un tirón una tarde de lluvia.'],
            [14, 2, 4, 'Un clásico que asusta', 'Pequeño, intenso y con una idea poderosa: lo que pasa cuando dejamos de leer.'],
            [6, 2, 5, 'Para enamorarse', 'Versos que se te quedan grabados. El regalo perfecto.'],
            [16, 3, 4, 'Te cambia la mirada', 'Ameno y lleno de ideas para debatir. Algunas tesis discutibles, pero muy recomendable.'],
        ];

        foreach ($resenas as [$li, $ci, $estrellas, $titulo, $texto]) {
            $r = Resena::create([
                'libro_id' => $libros[$li]->id, 'socio_id' => $clientes[$ci]->id,
                'puntuacion' => $estrellas, 'titulo' => $titulo, 'texto' => $texto,
            ]);
            $r->forceFill(['created_at' => now()->subDays(random_int(0, 20))])->save();
            $club->otorgar($clientes[$ci], config('tienda.puntos.resena'), 'resena', "Reseña de «{$libros[$li]->titulo}»");
        }

        // Ana: lectora fiel, cerca de subir de nivel, con favoritos
        $club->otorgar($clientes[0], 60, 'juego', 'Aciertos en «Primeras líneas»');
        $clientes[0]->favoritos()->attach([$libros[10]->id, $libros[3]->id, $libros[16]->id]);
    }
}
