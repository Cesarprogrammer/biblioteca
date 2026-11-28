<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\PaginaListados;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    use PaginaListados;

    public function index(Request $request)
    {
        return $this->paginar(
            User::query(),
            $request,
            ['name', 'email'],
            ['id', 'name', 'email', 'role', 'activo'],
            'name',
            'asc',
        );
    }

    public function store(Request $request): JsonResponse
    {
        $user = User::create($this->validar($request));

        return response()->json($user, 201);
    }

    public function update(Request $request, User $user): User
    {
        $datos = $this->validar($request, $user);

        if (blank($datos['password'] ?? null)) {
            unset($datos['password']);
        }

        if ($user->is($request->user())) {
            if (($datos['activo'] ?? true) === false) {
                throw ValidationException::withMessages(['activo' => 'No puede desactivar su propio usuario.']);
            }
            if ($datos['role'] !== User::ROLE_ADMIN) {
                throw ValidationException::withMessages(['role' => 'No puede quitarse el rol de administrador.']);
            }
        }

        $user->update($datos);

        return $user;
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->is($request->user())) {
            return response()->json(['message' => 'No puede eliminar su propio usuario.'], 422);
        }

        if ($user->prestamos()->exists()) {
            return response()->json(['message' => 'El usuario registró préstamos. Desactívelo en lugar de eliminarlo.'], 422);
        }

        $user->delete();

        return response()->json(null, 204);
    }

    private function validar(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::in(User::ROLES)],
            'activo' => ['boolean'],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::min(8)],
        ]);
    }
}
