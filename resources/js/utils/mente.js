import http from '@/api/http';
import { useSocioStore } from '@/stores/socio';

/** Avisa al servidor de que empieza una actividad (cuenta el tiempo real jugado). */
export async function iniciarActividad(juego) {
    try {
        await http.get('/sanctum/csrf-cookie', { baseURL: '/' });
        await http.post(`/publico/mente/${juego}/iniciar`);
    } catch {
        // Sin conexión: se puede jugar igual, solo que sin puntos
    }
}

/**
 * Registra la actividad completada. Devuelve { puntos_ganados, motivo } o
 * { sinSesion: true } si no hay cliente con sesión.
 */
export async function completarActividad(juego) {
    const socio = useSocioStore();
    if (!socio.autenticado) return { sinSesion: true, puntos_ganados: 0 };

    try {
        const { data } = await http.post(`/portal/mente/${juego}/completar`);
        socio.fijarPuntos(data.saldo);
        return data;
    } catch {
        return { puntos_ganados: 0, motivo: 'No se pudieron registrar los puntos.' };
    }
}

/**
 * Cierra una partida: si se alcanzó el mínimo, registra la actividad;
 * si no, devuelve un motivo para mostrarlo en el diálogo final.
 */
export function premiarSi(aprobado, juego, motivo = 'Necesitas acertar al menos la mitad para sumar puntos. ¡Inténtalo otra vez!') {
    return aprobado ? completarActividad(juego) : Promise.resolve({ puntos_ganados: 0, motivo });
}

/** Copia barajada de una lista (Fisher–Yates) */
export function barajar(lista) {
    const r = [...lista];
    for (let i = r.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [r[i], r[j]] = [r[j], r[i]];
    }
    return r;
}

/** Entero aleatorio en [min, max] */
export function entero(min, max) {
    return min + Math.floor(Math.random() * (max - min + 1));
}

/** 75 → «1:15» */
export function formatoReloj(segundos) {
    return `${Math.floor(segundos / 60)}:${String(segundos % 60).padStart(2, '0')}`;
}
