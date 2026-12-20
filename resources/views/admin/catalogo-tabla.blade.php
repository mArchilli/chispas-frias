{{-- Tabla de productos de una categoría del catálogo (ver Admin\ProductController@catalogo). --}}
<table>
    <thead>
        <tr>
            <th>Producto</th>
            <th class="num col-precio">Precio x unidad</th>
            <th class="col-escalas">Precio por cantidad</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($lista as $producto)
            <tr>
                <td class="producto">{{ $producto->title }}</td>
                <td class="num precio">{{ $monto($producto->price) }}</td>
                <td class="escalas">
                    @forelse ($producto->priceTiers as $escala)
                        <span>{{ $escala->cantidad_minima }}+ u.: <b>{{ $monto($escala->precio_unitario) }}</b> c/u</span>
                    @empty
                        <span class="sin-escalas">—</span>
                    @endforelse
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
