<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MovimientoPunto;
use App\Models\Socio;
use App\Services\Club;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * «Mente activa»: juegos de palabras, de habilidades cognitivas y reto de lectura sin pantalla.
 * Las actividades y sus puntos se definen en config/tienda.php (clave «mente»).
 *
 * Para que los puntos no se consigan con una simple petición, el servidor
 * apunta cuándo empezó cada actividad (en la sesión) y exige un tiempo mínimo real.
 */
class MenteController extends Controller
{
    public function __construct(private Club $club)
    {
    }

    /** Qué actividades se han completado hoy (con premio) */
    public function estado(): JsonResponse
    {
        $socio = Auth::guard('socio')->user();

        return response()->json([
            'sesion' => (bool) $socio,
            'actividades' => collect(config('tienda.mente'))->map(fn ($a, $clave) => [
                'clave' => $clave,
                'nombre' => $a['nombre'],
                'puntos' => $a['puntos'],
                'completada_hoy' => $socio ? $this->premiadaHoy($socio, $clave) : false,
            ])->values(),
            'total_completadas' => $socio ? $this->totalCompletadas($socio) : 0,
        ]);
    }

    /** Marca el inicio de una actividad (también sin sesión: se usa si luego entra) */
    public function iniciar(Request $request, string $juego): JsonResponse
    {
        abort_unless(config("tienda.mente.{$juego}"), 404);
        $request->session()->put("mente.{$juego}", now()->timestamp);

        return response()->json(['iniciado' => true]);
    }

    public function completar(Request $request, string $juego): JsonResponse
    {
        $config = config("tienda.mente.{$juego}");
        abort_unless($config, 404);

        $socio = Auth::guard('socio')->user();
        $inicio = $request->session()->pull("mente.{$juego}");
        $segundos = $inicio ? now()->timestamp - $inicio : 0;

        if (! $inicio || $segundos < $config['minimo_segundos']) {
            return response()->json([
                'puntos_ganados' => 0,
                'motivo' => 'Actividad demasiado corta para sumar puntos.',
                'saldo' => $socio->puntos,
            ]);
        }

        $ganados = 0;
        DB::transaction(function () use ($socio, $juego, $config, &$ganados) {
            Socio::lockForUpdate()->find($socio->id);
            if (! $this->premiadaHoy($socio, $juego)) {
                $ganados = $config['puntos'];
                $this->club->otorgar($socio, $ganados, 'mente', "{$config['nombre']} completado");
            }
        });

        return response()->json([
            'puntos_ganados' => $ganados,
            'motivo' => $ganados ? null : 'Hoy ya sumaste puntos con esta actividad. ¡Vuelve mañana!',
            'saldo' => $socio->refresh()->puntos,
            'total_completadas' => $this->totalCompletadas($socio),
        ]);
    }

    private function premiadaHoy(Socio $socio, string $juego): bool
    {
        return MovimientoPunto::where('socio_id', $socio->id)
            ->where('motivo', 'mente')
            ->where('concepto', config("tienda.mente.{$juego}.nombre").' completado')
            ->where('created_at', '>=', today())
            ->exists();
    }

    private function totalCompletadas(Socio $socio): int
    {
        return MovimientoPunto::where('socio_id', $socio->id)->where('motivo', 'mente')->count();
    }
}
