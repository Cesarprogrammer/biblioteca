// Generador de preguntas de razonamiento matemático: cálculo mental y series.
// Cada pregunta: { tipo, enunciado, respuesta, explicacion, opciones }
// Todas las respuestas son enteros no negativos.

const azar = (min, max) => min + Math.floor(Math.random() * (max - min + 1));
const uno = (lista) => lista[Math.floor(Math.random() * lista.length)];

function barajar(lista) {
    const r = [...lista];
    for (let i = r.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [r[i], r[j]] = [r[j], r[i]];
    }
    return r;
}

const calculo = (enunciado, respuesta, explicacion) => ({ tipo: 'calculo', enunciado: `${enunciado} = ?`, respuesta, explicacion });

/** Serie: muestra los términos y pide el siguiente */
function serie(terminos, explicacion) {
    const respuesta = terminos.pop();
    return { tipo: 'serie', enunciado: `${terminos.join(',  ')},  ?`, respuesta, explicacion };
}

// ---------- Cálculo ----------
const G = {
    suma: (max) => () => {
        const a = azar(1, max - 1);
        const b = azar(1, max - a);
        return calculo(`${a} + ${b}`, a + b, `${a} + ${b} = ${a + b}`);
    },
    resta: (max) => () => {
        const a = azar(5, max);
        const b = azar(1, a);
        return calculo(`${a} − ${b}`, a - b, `${a} − ${b} = ${a - b}`);
    },
    tabla: () => {
        const a = azar(2, 10);
        const b = azar(2, 10);
        return calculo(`${a} × ${b}`, a * b, `${a} × ${b} = ${a * b}`);
    },
    multiplicacion: () => {
        const a = azar(12, 99);
        const b = azar(3, 9);
        return calculo(`${a} × ${b}`, a * b, `${a} × ${b} = ${a * b}: ${Math.floor(a / 10) * 10} × ${b} + ${a % 10} × ${b}`);
    },
    division: () => {
        const b = azar(3, 12);
        const q = azar(3, 15);
        return calculo(`${b * q} ÷ ${b}`, q, `${b} × ${q} = ${b * q}, así que ${b * q} ÷ ${b} = ${q}`);
    },
    combinada: () => {
        const a = azar(2, 30);
        const b = azar(2, 9);
        const c = azar(2, 9);
        return calculo(`${a} + ${b} × ${c}`, a + b * c, `Primero se multiplica: ${b} × ${c} = ${b * c}; luego ${a} + ${b * c} = ${a + b * c}`);
    },
    parentesis: () => {
        const a = azar(2, 12);
        const b = azar(2, 9);
        const c = azar(2, 6);
        const d = azar(1, 20);
        const r = (a + b) * c - d;
        return calculo(`(${a} + ${b}) × ${c} − ${d}`, r, `Paréntesis: ${a} + ${b} = ${a + b}; × ${c} = ${(a + b) * c}; − ${d} = ${r}`);
    },
    porcentaje: () => {
        const p = uno([10, 20, 25, 50]);
        const n = (100 / p) * azar(2, 30);
        const r = (n * p) / 100;
        return calculo(`${p} % de ${n}`, r, `${p} % es ${n} ÷ ${100 / p} = ${r}`);
    },
    porcentajeDificil: () => {
        const p = uno([15, 30, 40, 60, 75]);
        const n = 20 * azar(2, 25);
        const r = (n * p) / 100;
        return calculo(`${p} % de ${n}`, r, `10 % de ${n} es ${n / 10}; ${p} % es ${n / 10} × ${p / 10} = ${r}`);
    },
    ecuacion: () => {
        const x = azar(2, 12);
        const a = azar(2, 9);
        const b = azar(1, 30);
        return {
            tipo: 'calculo',
            enunciado: `${a}x + ${b} = ${a * x + b}   →   x = ?`,
            respuesta: x,
            explicacion: `${a}x = ${a * x + b} − ${b} = ${a * x}; x = ${a * x} ÷ ${a} = ${x}`,
        };
    },
};

// ---------- Series ----------
const S = {
    aritmetica: (pasos, inicioMax = 20) => () => {
        const d = uno(pasos);
        const a = azar(1, inicioMax);
        return serie(Array.from({ length: 6 }, (_, i) => a + d * i), `Cada número suma ${d} al anterior`);
    },
    decreciente: () => {
        const d = azar(2, 9);
        const a = d * 6 + azar(5, 40);
        return serie(Array.from({ length: 6 }, (_, i) => a - d * i), `Cada número resta ${d} al anterior`);
    },
    geometrica: () => {
        const r = uno([2, 2, 3]);
        const a = azar(1, r === 2 ? 6 : 3);
        return serie(Array.from({ length: 6 }, (_, i) => a * r ** i), `Cada número se multiplica por ${r}`);
    },
    alterna: () => {
        const s = azar(3, 9);
        const b = azar(1, s - 1);
        const t = [azar(1, 15)];
        for (let i = 1; i < 7; i++) t.push(t[i - 1] + (i % 2 ? s : -b));
        return serie(t, `Se alterna: + ${s}, − ${b}`);
    },
    crecientes: () => {
        const a = azar(1, 20);
        const d0 = azar(1, 3);
        const t = [a];
        for (let i = 0; i < 5; i++) t.push(t[i] + d0 + i);
        return serie(t, `Lo que se suma crece de uno en uno: + ${d0}, + ${d0 + 1}, + ${d0 + 2}…`);
    },
    cuadrados: () => {
        const n0 = azar(1, 6);
        const k = uno([0, 0, 1, -1, 2]);
        const t = Array.from({ length: 6 }, (_, i) => (n0 + i) ** 2 + k);
        const extra = k ? ` ${k > 0 ? 'más' : 'menos'} ${Math.abs(k)}` : '';
        return serie(t, `Son cuadrados${extra}: ${n0}², ${n0 + 1}², ${n0 + 2}²…`);
    },
    fibonacci: () => {
        const t = [azar(1, 5), azar(2, 8)];
        for (let i = 2; i < 7; i++) t.push(t[i - 1] + t[i - 2]);
        return serie(t, 'Cada número es la suma de los dos anteriores');
    },
    intercalada: () => {
        const a = azar(1, 10);
        const da = azar(2, 6);
        const b = azar(20, 40);
        const db = azar(2, 5);
        const t = Array.from({ length: 8 }, (_, i) => (i % 2 ? b - db * ((i - 1) / 2) : a + da * (i / 2)));
        return serie(t, `Son dos series intercaladas: una sube de ${da} en ${da} y otra baja de ${db} en ${db}`);
    },
};

/** Generadores disponibles por nivel */
export const GENERADORES = {
    facil: [G.suma(20), G.resta(20), S.aritmetica([1, 2, 3, 5, 10], 10)],
    medio: [G.suma(100), G.resta(100), G.tabla, S.aritmetica([2, 3, 4, 5, 6, 7, 9, 11]), S.decreciente],
    dificil: [G.multiplicacion, G.division, G.combinada, S.geometrica, S.alterna, S.decreciente],
    profesional: [G.combinada, G.porcentaje, G.division, S.crecientes, S.cuadrados, S.fibonacci],
    genio: [G.parentesis, G.porcentajeDificil, G.ecuacion, S.intercalada, S.fibonacci, S.cuadrados, S.crecientes],
};

/** Respuestas falsas creíbles: cerca del resultado o con errores típicos */
function distractores(r, cuantos) {
    const candidatos = barajar([r + 1, r - 1, r + 2, r - 2, r + 10, r - 10, r + 5, r - 5, r * 2, Math.round(r / 2), r + 3, r - 3]);
    const unicos = [...new Set(candidatos.filter((n) => n >= 0 && n !== r))];
    return unicos.slice(0, cuantos);
}

/** Partida de n preguntas, sin enunciados repetidos y repartiendo los tipos por igual */
export function generarPartida(nivel, n = 10, opciones = 4) {
    const gens = GENERADORES[nivel];
    const vistas = new Set();
    const lista = [];
    let orden = [];
    let intentos = 0;
    while (lista.length < n && intentos++ < 500) {
        if (!orden.length) orden = barajar(gens);
        const p = orden[0]();
        if (vistas.has(p.enunciado) || p.respuesta < 0) continue;
        orden.shift();
        vistas.add(p.enunciado);
        lista.push({ ...p, opciones: barajar([p.respuesta, ...distractores(p.respuesta, opciones - 1)]) });
    }
    return lista;
}
