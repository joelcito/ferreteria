<div style="overflow-x: auto;">
    <!--begin::Table-->
    <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_table_nits">
        <thead>
            <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                <th>Numero</th>
                <th>Razon Social</th>
                <th>Api Key</th>
                <th>Ciudad</th>
                <th>Municipio</th>
                <th>Codigo Ambiente</th>
                <th>Codigo Modalidad</th>
                <th>Codigo Sistema</th>
                <th>Cafc</th>
                <th>Contrasenia</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody class="text-gray-600 fw-semibold">
            @forelse ( $nits as $nit)
                <tr>
                    <td>{{ $nit->numero }}</td>
                    <td>{{ $nit->razon_social }}</td>
                    <td>{{ $nit->api_key }}</td>
                    <td>{{ $nit->ciudad }}</td>
                    <td>{{ $nit->municipio }}</td>
                    <td>{{ $nit->codigo_ambiente }}</td>
                    <td>{{ $nit->codigo_modalidad }}</td>
                    <td>{{ $nit->codigo_sistema }}</td>
                    <td>{{ $nit->cafc }}</td>
                    <td>{{ $nit->contrasenia }}</td>
                    <td>
                        <a class="btn btn-icon btn-sm btn-info btn-circle" title="Ver Sucursales" href="{{ route('nit.listadoSucursales', ['id' => $nit->id]) }}"><i class="fa fa-arrow-right"></i></a>
                        <button class="btn btn-icon btn-sm btn-warning btn-circle" title="Editar Nit" onclick="editarNit({{ json_encode($nit) }})"><i class="fa fa-edit"></i></button>
                        {{-- <button class="btn btn-icon btn-sm btn-danger btn-circle" title="Eliminar Nit" onclick="eliminarNit({{ json_encode($nit) }})"><i class="fa fa-trash"></i></button> --}}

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
            $('#kt_table_nits').DataTable({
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
