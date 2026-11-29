@php
    use Carbon\Carbon;

    $path = public_path('assets/img/Logo_Click_Transparente.png');
    $type = pathinfo($path, PATHINFO_EXTENSION);
    $data = file_get_contents($path);
    $base64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
@endphp

<style>
    body {
        font-family: DejaVu Sans, sans-serif;
        font-size: 12px;
        color: #333;
    }

    .section-title {
        font-size: 13pt;
        font-weight: bold;
        margin: 2px 0 1px 0;
        color: #34495e;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 5px;
    }

    thead {
        background-color: #f2f2f2;
    }

    th, td {
        border: 1px solid #ccc;
        padding: 3px;
        text-align: center;
        vertical-align: top;
    }

    th {
        background-color: #ecf0f1;
        font-weight: bold;
    }

    td > div {
        margin-bottom: 3px;
    }
</style>
<div style="position: relative; width: 100%; margin-bottom: 1px; height: 90px;">
    <!-- Logo a la izquierda -->
    <div style="position: absolute; top: 0; left: 0;">
        <img src="{{ $base64 }}" alt="Logo" width="90">
    </div>

    <!-- Texto completamente centrado -->
    <div style="text-align: center;">
        <h2 style="margin: 0; font-size: 13pt;">
            TOTAL RECIBOS POR SUCURSAL
        </h2>
        <p style="margin: 2pt 0; font-size: 12pt;">Desde {{ Carbon::parse($fecha_ini)->format('d-m-Y') }} hasta {{ Carbon::parse($fecha_fin)->format('d-m-Y') }}</p>
        <p style="margin: 2pt 0; font-size: 12pt;"><strong>Sucursal:</strong> {{ $sucursal->nombre }}</p>
    </div>
</div>
<table>
    <thead>
        <tr>
            <th></th>
            <th colspan="2">Datos Cliente</th>
            <th colspan="3">Datos Recibo</th>
            <th colspan="3" rowspan="2">Detalle Pagos</th>
        </tr>
        <tr>
            <th>Fecha</th>
            <th>Cliente</th>
            <th>Cedula</th>
            <th>N. Rec.</th>
            <th>Estado</th>
            <th>Total</th>            
        </tr>
    </thead>
    <tbody>
        @php
            $totalPagos = 0;
            $totalSaldos = 0;
        @endphp
        @foreach ($facturas as $fac)
            @php
                $pagos_sum_monto = $fac->pagos_sum_monto ?? 0.00;
                $totalPagos = $totalPagos + $pagos_sum_monto;
                $totalSaldos = $totalSaldos + $fac->total - $pagos_sum_monto - (float)$fac->descuento_adicional;
                $maxCol = $fac->pagos->count();
                $maxCol = $maxCol > 0 ? $maxCol + 1 : 1;
                $saldo = $fac->total - (float)$fac->descuento_adicional;
            @endphp
            <tr>
                <td rowspan="{{ $maxCol }}">{{ Carbon::parse($fac->fecha)->format('d-m-Y') }}</td>
                <td rowspan="{{ $maxCol }}">{{ optional($fac->cliente)->nombres.' '.optional($fac->cliente)->ap_paterno.' '.optional($fac->cliente)->ap_materno }}</td>
                <td rowspan="{{ $maxCol }}">{{ optional($fac->cliente)->cedula }}</td>
                <td rowspan="{{ $maxCol }}">{{ $fac->numero_factura ?? $fac->numero_recibo }}</td>
                <td rowspan="{{ $maxCol }}">{{ $fac->estado_pago }}</td>
                <td rowspan="{{ $maxCol }}">{{ $fac->total - (float)$fac->descuento_adicional }}</td>
                <th style="background-color: #f2f2f2;">Fecha</th>
                <th style="background-color: #f2f2f2;">Pagado</th>
                <th style="background-color: #f2f2f2;">Saldo</th>
            </tr>
            @foreach ($fac->pagos as $pago)
                @php
                    $saldo = $saldo - $pago->monto;
                @endphp
                <tr>
                    <td>{{ Carbon::parse($pago->fecha)->format('d-m-Y') }}</td>
                    <td>{{ $pago->monto }}</td>
                    <td>{{ $saldo }}</td>
                </tr>
            @endforeach
        @endforeach
    </tbody>
    <tfoot>
        <tr class="fw-bold fs-6">
            <td colspan="6"><strong>TOTAL PAGOS</strong></td>
            <td colspan="3">{{ $totalPagos }}</td>
        </tr>
        <tr class="fw-bold fs-6">
            <td colspan="6"><strong>TOTAL SALDOS</strong></td>
            <td colspan="3">{{ $totalSaldos }}</td>
        </tr>
    </tfoot>
</table>
