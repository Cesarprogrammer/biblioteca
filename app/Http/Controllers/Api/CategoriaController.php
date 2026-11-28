<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\PaginaListados;
use App\Http\Controllers\Controller;
use App\Models\Categoria;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoriaController extends Controller
{
    use PaginaListados;

    public function index(Request $request)
    {
        return $this->paginar(
            Categoria::query()->withCount('libros'),
            $request,
            ['nombre', 'descripcion'],
            ['id', 'nombre', 'libros_count'],
            'nombre',
            'asc',
        );
    }

    public function store(Request $request): JsonResponse
    {
        $categoria = Categoria::create($this->validar($request));

        return response()->json($categoria, 201);
    }

    public function show(Categoria $categoria): Categoria
    {
        return $categoria;
    }

    public function update(Request $request, Categoria $categoria): Categoria
    {
        $categoria->update($this->validar($request, $categoria));

        return $categoria;
    }

    public function destroy(Categoria $categoria): JsonResponse
    {
        if ($categoria->libros()->exists()) {
            return response()->json(['message' => 'No se puede eliminar: la categoría tiene libros asociados.'], 422);
        }

        $categoria->delete();

        return response()->json(null, 204);
    }

    private function validar(Request $request, ?Categoria $categoria = null): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:100', Rule::unique('categorias')->ignore($categoria)],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
