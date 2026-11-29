@php
    use Carbon\Carbon;
    $fechaActual = Carbon::now()->startOfDay();
@endphp
<div style="overflow-x: auto;">
    <!--begin::Table-->
    <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_table_garantias">
        <thead>
            <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                <th>#</th>
                <th>Fecha Reg.</th>
                <th>Producto</th>
                <th>Nro. Serie</th>
                <th>Fac./Rec.</th>
                <th>Tipo</th>
                <th>Estado Garantia</th>
                <th>Descripcion</th>
                <th>Obj Adjuntos</th>
                <th>Fecha Recepcion</th>
                <th>Fecha Conclusion</th>
                <th>Dias Transcurridos</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody class="text-gray-600 fw-semibold">
            @forelse ( $garantias as $nro=>$ga)
                @php
                    $fechaAnterior = Carbon::parse($ga->fecha_recepcion)->startOfDay();
                @endphp
                <tr>
                    <td>{{ $nro + 1 }}</td>
                    <td>{{ Carbon::parse($ga->created_at)->format('d/m/Y') }}</td>
                    <td>{{ optional($ga->producto)->nombre }}</td>
                    <td>{{ optional($ga->producto)->numero_serie }}</td>
                    <td>{{ optional($ga->factura)->numero_factura ?? optional($ga->factura)->numero_recibo }}</td>
                    <td>{{ $ga->tipo }}</td>
                    <td>{{ $ga->estado_garantia }}</td>
                    <td>{{ $ga->descripcion }}</td>
                    <td>{{ $ga->objetos_adjuntos }}</td>
                    <td>{{ $fechaAnterior->format('d/m/Y') }}</td>
                    @if ($ga->fecha_conclusion)
                        @php
                            $fechaConclusion = Carbon::parse($ga->fecha_conclusion)->startOfDay();
                        @endphp
                        <td>{{ $fechaConclusion->format('d/m/Y') }}</td>
                        <td>{{ $fechaAnterior->diffInDays($fechaConclusion) }}</td>
                    @else
                        <td></td>
                        <td>{{ $fechaAnterior->diffInDays($fechaActual) }}</td>
                    @endif
                    <td>
                        @if ($ga->tipo != 'SOPORTE TECNICO - INTERNO')
                        <a class="btn btn-icon btn-sm btn-info btn-circle" title="Impresion S.T." href="{{ route('garantia.reporteIndividual', ['id' =>$ga->id]) }}" target="_blank"><i class="fa fa-file-pdf"></i></a>
                        @endif
                        <a class="btn btn-icon btn-sm btn-primary btn-circle" title="Ver Detalles" href="{{ route('garantia.detalle', ['id' =>$ga->id]) }}"><i class="fa fa-arrow-right"></i></a>
                        {{-- <button class="btn btn-icon btn-sm btn-warning btn-circle" title="Editar Garantia" onclick="editarGarantia({{ json_encode($ga) }})"><i class="fa fa-edit"></i></button>
                        <button class="btn btn-icon btn-sm btn-danger btn-circle" title="Eliminar Garantia" onclick="eliminarGarantia({{ json_encode($ga) }})"><i class="fa fa-trash"></i></button> --}}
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
            $('#kt_table_garantias').DataTable({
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
