<style>
    .texto-cortado {
        /* white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 200px;
        display: inline-block;
        text-align: center; */

        display: -webkit-box;
        -webkit-line-clamp: 3;         /* Máximo de líneas a mostrar (puedes ajustar) */
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 250px;              /* Ancho máximo que ocupa la celda */
        word-wrap: break-word;         /* Permitir corte de palabras largas */
        white-space: normal;           /* Permitir salto de línea */
    }
</style>
<div style="overflow-x: auto;">
    <!--begin::Table-->
    <table class="table align-middle table-row-dashed fs-7 gy-5" id="kt_table_busqueda_productos">
        <thead>
            <tr class="text-start text-muted fw-bold fs-8 text-uppercase gs-0">
                <th>Sucursal</th>
                <th>Categoria</th>
                <th>Sub Categoria</th>
                <th>Producto</th>
                {{-- <th>Numero Serie</th> --}}
                {{-- <th>Precio Venta</th> --}}
                <th>Stock</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody class="text-gray-600 fw-semibold">
            @forelse ( $movimientos as $mov)
                <tr>
                    <td>{{ $mov->sucursal }}</td>
                    <td>{{ $mov->categoria }}</td>
                    <td>{{ $mov->sub_categoria }}</td>
                    <td>{{ $mov->producto }}</td>
                    {{-- <td>{{ $mov->numero_serie }}</td> --}}
                    {{-- <td>{{ $mov->precio_venta }}</td> --}}
                    <td>{{ $mov?->cantidad }}</td>
                    {{-- <td>{{ $mov?->stock }}</td> --}}
                    <td>
                        <button class="btn btn-circle btn-info btn-sm btn-icon" title="Ver numeros de series" onclick='verSeriesBusqueda(@json($mov))'><i class="fa fa-eye"></i></button>
                        {{-- @if ($mov->numero_serie)
                            @switch($mov->estado_producto)
                                @case("DISPONIBLE")
                                    <span class="badge badge-success">{{ $mov->estado_producto }}</span>
                                    @break
                                @case("VENDIDO")
                                    <span class="badge badge-dark">{{ $mov->estado_producto }}</span>
                                    @break
                                @case("EN SOPORTE")
                                    <span class="badge badge-warning">{{ $mov->estado_producto }}</span>
                                    @break
                                @case("DE BAJA")
                                    <span class="badge badge-danger">{{ $mov->estado_producto }}</span>
                                    @break
                                @default
                                    {{ $prod->estado_producto }}
                            @endswitch
                        @else
                            <span class="badge badge-success">{{ $mov->estado_producto }}</span>
                        @endif --}}
                    </td>
                </tr>
            @empty
                <h4 class="text-danger">No hay datos</h4>
            @endforelse
        </tbody>
    </table>
    <!--end::Table-->
</div>

<script>
    $(document).ready(function() {
        //$.fn.dataTable.ext.errMode = 'throw';
        $.fn.dataTable.ext.errMode = 'none';

        $('#kt_table_busqueda_productos').DataTable({
            lengthMenu: [10, 25, 50, 100], // Opciones de longitud de página
            dom: '<"dt-head row"<"col-md-6"l><"col-md-6"f>><"clear">t<"dt-footer row"<"col-md-5"i><"col-md-7"p>>', // Use dom for basic layout
            language: {
            paginate: {
                first : 'Primero',
                last : 'Último',
                next : 'Siguiente',
                previous: 'Anterior'
            },
            search : 'Buscar:',
            lengthMenu: 'Mostrar _MENU_ registros por página',
            info : 'Mostrando _START_ a _END_ de _TOTAL_ registros',
            emptyTable: 'No hay datos disponibles'
            },
            order:[],
            //  searching: true,
            responsive: true
        });


    });
</script>
