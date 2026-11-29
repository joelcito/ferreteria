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
        padding: 2px;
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
            TOTAL INGRESOS POR SUCURSAL
        </h2>
        <p style="margin: 2pt 0; font-size: 12pt;">Desde {{ Carbon::parse($fecha_ini)->format('d-m-Y') }} hasta {{ Carbon::parse($fecha_fin)->format('d-m-Y') }}</p>
        <p style="margin: 2pt 0; font-size: 12pt;"><strong>Sucursal:</strong> {{ $sucursal->nombre }}</p>
    </div>
</div>
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Fecha</th>
            <th>N. Recibo</th>
            <th>Ingreso</th>
        </tr>
    </thead>
    <tbody>
        @php
            $totalPagos = 0;
        @endphp
        @foreach ($pagos as $nro=>$pago)
            @php
                $totalPagos = $totalPagos + $pago->monto;
            @endphp
            <tr>
                <td>{{ $nro+1 }}</td>
                <td>{{ Carbon::parse($pago->fecha)->format('d-m-Y') }}</td>
                <td>{{ optional($pago->factura)->numero_recibo }}</td>
                <td>{{ $pago->monto }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr class="fw-bold fs-6">
            <td colspan="3"><strong>TOTAL PAGOS</strong></td>
            <td>{{ number_format($totalPagos, 2) }}</td>
        </tr>
    </tfoot>
</table>
