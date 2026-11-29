<div style="overflow-x: auto;">
    <!--begin::Table-->
    <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_table_users">
        <thead>
            <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                <th>Nombres</th>
                <th>Ap Paterno</th>
                <th>Ap Materno</th>
                <th>Rol</th>
                <th>Sucursal</th>
                <th>Correo</th>
                <th>Celular</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody class="text-gray-600 fw-semibold">
            @forelse ($usuarios as $usuario)
                <tr>
                    <td>{{ $usuario->nombres }}</td>
                    <td>{{ $usuario->ap_paterno }}</td>
                    <td>{{ $usuario->ap_materno }}</td>
                    <td>
                        @if ($usuario->rol?->nombre == "ADMINISTRADOR DE SISTEMA")
                            <span class="badge badge-light-success">{{ $usuario->rol?->nombre }}</span>
                        @elseif($usuario->rol?->nombre == "VENDEDOR")
                            <span class="badge badge-light-warning">{{ $usuario->rol?->nombre }}</span>
                        @else
                            <span class="badge badge-light-dark">{{ $usuario->rol?->nombre }}</span>
                        @endif
                    </td>
                    <td>{{ $usuario->punto_venta?->sucursal?->nombre }}</td>
                    <td>{{ $usuario->email }}</td>
                    <td>{{ $usuario->celular }}</td>
                    <td>
                        <button class="btn btn-icon btn-sm btn-success btn-circle" title="Otorgar Nits"
                            onclick="otorgarNitVenta({{ $usuario->id }})">
                            <i class="fa fa-dollar"></i>
                        </button>
                        <button class="btn btn-icon btn-sm btn-info btn-circle" title="Restablecer Contraseña"
                            onclick="abrirModalResetPassword({{ $usuario->id }})">
                            <i class="fa fa-key"></i>
                        </button>
                        <button class="btn btn-icon btn-sm btn-warning btn-circle" title="Editar usuario"
                            onclick="editarUsuario({{ json_encode($usuario) }})"><i class="fa fa-edit"></i></button>
                        <button class="btn btn-icon btn-sm btn-danger btn-circle" title="Eliminar usuario"
                            onclick="eliminarUsuario({{ json_encode($usuario) }})"><i class="fa fa-trash"></i></button>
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
                    first: 'Primero',
                    last: 'Último',
                    next: 'Siguiente',
                    previous: 'Anterior'
                },
                search: 'Buscar:',
                lengthMenu: 'Mostrar _MENU_ registros por página',
                info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                emptyTable: 'No hay datos disponibles'
            },
            order: [],
            //  searching: true,
            responsive: true
        });


    });
</script>
