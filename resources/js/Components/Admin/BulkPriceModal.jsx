import { useEffect, useMemo, useState } from 'react';
import { router } from '@inertiajs/react';
import axios from 'axios';
import toast from 'react-hot-toast';
import { IconX, IconSearch, IconCheck } from '@/Components/Admin/Icons';
import InputPesos from '@/Components/InputPesos';
import { precioConAumento } from '@/utils/aumentoPrecios';

const inputClasses =
    'block w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-graphite placeholder:text-gray-500 transition focus:border-ice-500 focus:outline-none focus:ring-2 focus:ring-ice-100';

const formatPrice = (price) => `$ ${Number(price).toLocaleString('es-AR', { maximumFractionDigits: 2 })}`;

const FILTROS_VACIOS = { busqueda: '', categoria: '' };

/**
 * Aumento/baja de precios masivo sobre el catálogo (precio base + escalas de precio).
 * Puerto adaptado del AumentoPreciosModal de Chisperío: acá el listado principal de
 * productos pagina (ver Admin/Products/Index.jsx), así que este modal trae su propia
 * lista completa (sin paginar) vía admin.products.bulk-price-data al abrirse, en vez de
 * recibir los productos como prop de la página.
 *
 * `modo`: 'aumentar' | 'bajar'.
 */
export default function BulkPriceModal({ show, onClose, modo = 'aumentar' }) {
    const bajar = modo === 'bajar';

    const [cargando, setCargando] = useState(false);
    const [productos, setProductos] = useState([]);
    const [categorias, setCategorias] = useState([]);
    const [filtros, setFiltros] = useState(FILTROS_VACIOS);
    const [seleccionados, setSeleccionados] = useState(() => new Set());
    const [tipoAumento, setTipoAumento] = useState('porcentaje');
    const [valor, setValor] = useState('');
    const [confirmando, setConfirmando] = useState(false);
    const [procesando, setProcesando] = useState(false);
    const [error, setError] = useState('');

    // Cada apertura arranca de cero: sin filtros ni selección previa, y con los
    // datos recién traídos (los precios pueden haber cambiado desde la última vez).
    useEffect(() => {
        if (!show) return;

        setFiltros(FILTROS_VACIOS);
        setSeleccionados(new Set());
        setTipoAumento('porcentaje');
        setValor('');
        setConfirmando(false);
        setError('');
        setCargando(true);

        axios
            .get(route('admin.products.bulk-price-data'))
            .then(({ data }) => {
                setProductos(data.products || []);
                setCategorias(data.categories || []);
            })
            .catch(() => {
                toast.error('No pudimos cargar los productos.');
                onClose();
            })
            .finally(() => setCargando(false));
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [show]);

    const categoriasDisponibles = useMemo(
        () => categorias.filter((c) => !c.parent_id),
        [categorias]
    );

    const coincideConFiltros = (producto) => {
        if (filtros.categoria && String(producto.category_id) !== String(filtros.categoria)) {
            return false;
        }
        if (filtros.busqueda) {
            const termino = filtros.busqueda.trim().toLowerCase();
            const texto = `${producto.title} ${producto.description || ''}`
                .replace(/<[^>]*>/g, ' ')
                .toLowerCase();
            if (!texto.includes(termino)) return false;
        }
        return true;
    };

    const productosFiltrados = useMemo(
        () => productos.filter(coincideConFiltros),
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [productos, filtros]
    );

    const idsFiltrados = useMemo(() => productosFiltrados.map((p) => p.id), [productosFiltrados]);
    const todosFiltradosSeleccionados =
        idsFiltrados.length > 0 && idsFiltrados.every((id) => seleccionados.has(id));

    const alternarTodos = () => {
        setSeleccionados((prev) => {
            const next = new Set(prev);
            if (todosFiltradosSeleccionados) {
                idsFiltrados.forEach((id) => next.delete(id));
            } else {
                idsFiltrados.forEach((id) => next.add(id));
            }
            return next;
        });
    };

    const alternarUno = (id) => {
        setSeleccionados((prev) => {
            const next = new Set(prev);
            next.has(id) ? next.delete(id) : next.add(id);
            return next;
        });
    };

    const seleccionadosFueraDeLista = useMemo(
        () => [...seleccionados].filter((id) => !idsFiltrados.includes(id)).length,
        [seleccionados, idsFiltrados]
    );

    const valorNumero = Number(valor);
    const valorValido = valor !== '' && Number.isFinite(valorNumero) && valorNumero > 0;

    const handleClose = () => {
        if (procesando) return;
        onClose();
    };

    const irAConfirmar = () => {
        setError('');
        if (seleccionados.size === 0) {
            setError('Elegí al menos un producto.');
            return;
        }
        if (!valorValido) {
            setError('Ingresá un valor mayor a 0.');
            return;
        }
        if (tipoAumento === 'porcentaje' && bajar && valorNumero >= 100) {
            setError('Una baja del 100% o más dejaría precios en $0. Usá un porcentaje menor.');
            return;
        }
        setConfirmando(true);
    };

    const aplicar = () => {
        setProcesando(true);
        setError('');

        router.post(
            route(bajar ? 'admin.products.bulk-price-decrease' : 'admin.products.bulk-price-increase'),
            { product_ids: [...seleccionados], tipo: tipoAumento, valor: valorNumero },
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success(bajar ? 'Precios bajados correctamente.' : 'Precios aumentados correctamente.');
                    setProcesando(false);
                    onClose();
                },
                onError: (errors) => {
                    setError(errors?.valor || errors?.product_ids || 'No pudimos aplicar el cambio.');
                    setConfirmando(false);
                    setProcesando(false);
                },
            }
        );
    };

    if (!show) return null;

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-navy-900/40 p-4" onClick={handleClose}>
            <div
                className="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl bg-surface shadow-xl"
                onClick={(e) => e.stopPropagation()}
            >
                <div className="flex items-center justify-between border-b border-gray-200 p-5 sm:p-6">
                    <h3 className="text-base font-semibold text-graphite">
                        {bajar ? 'Bajar precios masivamente' : 'Aumentar precios masivamente'}
                    </h3>
                    <button onClick={handleClose} disabled={procesando} className="text-gray-500 hover:text-graphite">
                        <IconX className="h-5 w-5" />
                    </button>
                </div>

                {cargando ? (
                    <div className="p-10 text-center text-sm text-gray-500">Cargando productos…</div>
                ) : confirmando ? (
                    <div className="flex-1 overflow-y-auto p-5 sm:p-6">
                        <div className="mb-4 flex items-start gap-3 rounded-xl border border-promo/40 bg-promo/10 p-4">
                            <IconCheck className="mt-0.5 h-5 w-5 flex-shrink-0 text-navy-900" />
                            <p className="text-sm text-graphite">
                                Vas a {bajar ? 'bajar' : 'aumentar'} el precio de{' '}
                                <strong>{seleccionados.size}</strong> {seleccionados.size === 1 ? 'producto' : 'productos'} en{' '}
                                <strong>
                                    {tipoAumento === 'porcentaje' ? `${valorNumero}%` : formatPrice(valorNumero)}
                                </strong>
                                . Esta acción no se puede deshacer.
                            </p>
                        </div>

                        <div className="max-h-[40vh] space-y-1 overflow-y-auto rounded-lg border border-gray-200">
                            {productos
                                .filter((p) => seleccionados.has(p.id))
                                .map((p) => {
                                    const nuevo = precioConAumento(p.price, tipoAumento, valor, bajar);
                                    return (
                                        <div key={p.id} className="flex items-center justify-between gap-3 border-b border-gray-200 px-3 py-2 text-sm last:border-0">
                                            <span className="truncate text-graphite">{p.title}</span>
                                            <span className="flex-shrink-0 whitespace-nowrap">
                                                <span className="text-gray-500 line-through">{formatPrice(p.price)}</span>{' '}
                                                <span className={`font-semibold ${bajar ? 'text-navy-700' : 'text-storefront'}`}>
                                                    {nuevo === null ? '—' : formatPrice(nuevo)}
                                                </span>
                                            </span>
                                        </div>
                                    );
                                })}
                        </div>

                        {error && <p className="mt-3 text-sm text-navy-700">{error}</p>}

                        <div className="mt-5 flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setConfirmando(false)}
                                disabled={procesando}
                                className="rounded-lg border border-gray-200 px-3.5 py-2 text-sm font-medium text-graphite/85 transition hover:bg-background"
                            >
                                Volver
                            </button>
                            <button
                                type="button"
                                onClick={aplicar}
                                disabled={procesando}
                                className="rounded-lg bg-storefront px-3.5 py-2 text-sm font-semibold text-white transition hover:brightness-90 disabled:opacity-60"
                            >
                                {procesando ? 'Aplicando…' : 'Confirmar'}
                            </button>
                        </div>
                    </div>
                ) : (
                    <>
                        <div className="space-y-3 border-b border-gray-200 p-5 sm:p-6">
                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div className="relative">
                                    <IconSearch className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500" />
                                    <input
                                        type="text"
                                        placeholder="Buscar producto..."
                                        value={filtros.busqueda}
                                        onChange={(e) => setFiltros((f) => ({ ...f, busqueda: e.target.value }))}
                                        className={`${inputClasses} pl-9`}
                                    />
                                </div>
                                <select
                                    value={filtros.categoria}
                                    onChange={(e) => setFiltros((f) => ({ ...f, categoria: e.target.value }))}
                                    className={inputClasses}
                                >
                                    <option value="">Todas las categorías</option>
                                    {categoriasDisponibles.map((c) => (
                                        <option key={c.id} value={c.id}>{c.name}</option>
                                    ))}
                                </select>
                            </div>

                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-[auto_1fr]">
                                <div className="flex rounded-lg border border-gray-200 p-1">
                                    <button
                                        type="button"
                                        onClick={() => setTipoAumento('porcentaje')}
                                        className={`rounded-md px-3 py-1.5 text-sm font-medium transition ${
                                            tipoAumento === 'porcentaje' ? 'bg-storefront text-white' : 'text-graphite/75'
                                        }`}
                                    >
                                        Porcentaje
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setTipoAumento('fijo')}
                                        className={`rounded-md px-3 py-1.5 text-sm font-medium transition ${
                                            tipoAumento === 'fijo' ? 'bg-storefront text-white' : 'text-graphite/75'
                                        }`}
                                    >
                                        Monto fijo
                                    </button>
                                </div>
                                {tipoAumento === 'porcentaje' ? (
                                    <input
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        placeholder="Ej: 10 (%)"
                                        value={valor}
                                        onChange={(e) => setValor(e.target.value)}
                                        className={inputClasses}
                                    />
                                ) : (
                                    <InputPesos
                                        placeholder="Ej: 5.000 ($)"
                                        value={valor}
                                        onChange={(v) => setValor(v)}
                                        className={inputClasses}
                                    />
                                )}
                            </div>
                        </div>

                        <div className="flex items-center justify-between border-b border-gray-200 px-5 py-2.5 text-sm sm:px-6">
                            <label className="flex items-center gap-2 font-medium text-graphite/85">
                                <input type="checkbox" checked={todosFiltradosSeleccionados} onChange={alternarTodos} />
                                Seleccionar todos ({productosFiltrados.length})
                            </label>
                            <span className="text-gray-500">
                                {seleccionados.size} seleccionado{seleccionados.size === 1 ? '' : 's'}
                                {seleccionadosFueraDeLista > 0 && ` (${seleccionadosFueraDeLista} fuera del filtro actual)`}
                            </span>
                        </div>

                        <div className="flex-1 overflow-y-auto">
                            {productosFiltrados.length === 0 ? (
                                <p className="p-6 text-center text-sm text-gray-500">No hay productos con esos filtros.</p>
                            ) : (
                                productosFiltrados.map((p) => {
                                    const marcado = seleccionados.has(p.id);
                                    const nuevo = precioConAumento(p.price, tipoAumento, valor, bajar);
                                    return (
                                        <label
                                            key={p.id}
                                            className="flex cursor-pointer items-center justify-between gap-3 border-b border-gray-200 px-5 py-2.5 text-sm transition hover:bg-background sm:px-6"
                                        >
                                            <span className="flex min-w-0 items-center gap-3">
                                                <input type="checkbox" checked={marcado} onChange={() => alternarUno(p.id)} />
                                                <span className="truncate text-graphite">{p.title}</span>
                                                {!p.is_active && <span className="flex-shrink-0 text-xs text-gray-500">(inactivo)</span>}
                                            </span>
                                            <span className="flex-shrink-0 whitespace-nowrap">
                                                <span className={nuevo !== null && marcado ? 'text-gray-500 line-through' : 'text-graphite'}>
                                                    {formatPrice(p.price)}
                                                </span>
                                                {nuevo !== null && marcado && (
                                                    <>
                                                        {' '}
                                                        <span className={`font-semibold ${bajar ? 'text-navy-700' : 'text-storefront'}`}>
                                                            {formatPrice(nuevo)}
                                                        </span>
                                                    </>
                                                )}
                                            </span>
                                        </label>
                                    );
                                })
                            )}
                        </div>

                        {error && <p className="px-5 pt-3 text-sm text-navy-700 sm:px-6">{error}</p>}

                        <div className="flex justify-end gap-2 border-t border-gray-200 p-5 sm:p-6">
                            <button
                                type="button"
                                onClick={handleClose}
                                className="rounded-lg border border-gray-200 px-3.5 py-2 text-sm font-medium text-graphite/85 transition hover:bg-background"
                            >
                                Cancelar
                            </button>
                            <button
                                type="button"
                                onClick={irAConfirmar}
                                className="rounded-lg bg-storefront px-3.5 py-2 text-sm font-semibold text-white transition hover:brightness-90"
                            >
                                Continuar
                            </button>
                        </div>
                    </>
                )}
            </div>
        </div>
    );
}
