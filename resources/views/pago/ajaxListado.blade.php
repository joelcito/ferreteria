<div @if ($enPantalla) class="table-responsive" @endif>
    <table class="{{ $enPantalla ? 'table table-sm table-bordered table-striped align-middle mb-0' : 'celdas' }}">
        <thead @if ($enPantalla) class="table-light text-center" @endif>
            <tr>
                <th rowspan="2">Comprobante</th><th rowspan="2">Fecha</th><th rowspan="2">Sucursal</th>
                <th rowspan="2">Usuario</th><th rowspan="2">Concepto</th><th rowspan="2">Medio</th>
                <th colspan="3">Efectivo</th><th colspan="3">Banco / Tarjeta</th>
                @if ($enPantalla)<th rowspan="2">Acciones</th>@endif
            </tr>
            <tr><th>Ingreso Bs</th><th>Egreso Bs</th><th>Saldo Bs</th><th>Ingreso Bs</th><th>Egreso Bs</th><th>Saldo Bs</th></tr>
        </thead>
        <tbody>
            @php
                $saldoEfectivo = (float) $saldoAnterior->efectivo;
                $saldoBanco = (float) $saldoAnterior->banco;
                $ingresoEfectivo = $egresoEfectivo = $ingresoBanco = $egresoBanco = 0;
                $vigentes = 0;
            @endphp
            <tr @if ($enPantalla) class="table-light" @endif>
                <th colspan="6" scope="row">Saldo a fecha {{ $fechaSaldoAnterior }}</th>
                <td>0.00</td><td>0.00</td><td>{{ number_format($saldoEfectivo, 2) }}</td>
                <td>0.00</td><td>0.00</td><td>{{ number_format($saldoBanco, 2) }}</td>
                @if ($enPantalla)<td></td>@endif
            </tr>
            @forelse ($pagos as $pago)
                @php
                    $vigente = $pago->fecha_anulacion === null;
                    $vigentes += (int) $vigente;
                    $efectivo = $pago->tipo_pago === 'EFECTIVO';
                    $entrada = $vigente && $pago->estado === 'INGRESO' ? $pago->monto : 0;
                    $salida = $vigente && $pago->estado === 'SALIDA' ? $pago->monto : 0;
                    if ($efectivo) {
                        $ingresoEfectivo += $entrada;
                        $egresoEfectivo += $salida;
                        $saldoEfectivo += $entrada - $salida;
                    } else {
                        $ingresoBanco += $entrada;
                        $egresoBanco += $salida;
                        $saldoBanco += $entrada - $salida;
                    }
                @endphp
                <tr>
                    <td>#{{ $pago->id }} @if ($pago->factura) · Venta {{ $pago->factura->numero_factura ?? $pago->factura->numero_recibo }} @endif</td>
                    <td class="text-nowrap">{{ \Carbon\Carbon::parse($pago->fecha)->format('d/m/Y H:i') }}</td>
                    <td>{{ $pago->puntoVenta?->sucursal?->nombre }}</td><td>{{ $pago->usuario?->name }}</td>
                    <td>{{ $pago->descripcion }} @unless ($vigente)<span class="badge badge-light-danger">Anulado</span>@endunless</td>
                    <td>{{ $pago->tipo_pago }}</td>
                    <td class="text-end">{{ number_format($efectivo ? $entrada : 0, 2) }}</td>
                    <td class="text-end">{{ number_format($efectivo ? $salida : 0, 2) }}</td>
                    <td class="text-end">{{ number_format($saldoEfectivo, 2) }}</td>
                    <td class="text-end">{{ number_format(!$efectivo ? $entrada : 0, 2) }}</td>
                    <td class="text-end">{{ number_format(!$efectivo ? $salida : 0, 2) }}</td>
                    <td class="text-end">{{ number_format($saldoBanco, 2) }}</td>
                    @if ($enPantalla)
                        <td class="text-nowrap">
                            @if (auth()->user()->rol_id == 1 && $vigente && $pago->factura_id === null && $pago->apertura_caja !== 'Si' && $pago->caja?->estado === 'Abierta' && \Carbon\Carbon::parse($pago->fecha)->isToday())
                                @if ($pago->usuario_modificador_id)
                                    <button type="button" class="btn btn-icon btn-sm btn-light-info" title="Ver modificaciones" onclick='verModificaciones(@json($pago))'><i class="fa fa-eye"></i></button>
                                @endif
                                <button type="button" class="btn btn-icon btn-sm btn-light-warning" title="Editar" onclick='editarPago(@json($pago))'><i class="fa fa-edit"></i></button>
                                <button type="button" class="btn btn-icon btn-sm btn-light-danger" title="Anular" onclick='eliminarPago(@json($pago))'><i class="fa fa-trash"></i></button>
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $enPantalla ? 13 : 12 }}" class="text-center text-muted">No hay movimientos en este período.</td></tr>
            @endforelse
        </tbody>
        <tfoot @if ($enPantalla) class="table-light fw-bold" @endif>
            <tr>
                <th colspan="6" scope="row">{{ $vigentes }} movimientos vigentes</th>
                <th class="text-end">{{ number_format($ingresoEfectivo, 2) }}</th>
                <th class="text-end">{{ number_format($egresoEfectivo, 2) }}</th>
                <th class="text-end">{{ number_format($saldoEfectivo, 2) }}</th>
                <th class="text-end">{{ number_format($ingresoBanco, 2) }}</th>
                <th class="text-end">{{ number_format($egresoBanco, 2) }}</th>
                <th class="text-end">{{ number_format($saldoBanco, 2) }}</th>
                @if ($enPantalla)<td></td>@endif
            </tr>
        </tfoot>
    </table>
</div>
