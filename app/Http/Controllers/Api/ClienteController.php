<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Libro;
use App\Models\MovimientoPunto;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Resena;
use App\Models\Socio;
use App\Notifications\PedidoConfirmado;
use App\Services\Carrito;
use App\Services\Club;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Lo que hace un cliente en la librería: registrarse, comprar, reseñar,
 * guardar favoritos y consultar su club de lectores.
 */
class ClienteController extends Controller
{
    public function __construct(private Carrito $carrito, private Club $club)
    {
    }

    // ------------------------------------------------------------------ Registro

    public function registro(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:socios,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'email.unique' => 'Ya existe una cuenta con este correo. ¿Quieres iniciar sesión?',
        ]);

        $socio = Socio::create([...$datos, 'activo' => true]);
        $this->club->otorgar($socio, config('tienda.puntos.bienvenida'), 'bienvenida', '¡Bienvenido al club de lectores!');

        Auth::guard('socio')->login($socio, true);
        $request->session()->regenerate();

        return response()->json([
            'socio' => $this->datos($socio->refresh()),
            'message' => '¡Bienvenido! Te regalamos '.config('tienda.puntos.bienvenida').' puntos para tu primera compra.',
        ], 201);
    }

    // ------------------------------------------------------------------ Carrito y compra

    /** Calcula el carrito con precios reales. No requiere sesión. */
    public function cotizar(Request $request): JsonResponse
    {
        $datos = $this->validarItems($request);

        return response()->json($this->presentar(
            $this->carrito->cotizar($datos['items'], Auth::guard('socio')->user(), (int) ($datos['puntos'] ?? 0)),
        ));
    }

    public function comprar(Request $request): JsonResponse
    {
        $socio = $this->socio();
        $datos = $this->validarItems($request) + $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'direccion' => ['required', 'string', 'max:255'],
            'ciudad' => ['required', 'string', 'max:100'],
            'codigo_postal' => ['nullable', 'string', 'max:10'],
            'notas' => ['nullable', 'string', 'max:500'],
            'metodo_pago' => ['required', 'in:tarjeta,contra_entrega'],
        ]);

        $pedido = DB::transaction(function () use ($socio, $datos) {
            // Bloquear socio (saldo de puntos) y libros (stock) mientras se confirma
            $socio = Socio::lockForUpdate()->findOrFail($socio->id);
            $cuenta = $this->carrito->cotizar($datos['items'], $socio, (int) ($datos['puntos'] ?? 0), true);

            if ($cuenta['problemas']) {
                throw ValidationException::withMessages(['items' => array_column($cuenta['problemas'], 'mensaje')]);
            }
            if (! $cuenta['lineas']) {
                throw ValidationException::withMessages(['items' => 'Tu carrito está vacío.']);
            }

            $pedido = Pedido::create([
                'codigo' => Pedido::nuevoCodigo(),
                'socio_id' => $socio->id,
                // Pasarela simulada: «tarjeta» se da por pagada; contra entrega queda pendiente
                'estado' => $datos['metodo_pago'] === 'tarjeta' ? 'pagado' : 'pendiente',
                'metodo_pago' => $datos['metodo_pago'],
                'subtotal' => $cuenta['subtotal'],
                'descuento' => $cuenta['descuento'],
                'envio' => $cuenta['envio'],
                'total' => $cuenta['total'],
                'puntos_usados' => $cuenta['puntos_usados'],
                'puntos_ganados' => $cuenta['puntos_a_ganar'],
                ...collect($datos)->only(['nombre', 'telefono', 'direccion', 'ciudad', 'codigo_postal', 'notas'])->all(),
            ]);

            foreach ($cuenta['lineas'] as $linea) {
                PedidoItem::create([
                    'pedido_id' => $pedido->id,
                    'libro_id' => $linea['libro_id'],
                    'titulo' => $linea['libro']->titulo,
                    'precio_unitario' => $linea['precio_unitario'],
                    'cantidad' => $linea['cantidad'],
                    'subtotal' => $linea['subtotal'],
                ]);
                Libro::whereKey($linea['libro_id'])->decrement('stock', $linea['cantidad']);
            }

            $this->club->descontar($socio, $cuenta['puntos_usados'], 'canje', "Descuento en el pedido {$pedido->codigo}");
            $this->club->otorgar($socio, $cuenta['puntos_a_ganar'], 'compra', "Compra {$pedido->codigo}");

            return $pedido;
        });

        // Por si el libro del día se quedó sin stock
        Libro::olvidarLibroDelDia();

        try {
            $socio->notify(new PedidoConfirmado($pedido->load('items')));
        } catch (Throwable $e) {
            report($e);
        }

        return response()->json([
            'pedido' => $this->pedidoCompleto($pedido),
            'club' => $this->club->nivel($socio->refresh()),
        ], 201);
    }

    public function pedidos(): JsonResponse
    {
        return response()->json(
            $this->socio()->pedidos()->with('items.libro:id,titulo,autor_id,categoria_id,portada_url', 'items.libro.autor:id,nombre', 'items.libro.categoria:id,nombre')
                ->latest()->get(),
        );
    }

    public function pedido(string $codigo): JsonResponse
    {
        $pedido = $this->socio()->pedidos()->where('codigo', $codigo)->firstOrFail();

        return response()->json($this->pedidoCompleto($pedido));
    }

    // ------------------------------------------------------------------ Favoritos

    public function favoritos(): JsonResponse
    {
        return response()->json(
            $this->socio()->favoritos()->with(['autor:id,nombre', 'categoria:id,nombre'])
                ->orderByPivot('created_at', 'desc')->get(),
        );
    }

    public function alternarFavorito(Libro $libro): JsonResponse
    {
        $resultado = $this->socio()->favoritos()->toggle($libro->id);
        $agregado = ! empty($resultado['attached']);

        return response()->json([
            'favorito' => $agregado,
            'message' => $agregado ? 'Guardado en tus favoritos.' : 'Quitado de tus favoritos.',
        ]);
    }

    // ------------------------------------------------------------------ Reseñas

    public function resenar(Request $request, Libro $libro): JsonResponse
    {
        $socio = $this->socio();
        $datos = $request->validate([
            'puntuacion' => ['required', 'integer', 'between:1,5'],
            'titulo' => ['nullable', 'string', 'max:120'],
            'texto' => ['nullable', 'string', 'max:2000'],
        ]);

        $existente = Resena::where('libro_id', $libro->id)->where('socio_id', $socio->id)->first();
        $resena = Resena::updateOrCreate(['libro_id' => $libro->id, 'socio_id' => $socio->id], $datos);

        // Los puntos se dan solo la primera vez que se reseña un libro, y si tiene texto
        $ganados = 0;
        $yaPremiada = MovimientoPunto::where('socio_id', $socio->id)->where('motivo', 'resena')
            ->where('concepto', "Reseña de «{$libro->titulo}»")->exists();
        if (! $yaPremiada && filled($datos['texto'] ?? null) && mb_strlen($datos['texto']) >= 20) {
            $ganados = config('tienda.puntos.resena');
            $this->club->otorgar($socio, $ganados, 'resena', "Reseña de «{$libro->titulo}»");
        }

        return response()->json([
            'resena' => $resena,
            'puntos_ganados' => $ganados,
            'message' => ($existente ? 'Reseña actualizada.' : '¡Gracias por tu reseña!')
                .($ganados ? " Has ganado {$ganados} puntos." : ''),
        ], $existente ? 200 : 201);
    }

    public function borrarResena(Libro $libro): JsonResponse
    {
        Resena::where('libro_id', $libro->id)->where('socio_id', $this->socio()->id)->delete();

        return response()->json(['message' => 'Reseña eliminada.']);
    }

    // ------------------------------------------------------------------ Club

    public function club(): JsonResponse
    {
        $socio = $this->socio();

        $librosComprados = PedidoItem::whereHas('pedido', fn ($q) => $q->where('socio_id', $socio->id)->where('estado', '!=', 'cancelado'))
            ->sum('cantidad');
        $resenas = $socio->resenas()->count();
        $aciertos = $socio->movimientosPuntos()->where('motivo', 'juego')->count();
        $mente = $socio->movimientosPuntos()->where('motivo', 'mente')->count();
        $generos = PedidoItem::whereHas('pedido', fn ($q) => $q->where('socio_id', $socio->id))
            ->join('libros', 'libros.id', '=', 'pedido_items.libro_id')
            ->distinct()->count('libros.categoria_id');

        // Insignias: se calculan, no se guardan
        $insignias = [
            ['clave' => 'primera', 'nombre' => 'Primer libro', 'descripcion' => 'Haz tu primera compra', 'icono' => 'mdi-book-heart', 'logrado' => $librosComprados >= 1],
            ['clave' => 'estanteria', 'nombre' => 'Estantería propia', 'descripcion' => 'Compra 10 libros', 'icono' => 'mdi-bookshelf', 'logrado' => $librosComprados >= 10, 'progreso' => min(10, (int) $librosComprados).'/10'],
            ['clave' => 'critico', 'nombre' => 'Crítico literario', 'descripcion' => 'Escribe 3 reseñas', 'icono' => 'mdi-comment-quote', 'logrado' => $resenas >= 3, 'progreso' => min(3, $resenas).'/3'],
            ['clave' => 'detective', 'nombre' => 'Detective de frases', 'descripcion' => 'Acierta 10 primeras líneas', 'icono' => 'mdi-magnify-expand', 'logrado' => $aciertos >= 10, 'progreso' => min(10, $aciertos).'/10'],
            ['clave' => 'mente', 'nombre' => 'Mente activa', 'descripcion' => 'Completa 5 actividades de Mente activa', 'icono' => 'mdi-brain', 'logrado' => $mente >= 5, 'progreso' => min(5, $mente).'/5'],
            ['clave' => 'explorador', 'nombre' => 'Explorador de géneros', 'descripcion' => 'Lee 4 géneros distintos', 'icono' => 'mdi-compass-rose', 'logrado' => $generos >= 4, 'progreso' => min(4, $generos).'/4'],
        ];

        return response()->json([
            'puntos' => $socio->puntos,
            'puntos_historicos' => $socio->puntos_historicos,
            'valor_puntos' => $this->club->valorDe($socio->puntos),
            'nivel' => $this->club->nivel($socio),
            'insignias' => $insignias,
            'movimientos' => $socio->movimientosPuntos()->latest()->limit(20)->get(['id', 'puntos', 'motivo', 'concepto', 'created_at']),
            'reglas' => config('tienda.puntos'),
        ]);
    }

    // ------------------------------------------------------------------ Auxiliares

    private function socio(): Socio
    {
        return Auth::guard('socio')->user();
    }

    private function datos(Socio $socio): array
    {
        return $socio->only(['id', 'documento', 'nombre', 'apellido', 'nombre_completo', 'email', 'telefono', 'direccion', 'puntos']);
    }

    private function validarItems(Request $request): array
    {
        return $request->validate([
            'items' => ['required', 'array', 'max:50'],
            'items.*.libro_id' => ['required', 'integer'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:'.Carrito::MAX_POR_LIBRO],
            'puntos' => ['nullable', 'integer', 'min:0'],
        ]);
    }

    /** Quita del cálculo el modelo completo y deja solo lo que necesita el navegador */
    private function presentar(array $cuenta): array
    {
        $cuenta['lineas'] = array_map(fn ($l) => [
            ...collect($l)->except('libro')->all(),
            'libro' => $l['libro']->only(['id', 'titulo', 'portada_url', 'stock', 'precio', 'precio_final', 'autor', 'categoria']),
        ], $cuenta['lineas']);

        return $cuenta;
    }

    private function pedidoCompleto(Pedido $pedido): Pedido
    {
        return $pedido->load(['items.libro:id,titulo,autor_id,categoria_id,portada_url', 'items.libro.autor:id,nombre', 'items.libro.categoria:id,nombre']);
    }
}
