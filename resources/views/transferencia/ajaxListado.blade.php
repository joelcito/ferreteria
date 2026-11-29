@php
    use Carbon\Carbon;
    $user = Auth::user();
    $sucursal = $user->puntoVenta->sucursal_id;
@endphp
<div style="overflow-x: auto;">
    <!--begin::Table-->
    <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_table_transferencia">
        <thead>
            <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                <th>Nro</th>
                <th>De Sucursal</th>
                <th>A Sucursal</th>
                <th>U. Envio</th>
                <th>U. Recepcion</th>
                <th>Fecha Envio</th>
                <th>Fecha Recep.</th>
                <th>Estado</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody class="text-gray-600 fw-semibold">
            @forelse ( $transferencias as $nro=>$tra )
                <tr>
                    <td>{{ $nro+1 }}</td>
                    <td>{{ optional($tra->deSucursal)->nombre }}</td>
                    <td>{{ optional($tra->aSucursal)->nombre }}</td>
                    <td>{{ optional($tra->usuarioEnvia)->name }}</td>
                    <td>{{ optional($tra->usuarioRecepcion)->name }}</td>
                    <td>{{ Carbon::parse($tra->fecha_envio)->format('d/m/Y') }}</td>
                    <td>{{ $tra->fecha_recepcion ? Carbon::parse($tra->fecha_recepcion)->format('d/m/Y') : '' }}</td>
                    <td>{{ $tra->estado }}</td>
                    <td>
                        {{-- <button class="btn btn-icon btn-sm btn-warning btn-circle" title="Editar Punto Venta" onclick="editarPuntoVenta({{ json_encode($punto) }})"><i class="fa fa-edit"></i></button> --}}
                        <a class="btn btn-icon btn-sm btn-info btn-circle mb-1" title="Imprimir" href="{{ route('transferencia.imprimir', ['id' => $tra->id]) }}" target="_blank"><i class="fa fa-file-pdf"></i></a>
                        @if ( $tra->estado == 'ENVIADO' && ( $user->rol_id == 1 || $sucursal == $tra->a_sucursal_id ) )
                            <button class="btn btn-sm btn-primary" onclick="recepcionarTransferencia({{ json_encode($tra) }})">Recepcionar</button>
                        @endif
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
            $('#kt_table_transferencia').DataTable({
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
