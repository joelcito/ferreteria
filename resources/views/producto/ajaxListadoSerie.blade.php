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
    <table class="table align-middle table-row-dashed fs-7 gy-5" id="kt_table_series">
        <thead>
            <tr class="text-start text-muted fw-bold fs-8 text-uppercase gs-0">
                <th>Nombre</th>
                <th>Numero de Serie</th>
                <th>Sucursal</th>
                <th>Precio Compra</th>
                <th>Precio Venta</th>
                <th>Caracteristicas</th>
                <th>Multiuso</th>
                <th>Estado</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody></tbody>
        {{-- <tbody class="text-gray-600 fw-semibold">
            @forelse ( $productos as $prod)
                <tr>
                    <td>{{ $prod->nombre }}</td>
                    <td><b>{{ $prod->numero_serie }}</b></td>
                    <td>{{ optional($prod->movimientos[0])->sucursal->nombre }}</td>
                    <td>{{ $prod->precio_compra }}</td>
                    <td>{{ $prod->precio_venta }}</td>
                    <td>{{ $prod->caracteristicas }}</td>
                    <td>{{ $prod->multiuso }}</td>
                    <td>
                        @switch($prod->estado_producto)
                            @case("DISPONIBLE")
                                <span class="badge badge-success">{{ $prod->estado_producto }}</span>
                                @break
                            @case("VENDIDO")
                                <span class="badge badge-dark">{{ $prod->estado_producto }}</span>
                                @break
                            @case("EN SOPORTE")
                                <span class="badge badge-warning">{{ $prod->estado_producto }}</span>
                                @break
                            @case("DE BAJA")
                                <span class="badge badge-danger">{{ $prod->estado_producto }}</span>
                                @break
                            @default
                                {{ $prod->estado_producto }}
                        @endswitch
                    </td>
                    <td>
                        @if ($prod->estado_producto != 'DE BAJA' && $prod->estado_producto != 'VENDIDO')
                            <div class="btn-group">
                                <button type="button" class="btn btn-sm btn-info dropdown-toggle" data-bs-toggle="dropdown"
                                    data-bs-display="static" aria-expanded="false">
                                    Opciones
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end dropdown-menu-lg-start">
                                    @if ($prod->estado_producto == "DISPONIBLE")
                                    <li><button class="dropdown-item" type="button" onclick="guardarSoporte({{ json_encode($prod) }})"><i class="fa fa-gears"></i> Soporte</button></li>
                                    @endif
                                    <li><button class="dropdown-item" type="button" onclick="transferenciaSucursal({{ json_encode($prod) }})"><i class="fa fa-arrow-right"></i> Transferencia</button></li>
                                    <li><button class="dropdown-item" type="button" onclick="editarProducto({{ json_encode($prod) }})"><i class="fa fa-edit"></i> Editar</button></li>
                                    <li><button class="dropdown-item" type="button" onclick="eliminarProducto({{ json_encode($prod) }})"><i class="fa fa-trash"></i> Dar de Baja</button></li>
                                </ul>
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <h4 class="text-danger">No hay datos</h4>
            @endforelse
        </tbody> --}}
    </table>
    <!--end::Table-->
</div>

<script>
    // $(document).ready(function() {
    //     $('#kt_table_series').DataTable({
    //         lengthMenu: [10, 25, 50, 100], // Opciones de longitud de página
    //         dom: '<"dt-head row"<"col-md-6"l><"col-md-6"f>><"clear">t<"dt-footer row"<"col-md-5"i><"col-md-7"p>>', // Use dom for basic layout
    //         language: {
    //         paginate: {
    //             first : 'Primero',
    //             last : 'Último',
    //             next : 'Siguiente',
    //             previous: 'Anterior'
    //         },
    //         search : 'Buscar:',
    //         lengthMenu: 'Mostrar _MENU_ registros por página',
    //         info : 'Mostrando _START_ a _END_ de _TOTAL_ registros',
    //         emptyTable: 'No hay datos disponibles'
    //         },
    //         order:[],
    //         //  searching: true,
    //         responsive: true
    //     });
    // });

    $(document).ready(function () {

    $('#kt_table_series').DataTable({

    processing: true,
    serverSide: true,
    responsive: true,

    ajax: {
    url: "{{ route('producto.ajaxListadoSerie') }}",
    type: "POST",

    data: function (d) {
    d._token = "{{ csrf_token() }}";
    }
    },

    pageLength: 10,

    columns: [
    { data: 'nombre', name: 'nombre' },
    { data: 'numero_serie', name: 'numero_serie' },
    { data: 'sucursal', name: 'sucursal' },
    { data: 'precio_compra', name: 'precio_compra' },
    { data: 'precio_venta', name: 'precio_venta' },
    { data: 'caracteristicas', name: 'caracteristicas' },
    { data: 'multiuso', name: 'multiuso' },
    { data: 'estado_badge', name: 'estado_producto' },
    { data: 'acciones', orderable: false, searchable: false }
    ],

    language: {
    paginate: {
    first : 'Primero',
    last : 'Último',
    next : 'Siguiente',
    previous: 'Anterior'
    },
    search : 'Buscar:',
    lengthMenu: 'Mostrar _MENU_ registros',
    info : 'Mostrando _START_ a _END_ de _TOTAL_ registros',
    emptyTable: 'No hay datos disponibles',
    processing: 'Cargando...'
    }

    });

    });
</script>
