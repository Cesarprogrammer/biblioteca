const ICONOS = {
    novela: 'mdi-book-open-variant',
    'ciencia ficción': 'mdi-rocket-launch-outline',
    historia: 'mdi-pillar',
    poesía: 'mdi-feather',
    infantil: 'mdi-teddy-bear',
    tecnología: 'mdi-code-braces',
    clásicos: 'mdi-bank-outline',
};

export function iconoCategoria(nombre) {
    return ICONOS[(nombre || '').toLowerCase()] ?? 'mdi-bookmark-outline';
}
