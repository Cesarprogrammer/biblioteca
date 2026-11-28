<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\PaginaListados;
use App\Http\Controllers\Controller;
use App\Models\Autor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AutorController extends Controller
{
    use PaginaListados;

    public function index(Request $request)
    {
        return $this->paginar(
            Autor::query()->withCount('libros'),
            $request,
            ['nombre', 'nacionalidad'],
            ['id', 'nombre', 'nacionalidad', 'fecha_nacimiento', 'libros_count'],
            'nombre',
            'asc',
        );
    }

    public function store(Request $request): JsonResponse
    {
        $autor = Autor::create($this->validar($request));

        return response()->json($autor, 201);
    }

    public function show(Autor $autor): Autor
    {
        return $autor;
    }

    public function update(Request $request, Autor $autor): Autor
    {
        $autor->update($this->validar($request));

        return $autor;
    }

    public function destroy(Autor $autor): JsonResponse
    {
        if ($autor->libros()->exists()) {
            return response()->json(['message' => 'No se puede eliminar: el autor tiene libros asociados.'], 422);
        }

        $autor->delete();

        return response()->json(null, 204);
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'nacionalidad' => ['nullable', 'string', 'max:100'],
            'fecha_nacimiento' => ['nullable', 'date', 'before:today'],
            'biografia' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
