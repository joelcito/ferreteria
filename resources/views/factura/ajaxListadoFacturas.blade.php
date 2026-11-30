<div style="overflow-x: auto;">
    <table class="table align-middle table-row-dashed fs-8 gy-2" id="kt_table_facturas">
        <thead>
            <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                <th>Sucursal</th>
                <th>Usuario Vendedor</th>
                <th>Fecha</th>
                <th>Proveedor</th>
                <th>Estado Pago</th>
                <th>Estado</th>
                <th>Monto</th>
                <th>Cliente</th>
                <th>Venta</th>
                <th>Factura</th>
                <th>Observaciones</th>
                <th>Usuario Registro</th>
                <th>Desglosar / Acciones</th>
            </tr>
        </thead>
        <tbody class="text-gray-600 fw-semibold">
            @forelse ( $facturas as $fac)
                <tr>
                    {{-- <td>{{ $fac->sucursal?->nit?->numero }}</td> --}}
                    <td>{{ $fac->sucursal->nombre }}</td>
                    <td>
                        {{ $fac->vendedor?->nombres . ' ' . $fac->vendedor?->ap_paterno." ".$fac->vendedor?->ap_materno }}
                    </td>
                    <td>{{ $fac->fecha }}</td>
                    <td>
                        @php
                            $proveedores = $fac->detalles
                                ->pluck('producto.proveedor')
                                ->filter()
                                ->unique('id')
                                ->values();
                        @endphp
                        @if($proveedores->isNotEmpty())
                            <ul class="list-unstyled mb-0">
                                @foreach($proveedores as $proveedor)
                                    <li class="mb-1">
                                        <i class="fas fa-check-circle text-success me-1"></i>
                                        {{ $proveedor->nombre }}
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <span class="text-muted">Sin proveedores</span>
                        @endif
                    </td>
                    <td>
                        @if ($fac->estado_pago == 'PAGADO')
                        <span class="badge badge-success">PAGADO</span>
                        @else
                        <span class="badge badge-warning">{{ $fac->estado_pago === "PENDIENTE" ? "PENDIENTE DE COBRO" : "DEUDA" }}</span>
                        @endif
                    </td>
                    <td>
                        @if (is_null($fac->estado))
                        <span class="badge badge-success">VIGENTE</span>
                        @elseif($fac->estado == 'Anulado')
                        <span class="badge badge-danger">ANULADO</span>
                        @endif
                    </td>
                    <td>{{ $fac->total }}</td>

                    <td>{{ $fac->nombres . ' ' . $fac->ap_paterno . ' ' . $fac->ap_materno }}</td>
                    <td>
                        @if ($fac->uso_cafc == 'Si')
                            <span class="text-primary">N° Cafc: </span>{{ $fac->numero_cafc }}
                        @else
                            @if ($fac->facturado == 'Si')
                                <span class="text-success">FAC: </span>{{ $fac->numero_factura }}
                            @else
                                <span class="text-primary">REC: </span>{{ $fac->numero_recibo }}
                            @endif
                        @endif
                    </td>
                    <td>{{ $fac->numero_factura ?? '?' }}</td>
                    <td>{{ $fac->descripcion }}</td>
                    <td>
                        {{ $fac->usuarioCreador?->nombres . ' ' . $fac->usuarioCreador?->ap_paterno." ".$fac->usuarioCreador?->ap_materno }}
                    </td>

                    <td>
                        @if ($fac->detalles->isNotEmpty())
                            <details>
                                <summary>Desglosar</summary>
                                <ul class="mb-1">
                                    @foreach ($fac->detalles as $detalle)
                                        <li>{{ $detalle->cantidad }} · {{ $detalle->nombre_producto ?? $detalle->producto?->nombre }} · Bs {{ $detalle->importe }}</li>
                                    @endforeach
                                </ul>
                            </details>
                        @endif
                        @if ($fac->facturado == 'Si')
                            @if ($fac->uso_cafc == 'Si')
                                <a href="{{ $url_verifica_factura . '?nit=' . $nitEmpresa . '&cuf=' . $fac->cuf . '&numero=' . $fac->numero_cafc . '&t=2' }}"
                                    target="_blank" class="btn btn-icon btn-sm tamanio_boton"><img
                                        src="{{ asset('assets/img/siat.png') }}" style="width: 25px;"
                                        alt=""></a>
                            @else
                                <a href="{{ $url_verifica_factura . '?nit=' . $nitEmpresa . '&cuf=' . $fac->cuf . '&numero=' . $fac->numero_factura . '&t=2' }}"
                                    target="_blank" class="btn btn-icon btn-sm tamanio_boton"><img
                                        src="{{ asset('assets/img/siat.png') }}" style="width: 25px;"
                                        alt=""></a>
                            @endif

                            <a class="btn btn-primary btn-icon btn-sm tamanio_boton" title="Imprime Factura oficio"
                                href="{{ url('factura/generaPdfFacturaNewCv', [$fac->id]) }}" target="_blank"><i
                                    class="fa fa-file-pdf"></i></a>

                            @if (is_null($fac->estado))
                                @if ($fac->tipo_factura == 'offline' && is_null($fac->codigo_descripcion))
                                    <button class="btn btn-info btn-icon btn-sm tamanio_boton"
                                        onclick="modalRecepcionFacuraContingenciaFueraLinea()"><i class="fa fa-upload"
                                            aria-hidden="true"></i></button>
                                @else
                                @endif
                                <button class="btn btn-danger btn-sm btn-icon tamanio_boton"
                                    onclick="modalAnularFactura('{{ $fac->id }}')"><i
                                        class="fa fa-trash"></i></button>
                            @elseif($fac->estado == 'Anulado')
                                <button class="btn btn-warning btn-sm btn-icon tamanio_boton"
                                    onclick="desanularFacturaAnulado('{{ $fac->id }}')"
                                    title="Desanular Factura"><i class="fa fa-toggle-off"></i></button>
                            @else
                            @endif
                        @else
                            @if (is_null($fac->estado))
                                <a href="{{ url('factura/imprimeReciboSinPrecio', [$fac->id]) }}" target="_blank" class="btn btn-warning btn-sm btn-icon tamanio_boton" title="Imprime Recibo Sin precio"><i class="fa fa-file-pdf"></i></a>
                                <a href="{{ url('factura/imprimeRecibo', [$fac->id]) }}" target="_blank" class="btn btn-info btn-sm btn-icon tamanio_boton" title="Imprime Recibo"><i class="fa fa-file-pdf"></i></a>
                                @rol(1)
                                    <button class="btn btn-danger btn-sm btn-icon tamanio_boton" onclick="anularRecibo('{{ $fac->numero_recibo }}', '{{ $fac->id }}')"><i class="fa fa-trash"></i></button>
                                @endrol
                            @else
                                <div style="max-width: 100px;">
                                    {{ $fac->motivo_anulacion }}
                                </div>
                            @endif
                        @endif
                        {{-- <button class="btn btn-icon btn-sm btn-dark btn-circle" title="Registrar Pago"
                            onclick="registrarPago({{ json_encode($fac) }})"><i class="fa fa-dollar"></i></button> --}}

                    </td>
                </tr>
            @empty
                <tr><td colspan="13" class="text-center text-muted py-6">No se encontraron ventas con estos filtros.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@unless ($listadoVentas ?? false)
<script>
    $(document).ready(function() {
        $('#kt_table_facturas').DataTable({
            lengthMenu: [10, 25, 50, 100], // Opciones de longitud de página
            // dom: '<"dt-head row"<"col-md-6"l><"col-md-6"f>><"clear">t<"dt-footer row"<"col-md-5"i><"col-md-7"p>>', // Use dom for basic layout
            dom: 't<"dt-footer row"<"col-md-5"i><"col-md-7"p>>', // Use dom for basic layout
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
@endunless
