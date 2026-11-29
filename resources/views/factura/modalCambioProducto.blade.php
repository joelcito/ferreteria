<div class="container-fluid">

    {{-- INFORMACIÓN DE LA FACTURA --}}
    <div class="card border mb-1">
        <div class="card-header bg-light-danger">
            <h4 class="card-title mb-0">
                <i class="fa fa-file-invoice me-2"></i>
                Información de la venta
            </h4>
        </div>

        <div class="card-body">

            <div class="row g-3">

                <div class="col-md">
                    <label class="fw-bold">Nro Recibo</label>
                    <div>{{ $factura->numero_recibo }}</div>
                </div>

                <div class="col-md">
                    <label class="fw-bold">Fecha</label>
                    <div>
                        {{ \Carbon\Carbon::parse($factura->fecha)->format('d/m/Y H:i') }}
                    </div>
                </div>

                <div class="col-md">
                    <label class="fw-bold">Sucursal</label>
                    <div>
                        <span class="badge badge-light-success">
                            {{ $factura->sucursal->nombre }}
                        </span>
                    </div>
                </div>

                <div class="col-md">
                    <label class="fw-bold">Vendedor</label>
                    <div>
                        {{ $factura->usuarioCreador->nombres." ".$factura->usuarioCreador->ap_paterno." ".$factura->usuarioCreador->ap_materno }}
                    </div>
                </div>

                <div class="col-md">
                    <label class="fw-bold">Cliente</label>
                    <div>
                        {{ $factura->cliente->nombres." ".$factura->cliente->ap_paterno."
                        ".$factura->cliente->ap_materno }}
                    </div>
                </div>

                <div class="col-md">
                    <label class="fw-bold">Total Venta</label>
                    <div class="fw-bold text-primary fs-5">
                        Bs {{ number_format($factura->total, 2) }}
                    </div>
                </div>

            </div>

        </div>
    </div>

    {{-- DETALLES DE LA FACTURA --}}
    <div class="card border">

        <div class="card-header bg-light-success">
            <h4 class="card-title mb-0">
                <i class="fa fa-boxes me-2"></i>
                Productos vendidos
            </h4>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-row-bordered table-hover align-middle">

                    <thead class="bg-light">
                        <tr class="fw-bold text-gray-700">
                            <th>#</th>
                            <th>Producto</th>
                            <th>Número de serie</th>
                            <th class="text-center">Cantidad</th>
                            <th class="text-end">Precio unitario</th>
                            <th class="text-end">Subtotal</th>
                            <th class="text-center">Estado</th>
                            <th class="text-center">Acción</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($detalles as $detalle)

                        <tr>

                            <td>{{ $loop->iteration }}</td>

                            <td>
                                <div class="fw-bold text-gray-800">
                                    {{ $detalle->producto->nombre ?? 'Sin descripción' }}
                                </div>
                            </td>

                            <td>
                                <span class="badge badge-light-info">
                                    {{ $detalle->numero_serie ?? 'Sin serie' }}
                                </span>
                            </td>

                            <td class="text-center">
                                {{ $detalle->cantidad }}
                            </td>

                            <td class="text-end">
                                Bs {{ number_format($detalle->precio, 2) }}
                            </td>

                            <td class="text-end fw-bold">
                                Bs {{ number_format($detalle->subtotal, 2) }}
                            </td>

                            <td class="text-center">
                                <span class="badge badge-light-success">
                                    {{ $detalle->estado ?? 'N/A' }}
                                </span>
                            </td>

                            <td class="text-center">
                                @if ($detalle->numero_serie)
                                    <button type="button" class="btn btn-sm btn-light-warning"
                                        onclick="recuperarProductoSerie({{ $detalle->id }})">
                                        <i class="fa fa-exchange-alt"></i>
                                        Cambiar
                                    </button>
                                @endif
                            </td>

                        </tr>

                        @empty

                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                No existen productos registrados en esta venta.
                            </td>
                        </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>
    </div>

</div>
