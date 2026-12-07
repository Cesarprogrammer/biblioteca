// Generador de sopas de letras
import { PALABRAS, aleatorio } from './crucigrama.js';
import { NIVELES_BASE, TEMAS_GENERALES, intercalar } from './temas.js';

const generales = Object.fromEntries(
    Object.entries(TEMAS_GENERALES).map(([clave, t]) => [clave, { nombre: t.nombre, icono: t.icono, palabras: t.entradas.map(([p]) => p) }]),
);

export const TEMAS = {
    literatura: {
        nombre: 'Literatura',
        icono: 'mdi-book-open-variant',
        palabras: PALABRAS.map(([p]) => p),
    },
    autores: {
        nombre: 'Autores',
        icono: 'mdi-feather',
        palabras: ['NERUDA', 'BORGES', 'CORTAZAR', 'ORWELL', 'ALLENDE', 'RULFO', 'CERVANTES', 'LORCA', 'ASIMOV', 'BRADBURY', 'HARARI', 'MARQUEZ', 'MISTRAL', 'PAZ', 'FUENTES', 'BENEDETTI', 'GALEANO', 'DARIO', 'QUIROGA', 'SABATO'],
    },
    libro: {
        nombre: 'Partes del libro',
        icono: 'mdi-bookshelf',
        palabras: ['PAGINA', 'PORTADA', 'INDICE', 'CAPITULO', 'PROLOGO', 'EPILOGO', 'LOMO', 'TAPA', 'AUTOR', 'EDITORIAL', 'TINTA', 'HOJA', 'TITULO', 'DEDICATORIA', 'SOLAPA', 'ISBN', 'PARRAFO', 'NOTA', 'GLOSARIO', 'APENDICE'],
    },
    ...generales,
};

const DIR_BASICAS = [[0, 1], [1, 0]];
const DIR_DIAGONALES = [...DIR_BASICAS, [1, 1], [-1, 1]];
// También al revés
const DIR_TODAS = [...DIR_DIAGONALES, [0, -1], [-1, 0], [-1, -1], [1, -1]];

// oportunidades: selecciones que no son una palabra de la lista permitidas
export const NIVELES = {
    facil: { ...NIVELES_BASE.facil, tamano: 10, palabras: 8, direcciones: DIR_BASICAS, oportunidades: 8 },
    medio: { ...NIVELES_BASE.medio, tamano: 12, palabras: 10, direcciones: DIR_DIAGONALES, oportunidades: 6 },
    dificil: { ...NIVELES_BASE.dificil, tamano: 14, palabras: 12, direcciones: DIR_TODAS, oportunidades: 5 },
    profesional: { ...NIVELES_BASE.profesional, tamano: 15, palabras: 14, direcciones: DIR_TODAS, oportunidades: 4 },
    // En «Genio» la lista solo muestra la primera letra de cada palabra
    genio: { ...NIVELES_BASE.genio, tamano: 16, palabras: 16, direcciones: DIR_TODAS, ocultas: true, oportunidades: 3 },
};

// Letras de relleno con frecuencias parecidas al español (para que no «canten» las palabras)
const RELLENO = 'AAAAAAEEEEEEEOOOOOSSSSRRRRNNNNIIIIILLLLDDDTTTCCCUUUMMPPBGVYQHFZJXK';

function barajar(lista, rng) {
    const r = [...lista];
    for (let i = r.length - 1; i > 0; i--) {
        const j = Math.floor(rng() * (i + 1));
        [r[i], r[j]] = [r[j], r[i]];
    }
    return r;
}

/**
 * @returns {{ tamano, letras: string[][], palabras: {palabra, celdas: [f,c][]}[] }}
 */
export function generarSopa(semilla, temas = 'literatura', nivel = 'facil') {
    const rng = aleatorio(semilla);
    const { tamano, palabras: cuantas, direcciones } = NIVELES[nivel];
    // Uno o varios temas: se toman palabras de cada uno por turnos para que la mezcla sea pareja
    const candidatas = intercalar([].concat(temas).map((t) => barajar(TEMAS[t].palabras.filter((p) => p.length <= tamano), rng)));
    const letras = Array.from({ length: tamano }, () => Array(tamano).fill(null));
    const colocadas = [];

    // Las largas primero: cuesta más encajarlas
    const orden = candidatas.slice(0, cuantas + 8).sort((a, b) => b.length - a.length);

    for (const palabra of orden) {
        if (colocadas.length >= cuantas) break;
        let hecho = false;
        for (let intento = 0; intento < 250 && !hecho; intento++) {
            const [df, dc] = direcciones[Math.floor(rng() * direcciones.length)];
            const f0 = Math.floor(rng() * tamano);
            const c0 = Math.floor(rng() * tamano);
            const fFin = f0 + df * (palabra.length - 1);
            const cFin = c0 + dc * (palabra.length - 1);
            if (fFin < 0 || fFin >= tamano || cFin < 0 || cFin >= tamano) continue;

            const celdas = [];
            let cabe = true;
            for (let k = 0; k < palabra.length; k++) {
                const f = f0 + df * k;
                const c = c0 + dc * k;
                if (letras[f][c] && letras[f][c] !== palabra[k]) {
                    cabe = false;
                    break;
                }
                celdas.push([f, c]);
            }
            if (!cabe) continue;

            celdas.forEach(([f, c], k) => (letras[f][c] = palabra[k]));
            colocadas.push({ palabra, celdas });
            hecho = true;
        }
    }

    for (let f = 0; f < tamano; f++) {
        for (let c = 0; c < tamano; c++) {
            if (!letras[f][c]) letras[f][c] = RELLENO[Math.floor(rng() * RELLENO.length)];
        }
    }

    return {
        tamano,
        letras,
        palabras: colocadas.sort((a, b) => a.palabra.localeCompare(b.palabra, 'es')),
    };
}

/** Celdas en línea recta entre dos puntos (horizontal, vertical o diagonal); null si no están alineadas */
export function linea([f1, c1], [f2, c2]) {
    const df = Math.sign(f2 - f1);
    const dc = Math.sign(c2 - c1);
    const largoF = Math.abs(f2 - f1);
    const largoC = Math.abs(c2 - c1);
    if (largoF && largoC && largoF !== largoC) return null;
    const n = Math.max(largoF, largoC);
    return Array.from({ length: n + 1 }, (_, k) => [f1 + df * k, c1 + dc * k]);
}
