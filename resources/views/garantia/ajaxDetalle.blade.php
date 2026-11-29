@php
    use Carbon\Carbon;
@endphp
<div style="overflow-x: auto;">
    <!--begin::Table-->
    <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_table_solicitudes">
        <thead>
            <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                <th>#</th>
                <th>Producto</th>
                <th>Cantidad</th>
                <th>Usuario Aprob.</th>
                <th>Estado</th>
                <th>Descripcion</th>
                <th>F. Solicitud</th>
                <th>F. Entrega</th>
                <th>Utilizado</th>
                {{-- <th>Actions</th> --}}
            </tr>
        </thead>
        <tbody class="text-gray-600 fw-semibold">
            @forelse ( $solicitudes as $nro=>$so)
                <tr>
                    <td>{{ $nro + 1 }}</td>
                    <td>{{ optional($so->producto)->nombre }}</td>
                    <td>{{ $so->cantidad }}</td>
                    <td>{{ optional($so->usuarioAprobacion)->name }}</td>
                    <td>
                        @rol(1,3) {{-- ADMIN, TECNICO --}}
                            @if ($so->estado_solicitud == 'ENTREGADO')
                                {{ $so->estado_solicitud }}
                            @else
                                <select data-control="select2" data-placeholder="Seleccione" data-hide-search="true"
                                    class="form-select form-select-solid fw-bold" name="estado_solicitud_{{$so->id}}" id="estado_solicitud_{{$so->id}}" onchange="cambiaEstadoSolicitud({{ json_encode($so) }})">
                                    <option value="ESPERA" selected>ESPERA</option>
                                    <option value="ENTREGADO">ENTREGADO</option>
                                </select>
                            @endif
                        @endrol
                        @rol(2) {{-- VENDEDOR --}}
                            {{ $so->estado_solicitud }}
                        @endrol
                    </td>
                    <td>{{ $so->descripcion }}</td>
                    <td>{{ Carbon::parse($so->fecha_solicitud)->format('d/m/Y h:i A') }}</td>
                    <td>{{ $so->fecha_entrega ? Carbon::parse($so->fecha_entrega)->format('d/m/Y h:i A') : '' }}</td>
                    <td>
                        @rol(1,3) {{-- ADMIN, TECNICO --}}
                            @if ($so->estado_utilizado == 'SI')
                                {{ $so->estado_utilizado }}
                            @else
                                <select data-control="select2" data-placeholder="Seleccione" data-hide-search="true"
                                    class="form-select form-select-solid fw-bold" name="estado_utilizado_{{$so->id}}" id="estado_utilizado_{{$so->id}}" onchange="cambiaEstadoSolicitudUtilizado({{ json_encode($so) }})">
                                    <option value="NO" selected>NO</option>
                                    <option value="SI">SI</option>
                                </select>
                            @endif
                        @endrol
                        @rol(2) {{-- VENDEDOR --}}
                            {{ $so->estado_utilizado }}
                        @endrol
                    </td>
                    {{-- <td>
                        <button class="btn btn-icon btn-sm btn-warning btn-circle" title="Editar Garantia" onclick="editarGarantia({{ json_encode($ga) }})"><i class="fa fa-edit"></i></button>
                        <button class="btn btn-icon btn-sm btn-danger btn-circle" title="Eliminar Garantia" onclick="eliminarGarantia({{ json_encode($ga) }})"><i class="fa fa-trash"></i></button>
                    </td> --}}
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
            $('#kt_table_solicitudes').DataTable({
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
