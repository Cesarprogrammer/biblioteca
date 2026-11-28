<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Libro;
use App\Services\Club;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Juego «Primeras líneas»: adivina el libro por su primera frase.
 * La respuesta viaja cifrada en el token; el navegador no puede verla.
 */
class JuegoController extends Controller
{
    public function __construct(private Club $club)
    {
    }

    public function ronda(Request $request): JsonResponse
    {
        // Evitar repetir las últimas frases que ya vio este visitante
        $vistos = array_slice((array) $request->session()->get('juego_vistos', []), -6);

        $correcto = Libro::whereNotNull('primera_frase')
            ->when(count($vistos) > 0, fn ($q) => $q->whereNotIn('id', $vistos))
            ->inRandomOrder()->first()
            ?? Libro::whereNotNull('primera_frase')->inRandomOrder()->first();

        abort_unless($correcto, 404, 'Todavía no hay frases para jugar.');

        $request->session()->put('juego_vistos', [...$vistos, $correcto->id]);

        $opciones = Libro::whereKeyNot($correcto->id)->inRandomOrder()->limit(3)->get(['id', 'titulo', 'autor_id'])
            ->push($correcto)
            ->load('autor:id,nombre')
            ->shuffle()
            ->map(fn ($l) => ['id' => $l->id, 'titulo' => $l->titulo, 'autor' => $l->autor?->nombre])
            ->values();

        $socio = Auth::guard('socio')->user();

        return response()->json([
            'token' => Crypt::encryptString(json_encode(['id' => $correcto->id, 't' => now()->timestamp])),
            'frase' => $correcto->primera_frase,
            'opciones' => $opciones,
            'premio' => $this->estadoPremio($socio),
        ]);
    }

    public function responder(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'token' => ['required', 'string'],
            'libro_id' => ['required', 'integer'],
        ]);

        try {
            $ronda = json_decode(Crypt::decryptString($datos['token']), true);
        } catch (DecryptException) {
            abort(422, 'Ronda no válida.');
        }

        // Un token sirve una sola vez y caduca a los 10 minutos
        $usados = (array) $request->session()->get('juego_tokens', []);
        $huella = sha1($datos['token']);
        abort_if(in_array($huella, $usados, true) || now()->timestamp - $ronda['t'] > 600, 422, 'Esta ronda ya terminó. ¡Prueba con otra!');
        $request->session()->put('juego_tokens', array_slice([...$usados, $huella], -50));

        $acierto = (int) $ronda['id'] === (int) $datos['libro_id'];
        $socio = Auth::guard('socio')->user();
        $ganados = 0;

        if ($acierto && $socio) {
            // Bloqueo por socio para que dos pestañas a la vez no superen el máximo diario
            DB::transaction(function () use ($socio, &$ganados) {
                $socio->newQuery()->lockForUpdate()->find($socio->id);
                if ($this->club->aciertosDeHoy($socio) < config('tienda.puntos.juego_max_diario')) {
                    $ganados = config('tienda.puntos.juego_acierto');
                    $this->club->otorgar($socio, $ganados, 'juego', 'Acierto en «Primeras líneas»');
                }
            });
        }

        $libro = Libro::with(['autor:id,nombre', 'categoria:id,nombre'])
            ->find($ronda['id'], ['id', 'titulo', 'autor_id', 'categoria_id', 'portada_url', 'precio', 'precio_oferta', 'stock', 'anio_publicacion']);

        return response()->json([
            'acierto' => $acierto,
            'correcto' => $libro,
            'puntos_ganados' => $ganados,
            'premio' => $this->estadoPremio($socio?->refresh()),
        ]);
    }

    private function estadoPremio($socio): array
    {
        $max = config('tienda.puntos.juego_max_diario');
        $hoy = $socio ? $this->club->aciertosDeHoy($socio) : 0;

        return [
            'sesion' => (bool) $socio,
            'puntos_por_acierto' => config('tienda.puntos.juego_acierto'),
            'max_diario' => $max,
            'restantes_hoy' => max(0, $max - $hoy),
            'saldo' => $socio?->puntos,
        ];
    }
}
