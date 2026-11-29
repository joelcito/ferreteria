@php
    use Carbon\Carbon;
@endphp
<div style="overflow-x: auto;">
    <!--begin::Table-->
    <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_table_cotizacion">
        <thead>
            <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                <th>Nro.Cotizacion</th>
                <th>Sucursal</th>
                <th>Cliente</th>
                <th>Fecha</th>
                <th>Total</th>
                <th>Accion</th>
            </tr>
        </thead>
        <tbody class="text-gray-600 fw-semibold">
            @forelse ( $cotizaciones as $co)
                <tr>
                    <td>{{ $co->numero_cotizacion }}</td>
                    <td>{{ optional($co->sucursal)->nombre }}</td>
                    {{-- <td>{{ isset($co->cliente) ? optional($co->cliente)->nombres.' '.optional($co->cliente)->ap_paterno.' '.optional($co->cliente)->ap_materno : 'S/N'}}</td> --}}
                    <td>
                        @php
                        if($co->cliente){
                            $cli = App\Models\Cliente::find($co->cliente);
                            echo $cli->nombres.' '.$cli->ap_paterno.' '.$cli->ap_materno;
                        }else{
                            echo 'S/N';
                        }
                        @endphp
                    </td>
                    <td>{{ Carbon::parse($co->fecha)->format('d/m/Y H:i:s') }}</td>
                    <td>{{ $co->total }}</td>
                    <td>
                        @if (is_null($co->factura_id))
                            <a href="{{ url('cotizacion/vender',[$co->id]) }}" title="Enviar a vender" class="btn btn-success btn-icon btn-sm btn-circle"><i class="fa fa-check"></i></button>
                        @endif
                        <a class="btn btn-icon btn-sm btn-info btn-circle" title="Imprimir Cotizacion" href="{{ route('cotizacion.imprimir', ['id' => $co->id]) }}" target="_blank"><i class="fa fa-file-pdf"></i></a>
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
            $('#kt_table_cotizacion').DataTable({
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
