/** 'YYYY-MM-DD' (o ISO) → 'DD/MM/YYYY' */
export function fecha(valor) {
    if (!valor) return '—';
    const [y, m, d] = String(valor).slice(0, 10).split('-');
    return `${d}/${m}/${y}`;
}

/** Fecha local de hoy (+/- días) en formato 'YYYY-MM-DD' para inputs type="date" */
export function hoy(dias = 0) {
    const f = new Date();
    f.setDate(f.getDate() + dias);
    const mm = String(f.getMonth() + 1).padStart(2, '0');
    const dd = String(f.getDate()).padStart(2, '0');
    return `${f.getFullYear()}-${mm}-${dd}`;
}

/** Convierte una lista de la API en opciones { title, value } para v-autocomplete */
export function opciones(lista, titulo, valor = 'id') {
    return lista.map((x) => ({
        title: typeof titulo === 'function' ? titulo(x) : x[titulo],
        value: x[valor],
    }));
}
