import sitio from '@/config/sitio';

const opciones = { style: 'currency', currency: sitio.moneda };
const enteros = new Intl.NumberFormat(sitio.locale, { ...opciones, minimumFractionDigits: 0, maximumFractionDigits: 0 });
const decimales = new Intl.NumberFormat(sitio.locale, { ...opciones, minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** 349 → "$349" · 389.1 → "$389.10" (nunca "$389.1") */
export function dinero(valor) {
    const n = Math.round((Number(valor) || 0) * 100) / 100;
    return (Number.isInteger(n) ? enteros : decimales).format(n);
}

/** Porcentaje de descuento entre precio original y final */
export function porcentaje(original, final) {
    if (!original || final >= original) return 0;
    return Math.round((1 - final / original) * 100);
}
