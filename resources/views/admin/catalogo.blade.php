<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    {{-- El navegador usa el título como nombre sugerido del archivo al «Guardar como PDF». --}}
    <title>Lista de precios Chispas Frias {{ now()->format('d-m-Y') }}</title>

    @php
        // $1.250 / $1.250,50: sin decimales si el monto es entero.
        $monto = fn ($valor) => '$' . number_format((float) $valor, fmod((float) $valor, 1) == 0.0 ? 0 : 2, ',', '.');
    @endphp

    <style>
        @page { size: A4; margin: 14mm 12mm 16mm; }

        * { box-sizing: border-box; }

        :root {
            --navy: #0f2b4c;
            --ice: #1d9bd8;
            --ice-soft: #e8f5fc;
            --line: #d9e2ea;
            --muted: #5b6b7a;
        }

        body {
            margin: 0;
            font-family: -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            font-size: 11px;
            line-height: 1.35;
            color: #16222e;
            background: #eef2f5;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .barra {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 20px;
            background: var(--navy);
            color: #fff;
            font-size: 13px;
        }

        .barra button, .barra a {
            border: 0;
            border-radius: 8px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }

        .barra button { background: var(--ice); color: #fff; }
        .barra a { background: rgba(255, 255, 255, .14); color: #fff; }

        .hoja {
            width: 210mm;
            max-width: 100%;
            margin: 16px auto;
            padding: 12mm;
            background: #fff;
            box-shadow: 0 4px 24px rgba(15, 43, 76, .12);
        }

        .encabezado {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding-bottom: 10px;
            border-bottom: 3px solid var(--ice);
        }

        .encabezado img { height: 52px; width: auto; display: block; }

        .encabezado h1 {
            margin: 0;
            font-size: 22px;
            letter-spacing: .02em;
            text-align: right;
            color: var(--navy);
        }

        .encabezado p { margin: 2px 0 0; text-align: right; color: var(--muted); font-size: 11px; }

        .avisos {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 12px 0 4px;
        }

        .aviso {
            flex: 1 1 200px;
            padding: 8px 12px;
            border-radius: 8px;
            background: var(--ice-soft);
            border: 1px solid #bfe3f5;
            color: var(--navy);
            font-size: 12px;
            font-weight: 700;
        }

        .aviso small { display: block; margin-top: 1px; font-weight: 400; color: var(--muted); font-size: 10px; }

        h2 {
            margin: 18px 0 0;
            padding: 6px 10px;
            border-radius: 6px 6px 0 0;
            background: var(--navy);
            color: #fff;
            font-size: 13px;
            letter-spacing: .06em;
            text-transform: uppercase;
            break-after: avoid;
            page-break-after: avoid;
        }

        h3 {
            margin: 0;
            padding: 5px 10px;
            background: var(--ice-soft);
            color: var(--navy);
            font-size: 11px;
            letter-spacing: .04em;
            text-transform: uppercase;
            border-left: 3px solid var(--ice);
            break-after: avoid;
            page-break-after: avoid;
        }

        table { width: 100%; border-collapse: collapse; }

        thead { display: table-header-group; }

        th {
            padding: 5px 10px;
            border-bottom: 1px solid var(--line);
            text-align: left;
            font-size: 9.5px;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: var(--muted);
        }

        td { padding: 6px 10px; border-bottom: 1px solid var(--line); vertical-align: top; }

        tr { break-inside: avoid; page-break-inside: avoid; }

        tbody tr:nth-child(even) td { background: #f8fafb; }

        .num { text-align: right; white-space: nowrap; }
        th.num { text-align: right; }

        .producto { font-weight: 700; }

        .precio { font-size: 12px; font-weight: 800; color: var(--navy); }

        .escalas { color: #16222e; }
        .escalas span { display: block; white-space: nowrap; }
        .escalas b { color: var(--navy); }
        .sin-escalas { color: #9aa7b3; }

        .col-precio { width: 18%; }
        .col-escalas { width: 32%; }

        .pie {
            margin-top: 18px;
            padding-top: 10px;
            border-top: 1px solid var(--line);
            color: var(--muted);
            font-size: 10px;
            text-align: center;
        }

        .vacio { padding: 40px 0; text-align: center; color: var(--muted); font-size: 13px; }

        @media screen and (max-width: 800px) {
            .hoja { padding: 16px; margin: 8px; }
            .encabezado { flex-direction: column; align-items: flex-start; }
            .encabezado h1, .encabezado p { text-align: left; }
        }

        @media print {
            body { background: #fff; }
            .barra { display: none; }
            .hoja { width: auto; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="barra">
        <span>Vista previa del catálogo · en el diálogo de impresión elegí <strong>«Guardar como PDF»</strong>.</span>
        <span style="display:flex; gap:8px;">
            <a href="{{ route('admin.products.index') }}">Volver</a>
            <button type="button" id="imprimir">Descargar PDF</button>
        </span>
    </div>

    <main class="hoja">
        <header class="encabezado">
            <img src="{{ asset('images/chispas-frias-logo.png') }}" alt="Chispas Frías">
            <div>
                <h1>Lista de precios</h1>
                <p>Actualizada al {{ now()->format('d/m/Y') }}</p>
            </div>
        </header>

        @if ($cuotasMaximas > 1 || $envioGratisDesde)
            <div class="avisos">
                @if ($cuotasMaximas > 1)
                    <div class="aviso">
                        Hasta {{ $cuotasMaximas }} cuotas con tarjeta
                        @if ($cuotasConRecargo)
                            <small>Las cuotas pueden tener recargo según el plan elegido.</small>
                        @endif
                    </div>
                @endif

                @if ($envioGratisDesde)
                    <div class="aviso">
                        Envío gratis en compras desde {{ $monto($envioGratisDesde) }}
                    </div>
                @endif
            </div>
        @endif

        @forelse ($secciones as $seccion)
            <section>
                <h2>{{ $seccion['nombre'] }}</h2>

                @if ($seccion['productos']->isNotEmpty())
                    @include('admin.catalogo-tabla', ['lista' => $seccion['productos'], 'monto' => $monto])
                @endif

                @foreach ($seccion['subcategorias'] as $sub)
                    <h3>{{ $sub['nombre'] }}</h3>
                    @include('admin.catalogo-tabla', ['lista' => $sub['productos'], 'monto' => $monto])
                @endforeach
            </section>
        @empty
            <p class="vacio">No hay productos activos para mostrar en el catálogo.</p>
        @endforelse

        <footer class="pie">
            Precios por unidad, en pesos argentinos. Los precios por cantidad se aplican a partir de las unidades indicadas por producto.
            Sujetos a modificación sin previo aviso.
            @if ($whatsapp)
                · Consultas por WhatsApp: +{{ $whatsapp }}
            @endif
        </footer>
    </main>

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.getElementById('imprimir').addEventListener('click', function () { window.print(); });
        // Abre el diálogo de impresión solo, para que «generar catálogo» termine en el PDF sin un clic más.
        window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 500); });
    </script>
</body>
</html>
