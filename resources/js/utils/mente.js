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
