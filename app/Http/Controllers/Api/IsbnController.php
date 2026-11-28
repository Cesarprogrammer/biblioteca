<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Autor;
use App\Models\Libro;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Busca los datos de un libro por ISBN para rellenar el formulario del panel.
 * Fuente principal: Open Library (gratuita, sin clave).
 * Respaldo: Google Books, solo si se define GOOGLE_BOOKS_KEY en .env.
 */
class IsbnController extends Controller
{
    public function __invoke(string $isbn): JsonResponse
    {
        $isbn = strtoupper(preg_replace('/[^0-9Xx]/', '', $isbn));

        if (! preg_match('/^(\d{9}[\dX]|\d{13})$/', $isbn)) {
            return response()->json(['message' => 'El ISBN debe tener 10 o 13 dígitos.'], 422);
        }

        $datos = $this->openLibrary($isbn) ?? $this->googleBooks($isbn);

        if (! $datos) {
            return response()->json(['message' => 'No encontramos ese ISBN en Open Library. Puedes rellenar los datos a mano.'], 404);
        }

        // Relacionar con lo que ya existe en la biblioteca
        $autorNombre = $datos['autores'][0] ?? null;
        $datos['autor_id'] = $autorNombre ? $this->buscarAutor($autorNombre)?->id : null;
        $datos['autor_nombre'] = $autorNombre;
        $datos['ya_existe'] = Libro::where('isbn', $isbn)->value('id');
        $datos['isbn'] = $isbn;

        return response()->json($datos);
    }

    private function openLibrary(string $isbn): ?array
    {
        try {
            $libro = Http::timeout(8)->acceptJson()
                ->get('https://openlibrary.org/api/books', [
                    'bibkeys' => "ISBN:{$isbn}",
                    'format' => 'json',
                    'jscmd' => 'data',
                ])->json("ISBN:{$isbn}");

            if (! $libro) {
                return null;
            }

            // La sinopsis está en la "obra", no en la edición
            $sinopsis = null;
            $edicion = Http::timeout(6)->acceptJson()->get("https://openlibrary.org/isbn/{$isbn}.json");
            $obra = $edicion->json('works.0.key');
            if ($obra) {
                $descripcion = Http::timeout(6)->acceptJson()->get("https://openlibrary.org{$obra}.json")->json('description');
                $sinopsis = is_array($descripcion) ? ($descripcion['value'] ?? null) : $descripcion;
            }

            preg_match('/\d{4}/', $libro['publish_date'] ?? '', $anio);

            return [
                'titulo' => trim(($libro['title'] ?? '').(! empty($libro['subtitle']) ? ': '.$libro['subtitle'] : '')),
                'autores' => collect($libro['authors'] ?? [])->pluck('name')->all(),
                'editorial' => $libro['publishers'][0]['name'] ?? null,
                'anio_publicacion' => isset($anio[0]) ? (int) $anio[0] : null,
                'sinopsis' => $this->limpiarTexto($sinopsis),
                'portada_url' => $libro['cover']['large'] ?? $libro['cover']['medium'] ?? null,
                'fuente' => 'Open Library',
            ];
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    private function googleBooks(string $isbn): ?array
    {
        $clave = config('biblioteca.google_books_key');
        if (! $clave) {
            return null;
        }

        try {
            $info = Http::timeout(8)->get('https://www.googleapis.com/books/v1/volumes', [
                'q' => "isbn:{$isbn}",
                'key' => $clave,
            ])->json('items.0.volumeInfo');

            if (! $info) {
                return null;
            }

            $portada = $info['imageLinks']['thumbnail'] ?? null;

            return [
                'titulo' => trim(($info['title'] ?? '').(! empty($info['subtitle']) ? ': '.$info['subtitle'] : '')),
                'autores' => $info['authors'] ?? [],
                'editorial' => $info['publisher'] ?? null,
                'anio_publicacion' => isset($info['publishedDate']) ? (int) substr($info['publishedDate'], 0, 4) : null,
                'sinopsis' => $this->limpiarTexto($info['description'] ?? null),
                'portada_url' => $portada ? str_replace('http://', 'https://', $portada) : null,
                'fuente' => 'Google Books',
            ];
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /** Coincidencia sin distinguir mayúsculas ni acentos, también "Apellido, Nombre". */
    private function buscarAutor(string $nombre): ?Autor
    {
        $normalizar = fn ($t) => Str::of($t)->ascii()->lower()->replaceMatches('/[^a-z ]/', ' ')->squish()->value();
        $buscado = $normalizar($nombre);
        $invertido = str_contains($nombre, ',')
            ? $normalizar(implode(' ', array_reverse(array_map('trim', explode(',', $nombre, 2)))))
            : null;

        return Autor::select('id', 'nombre')->get()->first(function ($a) use ($normalizar, $buscado, $invertido) {
            $n = $normalizar($a->nombre);

            return $n === $buscado || ($invertido && $n === $invertido);
        });
    }

    private function limpiarTexto(?string $texto): ?string
    {
        if (! $texto) {
            return null;
        }

        // Quitar HTML, enlaces markdown y la coletilla "([source][1])" típica de Open Library
        $texto = strip_tags($texto);
        $texto = preg_replace('/\[([^\]]+)\]\[\d+\]/', '$1', $texto);
        $texto = preg_replace('/\(\s*\[?source\]?.*$/is', '', $texto);
        $texto = preg_replace('/-{3,}.*$/s', '', $texto);
        $texto = preg_replace('/\*{1,2}([^*\n]+)\*{1,2}/', '$1', $texto); // *énfasis* markdown

        return Str::limit(trim($texto), 4900, '…');
    }
}
