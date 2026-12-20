import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

/**
 * Buscador global del navbar (puerto adaptado de NavbarSearch de Chisperío): un ícono que
 * despliega una barra de búsqueda debajo del header, en mobile y en desktop. Al enviar,
 * navega al catálogo con ?search=…, que resuelve BusquedaNormalizada en el backend
 * (tolerante a tildes, plurales y orden de palabras).
 *
 * `currentUrl`: URL actual de Inertia; al cambiar, la barra se cierra y se resincroniza.
 * `initialQuery`: término activo (el ?search= de la URL) para precargar el input.
 */
function SearchIcon({ className }) {
    return (
        <svg className={className} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
        </svg>
    );
}

function CloseIcon({ className }) {
    return (
        <svg className={className} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
            <path d="M18 6 6 18" />
            <path d="M6 6l12 12" />
        </svg>
    );
}

export default function NavbarSearch({ currentUrl, initialQuery = '' }) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState(initialQuery);
    const inputRef = useRef(null);

    useEffect(() => {
        setOpen(false);
        setQuery(initialQuery);
    }, [currentUrl, initialQuery]);

    useEffect(() => {
        if (open) inputRef.current?.focus();
    }, [open]);

    const handleSubmit = (event) => {
        event.preventDefault();
        const term = query.trim();
        if (!term) {
            inputRef.current?.focus();
            return;
        }
        inputRef.current?.blur();
        setOpen(false);
        router.get(route('products.index', { search: term }));
    };

    return (
        <div className="flex items-center">
            <button
                type="button"
                onClick={() => setOpen((previous) => !previous)}
                aria-label="Buscar en el catálogo"
                aria-expanded={open}
                aria-controls="navbar-search-form"
                className="flex h-11 w-11 items-center justify-center rounded-full text-navy-900 transition hover:bg-ice-50 hover:text-navy-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ice-500"
            >
                <SearchIcon className="h-6 w-6" />
            </button>

            <form
                id="navbar-search-form"
                role="search"
                aria-label="Buscar productos en el catálogo"
                action={route('products.index')}
                method="get"
                onSubmit={handleSubmit}
                onKeyDown={(event) => {
                    if (event.key === 'Escape') setOpen(false);
                }}
                className={`${open ? 'flex' : 'hidden'} absolute inset-x-0 top-full items-center gap-2 border-b border-gray-200 bg-surface px-4 py-3 shadow-md`}
            >
                <label htmlFor="navbar-search-input" className="sr-only">Buscar productos</label>
                <div className="relative min-w-0 flex-1">
                    <input
                        ref={inputRef}
                        id="navbar-search-input"
                        name="search"
                        type="search"
                        inputMode="search"
                        enterKeyHint="search"
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                        placeholder="Buscar productos..."
                        className="h-11 w-full rounded-full border border-gray-200 bg-background pl-4 pr-12 text-base text-graphite placeholder:text-gray-500 focus:border-ice-500 focus:outline-none focus:ring-2 focus:ring-ice-100 md:text-sm [&::-webkit-search-cancel-button]:appearance-none"
                    />
                    <button
                        type="submit"
                        aria-label="Buscar"
                        className="absolute right-1 top-1 flex h-9 w-9 items-center justify-center rounded-full bg-storefront text-white transition hover:brightness-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-storefront focus-visible:ring-offset-2"
                    >
                        <SearchIcon className="h-4 w-4" />
                    </button>
                </div>
                <button
                    type="button"
                    onClick={() => setOpen(false)}
                    aria-label="Cerrar buscador"
                    className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-navy-900 transition hover:bg-ice-50"
                >
                    <CloseIcon className="h-5 w-5" />
                </button>
            </form>
        </div>
    );
}
