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
    <table class="table align-middle table-row-dashed fs-7 gy-5" id="kt_table_users">
        <thead>
            <tr class="text-start text-muted fw-bold fs-8 text-uppercase gs-0">
                <th>Foto</th>
                <th>Código</th><th>Descripción</th><th>Unidad</th><th>Categoría</th><th>Familia</th>
                <th>Precio Compra</th>
                <th>Precio A</th><th>Precio B</th><th>Precio C</th>
                <th>Minimo Stock</th>
                {{-- <th>Caracteristicas</th>
                <th>Multiuso</th> --}}
                <th>Actions</th>
            </tr>
        </thead>
        <tbody class="text-gray-600 fw-semibold">
            @forelse ( $productos as $prod)
                <tr>
                    <td>
                        @if ($prod->foto)
                            <a href="{{ asset('storage/' . $prod->foto) }}" target="_blank" rel="noopener" aria-label="Ver foto de {{ $prod->nombre }}">
                                <img src="{{ asset('storage/' . $prod->foto) }}" alt="{{ $prod->nombre }}"
                                    width="56" height="56" loading="lazy" class="rounded" style="object-fit: contain;">
                            </a>
                        @else
                            <span class="text-muted">Sin foto</span>
                        @endif
                    </td>
                    <td>{{ $prod->codigo }}</td><td>{{ $prod->nombre }}</td><td>{{ $prod->unidadMedida?->descripcion }}</td><td>{{ $prod->categoria?->nombre }}</td><td>{{ $prod->familia }}</td>
                    <td>{{ $prod->precio_compra }}</td>
                    <td>{{ $prod->precio_venta }}</td><td>{{ $prod->precio_venta_b }}</td><td>{{ $prod->precio_venta_c }}</td>
                    <td>{{ $prod->minimo_stock }}</td>
                    {{-- <td>{{ $prod->caracteristicas }}</td>
                    <td>{{ $prod->multiuso }}</td> --}}
                    <td>
                        <div class="btn-group">
                            <button type="button" class="btn btn-sm btn-info dropdown-toggle" data-bs-toggle="dropdown"
                                data-bs-display="static" aria-expanded="false">
                                Opciones
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end dropdown-menu-lg-start">
                                {{-- <li><button class="dropdown-item" type="button" onclick="obtenerReporte({{ json_encode($prod) }})"><i class="fa fa-file-pdf"></i> Reportes</button></li> --}}
                                @rol(1,6)
                                <li><button class="dropdown-item" type="button" onclick="adicionarStockSucursal({{ json_encode($prod) }})"><i class="fa fa-calendar-plus"></i> Stock-Sucursal</button></li>
                                <li><button class="dropdown-item" type="button" onclick="transferenciaSucursal({{ json_encode($prod) }})"><i class="fa fa-arrow-right"></i> Transferencia</button></li>
                                @endrol
                                <li><button class="dropdown-item" type="button" onclick="editarProducto({{ json_encode($prod) }})"><i class="fa fa-edit"></i> Editar</button></li>
                                <li><button class="dropdown-item" type="button" onclick="eliminarProducto({{ json_encode($prod) }})"><i class="fa fa-trash"></i> Eliminar</button></li>
                            </ul>
                        </div>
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
        $('#kt_table_users').DataTable({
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
