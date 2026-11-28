<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Autor;
use App\Models\Categoria;
use App\Models\Libro;
use App\Models\Resena;
use App\Models\Socio;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * API pública de la librería (sin login, solo lectura).
 */
class CatalogoController extends Controller
{
    private const CAMPOS = [
        'id', 'titulo', 'isbn', 'autor_id', 'categoria_id', 'editorial', 'anio_publicacion',
        'portada_url', 'precio', 'precio_oferta', 'stock',
    ];

    private const RELACIONES = ['autor:id,nombre', 'categoria:id,nombre'];

    private const ORDENES = [
        'titulo' => ['titulo', 'asc'],
        'recientes' => ['anio_publicacion', 'desc'],
        'novedades' => ['id', 'desc'],
        'precio_asc' => ['precio', 'asc'],
        'precio_desc' => ['precio', 'desc'],
        'valorados' => ['valoracion', 'desc'],
        'vendidos' => ['vendidos', 'desc'],
    ];

    /** «¿Cómo te sientes hoy?»: estado de ánimo → géneros */
    private const ANIMOS = [
        'escapar' => ['emoji' => '🚀', 'titulo' => 'Quiero escapar', 'frase' => 'Mundos lejanos para desconectar de todo.', 'categorias' => ['Ciencia ficción', 'Infantil']],
        'enamorado' => ['emoji' => '💌', 'titulo' => 'Con el corazón blandito', 'frase' => 'Versos y amores que se quedan contigo.', 'categorias' => ['Poesía', 'Novela']],
        'pensativo' => ['emoji' => '🧠', 'titulo' => 'Pensativo', 'frase' => 'Ideas grandes para darle vueltas a la cabeza.', 'categorias' => ['Historia', 'Clásicos']],
        'nostalgico' => ['emoji' => '🕰️', 'titulo' => 'Nostálgico', 'frase' => 'Clásicos que saben a casa.', 'categorias' => ['Clásicos', 'Novela']],
        'curioso' => ['emoji' => '🔍', 'titulo' => 'Con ganas de aprender', 'frase' => 'Para salir sabiendo algo nuevo.', 'categorias' => ['Tecnología', 'Historia']],
        'sonador' => ['emoji' => '✨', 'titulo' => 'Soñador', 'frase' => 'Realismo mágico y cuentos que encienden la imaginación.', 'categorias' => ['Novela', 'Infantil']],
    ];

    /** Todo lo que necesita la portada de la tienda en una sola llamada */
    public function resumen(): JsonResponse
    {
        $delDia = Libro::idLibroDelDia() ? $this->base()->find(Libro::idLibroDelDia()) : null;
        $delDia?->load('autor:id,nombre,nacionalidad');

        return response()->json([
            'totales' => [
                'libros' => Libro::count(),
                'autores' => Autor::count(),
                'lectores' => Socio::where('activo', true)->count(),
                'resenas' => Resena::count(),
            ],
            'libro_del_dia' => $delDia ? [
                ...$delDia->toArray(),
                'sinopsis' => Libro::whereKey($delDia->id)->value('sinopsis'),
                'descuento' => config('tienda.descuento_libro_del_dia'),
                'termina' => now()->endOfDay()->toIso8601String(),
            ] : null,
            'novedades' => $this->base()->latest('id')->limit(10)->get(),
            'ofertas' => $this->base()->whereNotNull('precio_oferta')->where('stock', '>', 0)->limit(8)->get(),
            'mas_vendidos' => $this->base()->orderByDesc('vendidos')->orderBy('titulo')->limit(6)->get(),
            'mejor_valorados' => $this->base()->whereHas('resenas')->orderByDesc('valoracion')->orderByDesc('resenas_count')->limit(4)->get()
                ->whenEmpty(fn () => $this->base()->inRandomOrder()->limit(4)->get()),
            'ultimas_resenas' => Resena::with(['libro:id,titulo,autor_id,categoria_id,portada_url,precio,precio_oferta', 'libro.autor:id,nombre', 'libro.categoria:id,nombre', 'socio:id,nombre,apellido'])
                ->whereNotNull('texto')->latest()->limit(3)->get()
                ->map(fn (Resena $r) => [...$r->only(['id', 'puntuacion', 'titulo', 'texto', 'created_at']), 'autor' => $this->firma($r->socio), 'libro' => $r->libro]),
            'categorias' => $this->categoriasConLibros(),
            'animos' => collect(self::ANIMOS)->map(fn ($a, $clave) => [...collect($a)->except('categorias')->all(), 'clave' => $clave])->values(),
        ]);
    }

    public function categorias(): JsonResponse
    {
        return response()->json($this->categoriasConLibros());
    }

    public function index(Request $request)
    {
        $query = $this->base();

        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $query->where(function (Builder $w) use ($q) {
                $w->where('titulo', 'like', "%{$q}%")
                    ->orWhere('isbn', 'like', "%{$q}%")
                    ->orWhere('editorial', 'like', "%{$q}%")
                    ->orWhereHas('autor', fn (Builder $a) => $a->where('nombre', 'like', "%{$q}%"));
            });
        }

        if ($request->filled('categoria')) {
            $query->where('categoria_id', $request->integer('categoria'));
        }

        if ($request->boolean('disponibles')) {
            $query->where('stock', '>', 0);
        }

        if ($request->boolean('ofertas')) {
            $query->whereNotNull('precio_oferta');
        }

        if ($request->filled('precio_max')) {
            $query->where('precio', '<=', (float) $request->query('precio_max'));
        }

        [$columna, $direccion] = self::ORDENES[$request->query('orden')] ?? self::ORDENES['titulo'];
        $query->orderBy($columna, $direccion)->orderBy('id');

        return $query->paginate(min(max($request->integer('per_page', 12), 1), 48));
    }

    public function show(Libro $libro): JsonResponse
    {
        $libro = $this->base()->with(['autor:id,nombre,nacionalidad,fecha_nacimiento,biografia', 'categoria:id,nombre,descripcion'])
            ->findOrFail($libro->id);

        $socio = Auth::guard('socio')->user();

        return response()->json([
            'libro' => [
                ...$libro->toArray(),
                ...Libro::whereKey($libro->id)->first(['sinopsis', 'paginas', 'ubicacion'])->only(['sinopsis', 'paginas']),
                'favorito' => $socio ? $socio->favoritos()->whereKey($libro->id)->exists() : false,
            ],
            'del_autor' => $this->base()
                ->where('autor_id', $libro->autor_id)
                ->whereKeyNot($libro->id)
                ->limit(6)->get(),
            'relacionados' => $this->base()
                ->where('categoria_id', $libro->categoria_id)
                ->where('autor_id', '!=', $libro->autor_id)
                ->inRandomOrder()
                ->limit(6)->get(),
        ]);
    }

    /** Reseñas de un libro con el reparto de estrellas */
    public function resenas(Libro $libro): JsonResponse
    {
        $resenas = $libro->resenas()->with('socio:id,nombre,apellido,puntos_historicos')->latest()->get();
        $socio = Auth::guard('socio')->user();

        return response()->json([
            'media' => $resenas->count() ? round($resenas->avg('puntuacion'), 1) : null,
            'total' => $resenas->count(),
            'reparto' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($n) => [$n => $resenas->where('puntuacion', $n)->count()]),
            'mia' => $socio ? $resenas->firstWhere('socio_id', $socio->id)?->only(['id', 'puntuacion', 'titulo', 'texto']) : null,
            'resenas' => $resenas->map(fn (Resena $r) => [
                ...$r->only(['id', 'puntuacion', 'titulo', 'texto', 'created_at']),
                'autor' => $this->firma($r->socio),
                'es_mia' => $socio && $r->socio_id === $socio->id,
            ]),
        ]);
    }

    /** Recomendaciones según el estado de ánimo */
    public function recomendar(string $animo): JsonResponse
    {
        abort_unless(isset(self::ANIMOS[$animo]), 404);
        $config = self::ANIMOS[$animo];

        $libros = $this->base()
            ->whereHas('categoria', fn (Builder $c) => $c->whereIn('nombre', $config['categorias']))
            ->where('stock', '>', 0)
            ->inRandomOrder()
            ->limit(4)
            ->get();

        return response()->json([
            'animo' => [...collect($config)->except('categorias')->all(), 'clave' => $animo],
            'libros' => $libros,
        ]);
    }

    private function base(): Builder
    {
        return Libro::query()
            ->select(self::CAMPOS)
            ->with(self::RELACIONES)
            ->withCount('resenas')
            // AVG sobre un entero en SQL Server trunca: se convierte a FLOAT
            ->withCount(['resenas as valoracion' => fn ($q) => $q->select(DB::raw('COALESCE(AVG(CAST(puntuacion AS FLOAT)), 0)'))])
            ->withCount(['vendidos as vendidos' => fn ($q) => $q->select(DB::raw('COALESCE(SUM(cantidad), 0)'))]);
    }

    /** «Ana G.»: nunca se publica el apellido completo */
    private function firma(?Socio $socio): string
    {
        return $socio ? trim($socio->nombre.' '.mb_substr($socio->apellido ?? '', 0, 1).'.') : 'Lector';
    }

    private function categoriasConLibros()
    {
        return Categoria::query()
            ->select('id', 'nombre', 'descripcion')
            ->withCount('libros')
            ->orderBy('nombre')
            ->get();
    }
}
