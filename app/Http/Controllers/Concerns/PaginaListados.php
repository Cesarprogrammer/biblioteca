<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Búsqueda, ordenación y paginación homogénea para v-data-table-server.
 * Parámetros: search, sort_by, sort_dir (asc|desc), per_page (-1 = todos), page.
 */
trait PaginaListados
{
    protected function paginar(
        Builder $query,
        Request $request,
        array $buscables = [],
        array $ordenables = [],
        string $ordenPorDefecto = 'id',
        string $direccionPorDefecto = 'desc',
    ): LengthAwarePaginator {
        $search = trim((string) $request->query('search', ''));

        if ($search !== '' && $buscables) {
            $query->where(function (Builder $q) use ($buscables, $search) {
                foreach ($buscables as $campo) {
                    if (str_contains($campo, '.')) {
                        [$relacion, $columna] = explode('.', $campo, 2);
                        $q->orWhereHas($relacion, fn (Builder $r) => $r->where($columna, 'like', "%{$search}%"));
                    } else {
                        $q->orWhere($campo, 'like', "%{$search}%");
                    }
                }
            });
        }

        $sortBy = $request->query('sort_by');
        $sortDir = strtolower((string) $request->query('sort_dir')) === 'desc' ? 'desc' : 'asc';

        if ($sortBy && in_array($sortBy, $ordenables, true)) {
            $query->orderBy($sortBy, $sortDir);
        } else {
            $query->orderBy($ordenPorDefecto, $direccionPorDefecto);
        }

        $perPage = (int) $request->query('per_page', 10);
        if ($perPage === -1) {
            $perPage = max(1, (clone $query)->count());
        }

        return $query->paginate(min(max($perPage, 1), 1000));
    }
}
