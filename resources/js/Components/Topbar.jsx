import { useEffect, useRef, useState } from 'react';
import { usePage } from '@inertiajs/react';

const MENSAJES_FIJOS = [
    'TODOS LOS MÉTODOS DE PAGO',
    'TRABAJAMOS CON TODAS LAS MARCAS',
    'DISTRIBUIDORES OFICIALES',
];

/**
 * Arma los mensajes de la barra. El monto del envío gratis sale de la configuración
 * (Admin > Configuración): si no hay monto o es 0, el mensaje directamente no se muestra.
 */
function armarMensajes(umbral) {
    const monto = Number(umbral);

    if (!Number.isFinite(monto) || monto <= 0) {
        return MENSAJES_FIJOS;
    }

    return [`ENVÍOS GRATIS A PARTIR DE $${Math.round(monto).toLocaleString('es-AR')}`, ...MENSAJES_FIJOS];
}

function MessageSequence({ messages, measureRef }) {
    return (
        <div ref={measureRef} className="topbar-marquee-sequence">
            {messages.map((message) => (
                <div key={message} className="flex shrink-0 items-center">
                    <span className="whitespace-nowrap text-[10px] font-bold tracking-[0.16em] text-white sm:text-xs">
                        {message}
                    </span>
                    <span className="mx-3 text-lg leading-none text-white" aria-hidden="true">
                        &bull;
                    </span>
                </div>
            ))}
        </div>
    );
}

function MessageGroup({ messages, sequenceCopies, sequenceRef }) {
    return (
        <div className="topbar-marquee-group">
            {Array.from({ length: sequenceCopies }, (_, index) => (
                <MessageSequence
                    key={index}
                    messages={messages}
                    measureRef={index === 0 ? sequenceRef : null}
                />
            ))}
        </div>
    );
}

export default function Topbar() {
    const { tienda } = usePage().props;
    const messages = armarMensajes(tienda?.freeShippingThreshold);
    const viewportRef = useRef(null);
    const sequenceRef = useRef(null);
    const [sequenceCopies, setSequenceCopies] = useState(4);

    useEffect(() => {
        const viewport = viewportRef.current;
        const sequence = sequenceRef.current;

        if (!viewport || !sequence) {
            return undefined;
        }

        const updateSequenceCopies = () => {
            const viewportWidth = viewport.getBoundingClientRect().width;
            const sequenceWidth = sequence.getBoundingClientRect().width;

            if (sequenceWidth === 0) {
                return;
            }

            const requiredCopies = Math.max(
                2,
                Math.ceil(viewportWidth / sequenceWidth) + 1,
            );

            setSequenceCopies((currentCopies) =>
                currentCopies === requiredCopies ? currentCopies : requiredCopies,
            );
        };

        updateSequenceCopies();

        const resizeObserver = new ResizeObserver(updateSequenceCopies);
        resizeObserver.observe(viewport);
        resizeObserver.observe(sequence);

        return () => resizeObserver.disconnect();
    }, []);

    return (
        <div
            className="storefront-background flex h-9 w-full items-center text-white"
            role="region"
            aria-label={`Promociones: ${messages.join('. ')}`}
        >
            <div ref={viewportRef} className="topbar-marquee-viewport" aria-hidden="true">
                <div
                    className="topbar-marquee"
                    style={{ '--topbar-marquee-duration': `${sequenceCopies * 36}s` }}
                >
                    <MessageGroup messages={messages} sequenceCopies={sequenceCopies} sequenceRef={sequenceRef} />
                    <MessageGroup messages={messages} sequenceCopies={sequenceCopies} />
                </div>
            </div>
        </div>
    );
}
