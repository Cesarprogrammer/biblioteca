<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\PaginaListados;
use App\Http\Controllers\Controller;
use App\Models\Prestamo;
use App\Models\Socio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SocioController extends Controller
{
    use PaginaListados;

    public function index(Request $request)
    {
        $query = Socio::query()->withCount('pedidos');

        if ($request->boolean('solo_activos')) {
            $query->where('activo', true);
        }

        $pagina = $this->paginar(
            $query,
            $request,
            ['documento', 'nombre', 'apellido', 'email'],
            ['id', 'documento', 'nombre', 'apellido', 'email', 'activo', 'puntos'],
            'apellido',
            'asc',
        );

        // Si puede entrar al portal web (no se expone la contraseña)
        $pagina->getCollection()->each->append('tiene_acceso');

        return $pagina;
    }

    public function store(Request $request): JsonResponse
    {
        $socio = Socio::create($this->validar($request));

        return response()->json($socio, 201);
    }

    public function show(Socio $socio): Socio
    {
        return $socio->load(['prestamos' => fn ($q) => $q->with('libro:id,titulo')->latest('id')]);
    }

    public function update(Request $request, Socio $socio): Socio
    {
        $socio->update($this->validar($request, $socio));

        return $socio;
    }

    public function destroy(Socio $socio): JsonResponse
    {
        if ($socio->pedidos()->exists() || $socio->prestamos()->exists()) {
            return response()->json(['message' => 'No se puede eliminar: el cliente tiene pedidos registrados. Puede desactivar su cuenta.'], 422);
        }

        $socio->delete();

        return response()->json(null, 204);
    }

    private function validar(Request $request, ?Socio $socio = null): array
    {
        $datos = $request->validate([
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
            'documento' => ['nullable', 'string', 'max:20', Rule::unique('socios')->ignore($socio)],
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('socios')->ignore($socio)],
            'telefono' => ['nullable', 'string', 'max:30'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'activo' => ['boolean'],
        ]);

        // Contraseña del portal web: vacía = no se cambia
        if (empty($datos['password'])) {
            unset($datos['password']);
        }

        return $datos;
    }
}
