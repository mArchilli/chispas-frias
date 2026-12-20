/**
 * Precio resultante de un aumento/baja masivo. Espeja AumentoPreciosService::nuevoPrecio
 * (PHP), que es el que manda al guardar: esto solo alimenta la vista previa del modal.
 *
 * tipo: 'porcentaje' | 'fijo'. `valor` en el formato de un input numérico ("1250.5").
 * Devuelve null si el valor todavía no es válido (vacío o <= 0).
 */
export function precioConAumento(precio, tipo, valor, bajar = false) {
    const numero = Number(valor);
    if (!valor || !Number.isFinite(numero) || numero <= 0) return null;

    const base = Number(precio);
    const signo = bajar ? -1 : 1;
    const nuevo = tipo === 'porcentaje' ? base * (1 + (signo * numero) / 100) : base + signo * numero;

    return Math.round((nuevo + Number.EPSILON) * 100) / 100;
}
