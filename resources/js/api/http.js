import axios from 'axios';

const http = axios.create({
    baseURL: '/api',
    withCredentials: true,
    withXSRFToken: true,
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

let alNoAutenticado = null;

/** Registra qué hacer cuando la API responde 401 (sesión expirada). */
export function onUnauthorized(callback) {
    alNoAutenticado = callback;
}

http.interceptors.response.use(
    (response) => response,
    (error) => {
        const status = error.response?.status;
        const url = error.config?.url ?? '';
        const esConsultaDeSesion = url === '/user';
        const esPortalSocio = url.startsWith('/portal'); // la sesión del socio se gestiona aparte

        if ((status === 401 || status === 419) && !esConsultaDeSesion && !esPortalSocio && alNoAutenticado) {
            alNoAutenticado();
        }

        return Promise.reject(error);
    },
);

/** Pide la cookie CSRF de Sanctum (ruta fuera de /api). */
export function csrfCookie() {
    return http.get('/sanctum/csrf-cookie', { baseURL: '/' });
}

/** Mensaje legible a partir de un error de axios. */
export function mensajeError(error, porDefecto = 'Ha ocurrido un error inesperado.') {
    return error?.response?.data?.message || porDefecto;
}

/** Errores de validación (422) por campo: { campo: ['mensaje'] } */
export function erroresValidacion(error) {
    return error?.response?.status === 422 ? error.response.data.errors || {} : {};
}

export default http;
