<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\PaginaListados;
use App\Http\Controllers\Controller;
use App\Models\Libro;
use App\Services\Reservas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LibroController extends Controller
{
    use PaginaListados;

    private const RELACIONES = ['autor:id,nombre', 'categoria:id,nombre'];

    public function index(Request $request)
    {
        $query = Libro::query()->with(self::RELACIONES);

        if ($request->boolean('solo_disponibles')) {
            $query->where('stock', '>', 0);
        }

        if ($request->filled('categoria_id')) {
            $query->where('categoria_id', $request->integer('categoria_id'));
        }

        $pagina = $this->paginar(
            $query,
            $request,
            ['titulo', 'isbn', 'editorial', 'autor.nombre', 'categoria.nombre'],
            ['id', 'titulo', 'isbn', 'editorial', 'anio_publicacion', 'precio', 'stock'],
            'titulo',
            'asc',
        );

        // La primera frase es secreta en la web (juego), pero el personal la edita
        $pagina->getCollection()->each->makeVisible('primera_frase');

        return $pagina;
    }

    public function store(Request $request): JsonResponse
    {
        $datos = $this->validar($request);
        $datos['ejemplares_total'] ??= 1;
        $datos['ejemplares_disponibles'] = $datos['ejemplares_total'];

        $libro = Libro::create($datos)->load(self::RELACIONES);
        Libro::olvidarLibroDelDia();

        return response()->json($libro, 201);
    }

    public function show(Libro $libro): Libro
    {
        return $libro->load(['autor', 'categoria'])->makeVisible('primera_frase');
    }

    public function update(Request $request, Libro $libro): Libro
    {
        $datos = $this->validar($request, $libro);

        DB::transaction(function () use ($libro, $datos) {
            $actual = Libro::lockForUpdate()->findOrFail($libro->id);
            $prestados = $actual->ejemplares_total - $actual->ejemplares_disponibles;
            $datos['ejemplares_total'] ??= $actual->ejemplares_total;

            if ($datos['ejemplares_total'] < $prestados) {
                throw ValidationException::withMessages([
                    'ejemplares_total' => "Hay {$prestados} ejemplar(es) prestado(s); el total no puede ser menor.",
                ]);
            }

            $datos['ejemplares_disponibles'] = $datos['ejemplares_total'] - $prestados;
            $actual->update($datos);
        });

        // Si se añadieron ejemplares, atender primero a la lista de espera
        app(Reservas::class)->asignarSiguientes($libro->id);
        Libro::olvidarLibroDelDia();

        return $libro->refresh()->load(self::RELACIONES);
    }

    public function destroy(Libro $libro): JsonResponse
    {
        if ($libro->vendidos()->exists()) {
            return response()->json(['message' => 'No se puede eliminar: el libro tiene ventas registradas. Ponga el stock a 0 para retirarlo.'], 422);
        }

        if ($libro->prestamos()->exists()) {
            return response()->json(['message' => 'No se puede eliminar: el libro tiene préstamos registrados.'], 422);
        }

        $libro->delete();

        return response()->json(null, 204);
    }

    private function validar(Request $request, ?Libro $libro = null): array
    {
        return $request->validate([
            'titulo' => ['required', 'string', 'max:200'],
            'isbn' => ['required', 'string', 'max:20', Rule::unique('libros')->ignore($libro)],
            'autor_id' => ['required', 'integer', 'exists:autores,id'],
            'categoria_id' => ['required', 'integer', 'exists:categorias,id'],
            'editorial' => ['nullable', 'string', 'max:150'],
            'anio_publicacion' => ['nullable', 'integer', 'min:1000', 'max:'.(now()->year + 1)],
            'ejemplares_total' => ['sometimes', 'integer', 'min:1', 'max:10000'],
            'precio' => ['required', 'numeric', 'min:0', 'max:99999'],
            'precio_oferta' => ['nullable', 'numeric', 'min:0', 'lt:precio'],
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'paginas' => ['nullable', 'integer', 'min:1', 'max:20000'],
            'primera_frase' => ['nullable', 'string', 'max:500'],
            'ubicacion' => ['nullable', 'string', 'max:50'],
            'sinopsis' => ['nullable', 'string', 'max:5000'],
            'portada_url' => ['nullable', 'url:http,https', 'max:500'],
        ]);
    }
}
