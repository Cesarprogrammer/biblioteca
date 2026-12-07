// Temas para «Mente activa» (memorama, crucigrama y sopa de letras).
//
// Cada entrada: [PALABRA, pista, emoji]
//  - PALABRA: en mayúsculas, sin tildes ni espacios (la Ñ se admite).
//  - pista: se usa en el crucigrama.
//  - emoji: se usa en el memorama (imagen ↔ palabra).
// Para que los cinco niveles funcionen bien, cada tema necesita al menos 22 entradas
// y la mayoría de palabras de 10 letras o menos.
import { PALABRAS } from './crucigrama.js';

export const TEMAS_GENERALES = {
    animales: {
        nombre: 'Animales',
        icono: 'mdi-paw',
        entradas: [
            ['ELEFANTE', 'El mamífero terrestre más grande; tiene trompa', '🐘'],
            ['JIRAFA', 'Animal de cuello larguísimo', '🦒'],
            ['LEON', 'Felino conocido como el rey de la selva', '🦁'],
            ['TIGRE', 'Felino naranja con rayas negras', '🐯'],
            ['CEBRA', 'Équido africano a rayas blancas y negras', '🦓'],
            ['PINGUINO', 'Ave que no vuela y vive en zonas heladas', '🐧'],
            ['DELFIN', 'Mamífero marino muy inteligente y juguetón', '🐬'],
            ['BALLENA', 'El animal más grande del planeta', '🐋'],
            ['TORTUGA', 'Reptil que lleva su casa a cuestas', '🐢'],
            ['CABALLO', 'Animal que relincha y se monta', '🐴'],
            ['CONEJO', 'Animal de orejas largas que salta', '🐰'],
            ['BUHO', 'Ave nocturna que gira mucho la cabeza', '🦉'],
            ['PULPO', 'Molusco de ocho brazos', '🐙'],
            ['MARIPOSA', 'Insecto que antes fue oruga', '🦋'],
            ['ABEJA', 'Insecto que produce miel', '🐝'],
            ['CAMELLO', 'Animal del desierto con dos jorobas', '🐫'],
            ['CANGURO', 'Marsupial australiano que avanza a saltos', '🦘'],
            ['COCODRILO', 'Gran reptil de río con poderosas mandíbulas', '🐊'],
            ['GORILA', 'El simio más grande del mundo', '🦍'],
            ['AGUILA', 'Ave rapaz de vista muy aguda', '🦅'],
            ['LOBO', 'Cánido salvaje que aúlla a la luna', '🐺'],
            ['ARDILLA', 'Roedor de cola esponjosa que guarda nueces', '🐿️'],
            ['OSO', 'Mamífero grande que hiberna en invierno', '🐻'],
            ['ZORRO', 'Cánido astuto de cola espesa', '🦊'],
            ['RANA', 'Anfibio que croa', '🐸'],
            ['SERPIENTE', 'Reptil sin patas que se arrastra', '🐍'],
        ],
    },
    frutas: {
        nombre: 'Frutas y verduras',
        icono: 'mdi-food-apple',
        entradas: [
            ['MANZANA', 'Fruta que, según la leyenda, cayó sobre Newton', '🍎'],
            ['PLATANO', 'Fruta alargada y amarilla, rica en potasio', '🍌'],
            ['NARANJA', 'Cítrico que se llama igual que su color', '🍊'],
            ['FRESA', 'Fruta roja con las semillas por fuera', '🍓'],
            ['UVA', 'Fruta en racimo con la que se hace vino', '🍇'],
            ['SANDIA', 'Fruta grande, verde por fuera y roja por dentro', '🍉'],
            ['PIÑA', 'Fruta tropical con corona de hojas', '🍍'],
            ['CEREZA', 'Fruto pequeño y rojo que suele ir en pareja', '🍒'],
            ['LIMON', 'Cítrico ácido que acompaña los tacos', '🍋'],
            ['MANGO', 'Fruta tropical de pulpa amarilla y hueso grande', '🥭'],
            ['DURAZNO', 'Fruta de piel aterciopelada, también llamada melocotón', '🍑'],
            ['PERA', 'Fruta con forma de campana', '🍐'],
            ['COCO', 'Fruto de palmera con agua en su interior', '🥥'],
            ['KIWI', 'Fruta de piel café y peluda y pulpa verde', '🥝'],
            ['AGUACATE', 'Fruto con el que se prepara el guacamole', '🥑'],
            ['TOMATE', 'Fruto rojo esencial en la salsa', '🍅'],
            ['ZANAHORIA', 'Raíz naranja que, dicen, es buena para la vista', '🥕'],
            ['BROCOLI', 'Verdura que parece un arbolito', '🥦'],
            ['MAIZ', 'Grano con el que se hacen las tortillas', '🌽'],
            ['PEPINO', 'Hortaliza verde y fresca para ensaladas', '🥒'],
            ['CEBOLLA', 'Hortaliza que hace llorar al cortarla', '🧅'],
            ['CHILE', 'Le da el toque picante a la comida', '🌶️'],
            ['PAPA', 'Tubérculo con el que se hacen papas fritas', '🥔'],
            ['BERENJENA', 'Hortaliza de piel morada y brillante', '🍆'],
            ['AJO', 'Bulbo de olor fuerte que, dicen, ahuyenta vampiros', '🧄'],
            ['MELON', 'Fruta redonda de pulpa dulce y anaranjada', '🍈'],
        ],
    },
    cuerpo: {
        nombre: 'Cuerpo humano',
        icono: 'mdi-human',
        entradas: [
            ['CORAZON', 'Órgano que bombea la sangre', '🫀'],
            ['CEREBRO', 'Órgano que controla el pensamiento', '🧠'],
            ['PULMON', 'Órgano con el que respiramos', '🫁'],
            ['OJO', 'Órgano de la vista', '👁️'],
            ['OREJA', 'Parte externa del oído', '👂'],
            ['NARIZ', 'Órgano del olfato', '👃'],
            ['BOCA', 'Por ella entra el alimento', '👄'],
            ['DIENTE', 'Pieza dura que sirve para masticar', '🦷'],
            ['LENGUA', 'Órgano del gusto', '👅'],
            ['MANO', 'Extremo del brazo con cinco dedos', '✋'],
            ['PIE', 'Parte del cuerpo sobre la que nos apoyamos', '🦶'],
            ['HUESO', 'Pieza dura del esqueleto', '🦴'],
            ['MUSCULO', 'Tejido que nos permite movernos', '💪'],
            ['PIERNA', 'Extremidad inferior', '🦵'],
            ['SANGRE', 'Líquido rojo que recorre las venas', '🩸'],
            ['CRANEO', 'Hueso que protege el cerebro', '💀'],
            ['UÑA', 'Capa dura en la punta de los dedos', '💅'],
            ['CABELLO', 'Pelo de la cabeza', '💇'],
            ['DEDO', 'Hay cinco en cada mano', '👆'],
            ['PULGAR', 'El dedo más gordo de la mano', '👍'],
            ['BARBA', 'Pelo que crece en la cara', '🧔'],
            ['CARA', 'Parte delantera de la cabeza', '🙂'],
            ['LABIOS', 'Bordes rojizos de la boca', '💋'],
            ['HUELLA', 'Marca que deja el pie al pisar', '👣'],
        ],
    },
    naturaleza: {
        nombre: 'Naturaleza',
        icono: 'mdi-leaf',
        entradas: [
            ['VOLCAN', 'Montaña que puede expulsar lava', '🌋'],
            ['MONTAÑA', 'Gran elevación del terreno', '🏔️'],
            ['OCEANO', 'Gran masa de agua salada', '🌊'],
            ['ISLA', 'Tierra rodeada de agua', '🏝️'],
            ['DESIERTO', 'Región muy seca donde casi no llueve', '🏜️'],
            ['BOSQUE', 'Terreno poblado de árboles', '🌲'],
            ['ARCOIRIS', 'Arco de colores que aparece tras la lluvia', '🌈'],
            ['NIEVE', 'Agua helada que cae en copos', '❄️'],
            ['LLUVIA', 'Agua que cae de las nubes', '🌧️'],
            ['TORMENTA', 'Lluvia fuerte con rayos y truenos', '⛈️'],
            ['RAYO', 'Descarga eléctrica entre las nubes', '⚡'],
            ['NUBE', 'Masa de vapor de agua en el cielo', '☁️'],
            ['SOL', 'Estrella que nos da luz y calor', '☀️'],
            ['LUNA', 'Satélite natural de la Tierra', '🌙'],
            ['FLOR', 'Parte colorida y perfumada de muchas plantas', '🌸'],
            ['HOJA', 'Parte verde de la planta que hace la fotosíntesis', '🍃'],
            ['CACTUS', 'Planta del desierto llena de espinas', '🌵'],
            ['TORNADO', 'Remolino de viento muy violento', '🌪️'],
            ['RIO', 'Corriente de agua que desemboca en el mar', '🏞️'],
            ['ARBOL', 'Planta de tronco leñoso', '🌳'],
            ['VIENTO', 'Aire en movimiento', '🌬️'],
            ['PLAYA', 'Orilla arenosa del mar', '🏖️'],
            ['ROCA', 'Piedra grande y dura', '🪨'],
            ['HONGO', 'Ser vivo que crece en lugares húmedos y sombríos', '🍄'],
        ],
    },
    deportes: {
        nombre: 'Deportes',
        icono: 'mdi-soccer',
        entradas: [
            ['FUTBOL', 'Deporte en el que se juega con los pies', '⚽'],
            ['BEISBOL', 'Deporte de bate, guante y diamante', '⚾'],
            ['BALONCESTO', 'Deporte en el que se encesta en una canasta', '🏀'],
            ['TENIS', 'Deporte de raqueta y pelota amarilla', '🎾'],
            ['VOLEIBOL', 'Se pasa el balón con las manos sobre una red alta', '🏐'],
            ['NATACION', 'Deporte que se practica en una alberca', '🏊'],
            ['CICLISMO', 'Deporte sobre una bicicleta', '🚴'],
            ['BOXEO', 'Deporte de combate con guantes', '🥊'],
            ['GOLF', 'Deporte de palos, hoyos y bandera', '⛳'],
            ['AJEDREZ', 'Juego de tablero considerado deporte mental', '♟️'],
            ['ESQUI', 'Deslizarse por la nieve con tablas en los pies', '⛷️'],
            ['SURF', 'Deslizarse sobre las olas con una tabla', '🏄'],
            ['KARATE', 'Arte marcial japonés', '🥋'],
            ['ATLETISMO', 'Deporte de carreras, saltos y lanzamientos', '🏃'],
            ['GIMNASIA', 'Deporte de equilibrio, saltos y piruetas', '🤸'],
            ['PATINAJE', 'Deslizarse sobre hielo con cuchillas', '⛸️'],
            ['ESGRIMA', 'Combate deportivo con espadas', '🤺'],
            ['REMO', 'Deporte de impulsar una barca', '🚣'],
            ['BOLICHE', 'Juego de derribar pinos con una bola', '🎳'],
            ['TROFEO', 'Copa que recibe el ganador', '🏆'],
            ['MEDALLA', 'Premio que se cuelga al cuello', '🥇'],
            ['RUGBY', 'Deporte con balón ovalado', '🏉'],
            ['HOCKEY', 'Deporte con bastón y disco sobre hielo', '🏒'],
            ['BADMINTON', 'Deporte de raqueta con un volante de plumas', '🏸'],
            ['PINGPONG', 'Tenis que se juega sobre una mesa', '🏓'],
        ],
    },
    musica: {
        nombre: 'Música',
        icono: 'mdi-music',
        entradas: [
            ['GUITARRA', 'Instrumento de seis cuerdas', '🎸'],
            ['PIANO', 'Instrumento de teclas blancas y negras', '🎹'],
            ['TAMBOR', 'Instrumento de percusión que se toca con baquetas', '🥁'],
            ['VIOLIN', 'Instrumento de cuerda que se toca con arco', '🎻'],
            ['TROMPETA', 'Instrumento de metal infaltable en el mariachi', '🎺'],
            ['SAXOFON', 'Instrumento de viento muy usado en el jazz', '🎷'],
            ['BANJO', 'Instrumento de cuerda con caja redonda, típico del country', '🪕'],
            ['ACORDEON', 'Instrumento de fuelle de la música norteña', '🪗'],
            ['MICROFONO', 'Aparato que amplifica la voz', '🎤'],
            ['AUDIFONOS', 'Sirven para escuchar música sin molestar a nadie', '🎧'],
            ['CANCION', 'Composición musical con letra', '🎵'],
            ['MELODIA', 'Sucesión de sonidos agradable al oído', '🎶'],
            ['PARTITURA', 'Papel donde se escribe la música', '🎼'],
            ['RADIO', 'Aparato para escuchar emisoras', '📻'],
            ['CAMPANA', 'Instrumento de metal que suena al golpearlo', '🔔'],
            ['DISCO', 'Soporte redondo donde se graba la música', '💿'],
            ['BAILE', 'Mover el cuerpo al ritmo de la música', '💃'],
            ['CONCIERTO', 'Presentación de música en vivo', '🎟️'],
            ['ALTAVOZ', 'Aparato que hace sonar fuerte la música', '🔊'],
            ['CANTANTE', 'Persona que canta', '🧑‍🎤'],
            ['CASETE', 'Cinta antigua donde se grababa música', '📼'],
            ['BATUTA', 'Varita con la que se dirige una orquesta', '🪄'],
            ['ROCK', 'Género musical de guitarras eléctricas', '🤘'],
            ['PALMAS', 'Se tocan para llevar el ritmo o para aplaudir', '👏'],
        ],
    },
    espacio: {
        nombre: 'Espacio y ciencia',
        icono: 'mdi-rocket-launch',
        entradas: [
            ['PLANETA', 'Cuerpo celeste que gira alrededor de una estrella', '🪐'],
            ['COHETE', 'Vehículo que viaja al espacio', '🚀'],
            ['ASTRONAUTA', 'Persona que viaja al espacio', '🧑‍🚀'],
            ['ESTRELLA', 'Astro con luz propia', '⭐'],
            ['COMETA', 'Astro con una cola brillante', '☄️'],
            ['TELESCOPIO', 'Instrumento para observar astros lejanos', '🔭'],
            ['SATELITE', 'Objeto que orbita alrededor de un planeta', '🛰️'],
            ['TIERRA', 'El planeta donde vivimos', '🌍'],
            ['ECLIPSE', 'Cuando un astro oculta a otro', '🌑'],
            ['GALAXIA', 'Enorme conjunto de estrellas, como la Vía Láctea', '🌌'],
            ['MICROSCOPIO', 'Instrumento para ver lo muy pequeño', '🔬'],
            ['IMAN', 'Objeto que atrae el hierro', '🧲'],
            ['ATOMO', 'Partícula que forma toda la materia', '⚛️'],
            ['ADN', 'Molécula que guarda la información genética', '🧬'],
            ['PROBETA', 'Tubo de vidrio del laboratorio', '🧪'],
            ['OVNI', 'Objeto volador no identificado', '🛸'],
            ['ALIENIGENA', 'Ser de otro planeta', '👽'],
            ['CIENTIFICO', 'Persona que investiga y experimenta', '🧑‍🔬'],
            ['ROBOT', 'Máquina programable que realiza tareas', '🤖'],
            ['SOL', 'Estrella en el centro de nuestro sistema', '🌞'],
            ['LUNA', 'Satélite natural de la Tierra', '🌕'],
            ['METEORITO', 'Roca del espacio que cae a la Tierra', '🌠'],
            ['LUPA', 'Lente que agranda lo pequeño', '🔍'],
            ['BATERIA', 'Guarda energía eléctrica', '🔋'],
            ['FOCO', 'Lámpara eléctrica que perfeccionó Edison', '💡'],
        ],
    },
    oficios: {
        nombre: 'Oficios',
        icono: 'mdi-briefcase-outline',
        entradas: [
            ['MEDICO', 'Cura a los enfermos', '🧑‍⚕️'],
            ['BOMBERO', 'Apaga incendios', '🧑‍🚒'],
            ['POLICIA', 'Cuida el orden y la seguridad', '👮'],
            ['COCINERO', 'Prepara la comida en un restaurante', '🧑‍🍳'],
            ['MAESTRO', 'Enseña en la escuela', '🧑‍🏫'],
            ['PINTOR', 'Pinta cuadros o paredes', '🧑‍🎨'],
            ['PILOTO', 'Conduce aviones', '🧑‍✈️'],
            ['CARTERO', 'Reparte las cartas', '📬'],
            ['CAMPESINO', 'Trabaja la tierra', '🧑‍🌾'],
            ['MECANICO', 'Repara coches', '🧑‍🔧'],
            ['CARPINTERO', 'Trabaja la madera', '🪚'],
            ['DENTISTA', 'Cuida los dientes', '🦷'],
            ['JUEZ', 'Dicta sentencias en un tribunal', '🧑‍⚖️'],
            ['FOTOGRAFO', 'Captura imágenes con su cámara', '📷'],
            ['PANADERO', 'Hornea el pan de cada día', '🥖'],
            ['SASTRE', 'Confecciona ropa a la medida', '✂️'],
            ['ARQUITECTO', 'Diseña edificios', '📐'],
            ['ENFERMERA', 'Cuida a los pacientes y pone inyecciones', '💉'],
            ['VETERINARIO', 'Cura a los animales', '🐶'],
            ['ESCRITOR', 'Escribe libros', '✍️'],
            ['PELUQUERO', 'Corta el cabello', '💈'],
            ['PROGRAMADOR', 'Escribe código para computadoras', '💻'],
            ['PESCADOR', 'Vive de lo que saca del mar o del río', '🎣'],
            ['BUZO', 'Trabaja bajo el agua', '🤿'],
        ],
    },
    transporte: {
        nombre: 'Transporte',
        icono: 'mdi-car-side',
        entradas: [
            ['AVION', 'Vehículo con alas que vuela', '✈️'],
            ['BARCO', 'Vehículo que navega por el mar', '🚢'],
            ['TREN', 'Vehículo que circula sobre rieles', '🚆'],
            ['AUTOBUS', 'Vehículo de transporte público con muchos asientos', '🚌'],
            ['BICICLETA', 'Vehículo de dos ruedas y pedales', '🚲'],
            ['HELICOPTERO', 'Aeronave con hélices en el techo', '🚁'],
            ['MOTOCICLETA', 'Vehículo de dos ruedas con motor', '🏍️'],
            ['TAXI', 'Auto que te lleva a cambio de una tarifa', '🚕'],
            ['CAMION', 'Vehículo grande para transportar mercancías', '🚚'],
            ['METRO', 'Tren que circula bajo tierra en la ciudad', '🚇'],
            ['AMBULANCIA', 'Vehículo que lleva enfermos al hospital', '🚑'],
            ['PATINETA', 'Tabla con cuatro ruedas', '🛹'],
            ['VELERO', 'Barco que se mueve con el viento', '⛵'],
            ['TRACTOR', 'Vehículo para trabajar el campo', '🚜'],
            ['CANOA', 'Embarcación estrecha que se mueve con remos', '🛶'],
            ['TRANVIA', 'Tren urbano que circula por las calles', '🚋'],
            ['PARACAIDAS', 'Sirve para bajar despacio desde un avión', '🪂'],
            ['SEMAFORO', 'Luces que ordenan el tráfico', '🚦'],
            ['GASOLINA', 'Combustible de muchos coches', '⛽'],
            ['GLOBO', 'Aeronave que flota con aire caliente', '🎈'],
            ['AUTOMOVIL', 'Vehículo de cuatro ruedas para pocas personas', '🚗'],
            ['PATINES', 'Calzado con ruedas', '🛼'],
            ['TELEFERICO', 'Cabina que viaja colgada de un cable', '🚡'],
            ['CARRETERA', 'Camino ancho para vehículos', '🛣️'],
        ],
    },
};

/** Tema literario original (sin emojis: en el memorama usa los libros del catálogo) */
export const TEMA_LITERATURA = {
    nombre: 'Literatura',
    icono: 'mdi-book-open-variant',
    entradas: PALABRAS,
};

/** Niveles comunes a los tres juegos (cada juego añade sus propios parámetros) */
export const NIVELES_BASE = {
    facil: { nombre: 'Fácil', icono: 'mdi-signal-cellular-1' },
    medio: { nombre: 'Medio', icono: 'mdi-signal-cellular-2' },
    dificil: { nombre: 'Difícil', icono: 'mdi-signal-cellular-3' },
    profesional: { nombre: 'Profesional', icono: 'mdi-medal-outline' },
    genio: { nombre: 'Genio', icono: 'mdi-brain' },
};

/** Temas válidos para crucigrama (literatura + generales) */
export const TEMAS = { literatura: TEMA_LITERATURA, ...TEMAS_GENERALES };

// ---------- Combinación de temas ----------

/**
 * Une varias listas tomando un elemento de cada una por turnos, para que la mezcla
 * quede equilibrada aunque un tema tenga muchas más palabras que otro. Sin repetidos.
 */
export function intercalar(listas, clave = (x) => x) {
    const vistos = new Set();
    const r = [];
    const largo = Math.max(0, ...listas.map((l) => l.length));
    for (let i = 0; i < largo; i++) {
        for (const lista of listas) {
            const x = lista[i];
            if (x === undefined || vistos.has(clave(x))) continue;
            vistos.add(clave(x));
            r.push(x);
        }
    }
    return r;
}

/** Temas pedidos en la URL (?tema=animales,musica), solo los válidos; si no hay ninguno, el de por defecto */
export function temasDeUrl(valor, validos, porDefecto) {
    const lista = String(valor ?? '').split(',').filter((t) => validos[t]);
    return lista.length ? [...new Set(lista)] : [porDefecto];
}

/** ['animales', 'musica'] → «Animales + Música» */
export function nombreTemas(claves, temas) {
    return claves.map((k) => temas[k].nombre).join(' + ');
}

/** Clave estable de una combinación (no depende del orden en que se eligieron) */
export function claveTemas(claves) {
    return [...claves].sort().join('+');
}
