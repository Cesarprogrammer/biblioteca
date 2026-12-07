// Generador de crucigramas: coloca palabras cruzándolas y numera las pistas.

/** Banco de palabras (sin tildes; la Ñ se admite) */
export const PALABRAS = [
    ['NOVELA', 'Obra narrativa extensa escrita en prosa'],
    ['POEMA', 'Composición escrita en verso'],
    ['VERSO', 'Cada una de las líneas de un poema'],
    ['RIMA', 'Coincidencia de sonidos al final de los versos'],
    ['AUTOR', 'Persona que escribe una obra'],
    ['PROLOGO', 'Texto que va antes del cuerpo de un libro'],
    ['CAPITULO', 'Cada una de las partes en que se divide un libro'],
    ['EPILOGO', 'Parte final que cierra una obra'],
    ['FABULA', 'Relato breve con moraleja, a menudo con animales'],
    ['MORALEJA', 'Enseñanza que deja una fábula'],
    ['CUENTO', 'Narración breve de ficción'],
    ['TRAMA', 'Conjunto de sucesos que forman una historia'],
    ['PROTAGONISTA', 'Personaje principal de una historia'],
    ['BIBLIOTECA', 'Lugar donde se guardan y prestan libros'],
    ['LIBRERIA', 'Tienda donde se venden libros'],
    ['LECTOR', 'Persona que lee'],
    ['PAGINA', 'Cada cara de una hoja de un libro'],
    ['PORTADA', 'Cubierta delantera de un libro'],
    ['EDITORIAL', 'Empresa que publica libros'],
    ['METAFORA', 'Figura que identifica dos cosas por su semejanza'],
    ['ENSAYO', 'Texto en prosa que reflexiona sobre un tema'],
    ['MACONDO', 'Pueblo de «Cien años de soledad»'],
    ['QUIJOTE', 'Hidalgo que enloqueció leyendo libros de caballerías'],
    ['SANCHO', 'Fiel escudero del ingenioso hidalgo'],
    ['COMALA', 'Pueblo al que llega Juan Preciado buscando a su padre'],
    ['PRINCIPITO', 'Pequeño viajero del asteroide B 612'],
    ['ROSA', 'Flor que cuidaba el principito'],
    ['NERUDA', 'Poeta chileno de «Veinte poemas de amor»'],
    ['BORGES', 'Autor argentino de «Ficciones»'],
    ['CORTAZAR', 'Autor de «Rayuela»'],
    ['ORWELL', 'Autor de «1984»'],
    ['ALLENDE', 'Autora de «La casa de los espíritus»'],
    ['RULFO', 'Autor de «Pedro Páramo»'],
    ['CERVANTES', 'Escribió «Don Quijote de la Mancha»'],
    ['LORCA', 'Poeta granadino del «Romancero gitano»'],
    ['DISTOPIA', 'Sociedad imaginaria indeseable, como la de «1984»'],
    ['MARTE', 'Planeta de las crónicas de Bradbury'],
    ['ROBOT', 'Máquina regida por las tres leyes de Asimov'],
    ['TINTA', 'Líquido con el que se escribe con pluma'],
    ['PLUMA', 'Instrumento antiguo para escribir'],
    ['SONETO', 'Poema de catorce versos'],
    ['MEMORIA', 'Capacidad que entrenas con estos juegos'],
    ['SILENCIO', 'Lo que se pide en una biblioteca'],
    ['HISTORIA', 'Relato de acontecimientos'],
    ['ESTROFA', 'Grupo de versos de un poema'],
    ['DIALOGO', 'Conversación entre personajes'],
    ['HEROE', 'Personaje que realiza hazañas'],
    ['LEYENDA', 'Relato tradicional que mezcla hechos reales e imaginarios'],
    ['SAGA', 'Serie de libros sobre la misma historia'],
    ['INDICE', 'Lista de capítulos con su página'],
];

/** Números pseudoaleatorios reproducibles a partir de una semilla (mulberry32) */
export function aleatorio(semilla) {
    let a = typeof semilla === 'string' ? [...semilla].reduce((h, c) => (Math.imul(h ^ c.charCodeAt(0), 2654435761) >>> 0), 1) : semilla >>> 0;
    return () => {
        a |= 0;
        a = (a + 0x6d2b79f5) | 0;
        let t = Math.imul(a ^ (a >>> 15), 1 | a);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

/** Baraja con un generador reproducible (misma semilla → mismo orden) */
export function barajar(lista, rng) {
    const r = [...lista];
    for (let i = r.length - 1; i > 0; i--) {
        const j = Math.floor(rng() * (i + 1));
        [r[i], r[j]] = [r[j], r[i]];
    }
    return r;
}

const clave = (f, c) => `${f},${c}`;

/** ¿Cabe la palabra en (fila, col, dir) sin pisar ni pegarse a otras? Devuelve nº de cruces o -1 */
function cruces(celdas, palabra, fila, col, dir) {
    const [df, dc] = dir === 'H' ? [0, 1] : [1, 0];
    const antes = celdas.get(clave(fila - df, col - dc));
    const despues = celdas.get(clave(fila + df * palabra.length, col + dc * palabra.length));
    if (antes || despues) return -1;

    let n = 0;
    for (let k = 0; k < palabra.length; k++) {
        const f = fila + df * k;
        const c = col + dc * k;
        const celda = celdas.get(clave(f, c));
        if (celda) {
            if (celda.letra !== palabra[k] || celda.dirs.has(dir)) return -1;
            n++;
        } else {
            // Los vecinos laterales deben estar vacíos para no formar palabras falsas
            if (celdas.get(clave(f + dc, c + df)) || celdas.get(clave(f - dc, c - df))) return -1;
        }
    }
    return n;
}

function colocar(celdas, palabra, fila, col, dir) {
    const [df, dc] = dir === 'H' ? [0, 1] : [1, 0];
    for (let k = 0; k < palabra.length; k++) {
        const k2 = clave(fila + df * k, col + dc * k);
        const celda = celdas.get(k2) ?? { letra: palabra[k], dirs: new Set() };
        celda.dirs.add(dir);
        celdas.set(k2, celda);
    }
}

function intento(entradas, rng) {
    const celdas = new Map();
    const colocadas = [];
    const [primera, ...resto] = entradas;
    colocar(celdas, primera[0], 0, 0, 'H');
    colocadas.push({ palabra: primera[0], pista: primera[1], fila: 0, col: 0, dir: 'H' });

    for (const [palabra, pista] of resto) {
        const opciones = [];
        for (const p of colocadas) {
            for (let i = 0; i < p.palabra.length; i++) {
                for (let j = 0; j < palabra.length; j++) {
                    if (p.palabra[i] !== palabra[j]) continue;
                    const dir = p.dir === 'H' ? 'V' : 'H';
                    const fila = p.dir === 'H' ? p.fila - j : p.fila + i;
                    const col = p.dir === 'H' ? p.col + i : p.col - j;
                    const n = cruces(celdas, palabra, fila, col, dir);
                    if (n > 0) opciones.push({ fila, col, dir, n: n + rng() * 0.5 });
                }
            }
        }
        if (!opciones.length) continue;
        opciones.sort((a, b) => b.n - a.n);
        const { fila, col, dir } = opciones[0];
        colocar(celdas, palabra, fila, col, dir);
        colocadas.push({ palabra, pista, fila, col, dir });
    }
    return { celdas, colocadas };
}

/**
 * Genera un crucigrama.
 * @param {string|number} semilla misma semilla → mismo crucigrama
 * @param {number} cuantas palabras a intentar colocar
 * @param {Array<[string, string]>} banco pares [PALABRA, pista] (por defecto, literatura)
 */
export function generarCrucigrama(semilla, cuantas = 12, banco = PALABRAS) {
    const rng = aleatorio(semilla);
    const elegidas = barajar(banco, rng).slice(0, cuantas + 6);
    // Lado máximo deseable: con muchas palabras se permite una rejilla algo mayor
    const lado = cuantas > 12 ? 19 : 15;
    let mejor = null;

    for (let t = 0; t < 60; t++) {
        // Empezar por palabras largas ayuda a cruzar más
        const orden = barajar(elegidas, rng).sort((a, b) => b[0].length - a[0].length + (rng() - 0.5) * 6).slice(0, cuantas + 4);
        const r = intento(orden, rng);
        const filas = r.colocadas.flatMap((p) => [p.fila, p.fila + (p.dir === 'V' ? p.palabra.length - 1 : 0)]);
        const cols = r.colocadas.flatMap((p) => [p.col, p.col + (p.dir === 'H' ? p.palabra.length - 1 : 0)]);
        const alto = Math.max(...filas) - Math.min(...filas) + 1;
        const ancho = Math.max(...cols) - Math.min(...cols) + 1;
        // Más palabras y una forma más cuadrada y compacta (que quepa en pantalla y en una hoja)
        const puntuacion = Math.min(r.colocadas.length, cuantas) * 100 - alto * ancho - Math.abs(alto - ancho) * 8 - Math.max(0, Math.max(alto, ancho) - lado) * 60;
        if (!mejor || puntuacion > mejor.puntuacion) mejor = { ...r, puntuacion };
    }

    // Recortar a las primeras «cuantas» palabras que entraron y normalizar coordenadas
    const colocadas = mejor.colocadas.slice(0, cuantas);
    const minF = Math.min(...colocadas.map((p) => p.fila));
    const minC = Math.min(...colocadas.map((p) => p.col));
    for (const p of colocadas) {
        p.fila -= minF;
        p.col -= minC;
    }
    const filas = Math.max(...colocadas.map((p) => p.fila + (p.dir === 'V' ? p.palabra.length : 1)));
    const columnas = Math.max(...colocadas.map((p) => p.col + (p.dir === 'H' ? p.palabra.length : 1)));

    // Rejilla de soluciones
    const solucion = Array.from({ length: filas }, () => Array(columnas).fill(null));
    for (const p of colocadas) {
        for (let k = 0; k < p.palabra.length; k++) {
            const f = p.fila + (p.dir === 'V' ? k : 0);
            const c = p.col + (p.dir === 'H' ? k : 0);
            solucion[f][c] = p.palabra[k];
        }
    }

    // Numeración en orden de lectura
    const inicios = new Map();
    let numero = 0;
    for (let f = 0; f < filas; f++) {
        for (let c = 0; c < columnas; c++) {
            if (colocadas.some((p) => p.fila === f && p.col === c)) inicios.set(clave(f, c), ++numero);
        }
    }
    const palabras = colocadas
        .map((p, i) => ({ ...p, id: i, numero: inicios.get(clave(p.fila, p.col)) }))
        .sort((a, b) => a.numero - b.numero);

    return {
        filas,
        columnas,
        solucion,
        numeros: inicios,
        palabras,
        horizontales: palabras.filter((p) => p.dir === 'H'),
        verticales: palabras.filter((p) => p.dir === 'V'),
    };
}

/** Celdas (f, c) que ocupa una palabra */
export function celdasDe(p) {
    return Array.from({ length: p.palabra.length }, (_, k) => [p.fila + (p.dir === 'V' ? k : 0), p.col + (p.dir === 'H' ? k : 0)]);
}
