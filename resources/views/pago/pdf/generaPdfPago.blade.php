<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Lista de Pagos</title>
    <style>
        @page {
            margin: 0cm 0cm;
            font-family: Arial;
        }

        body {
            margin: 3cm 1cm 1cm;
        }

        header {
            position        : fixed;
            top             : 1cm;
            left            : 1cm;
            right           : 1cm;
            height          : 2cm;
            background-color: #ffffff;
            color           : black;
            text-align      : center;
            line-height     : 50px;
        }

        footer {
            position        : fixed;
            bottom          : 0cm;
            left            : 1cm;
            right           : 1cm;
            height          : 2cm;
            background-color: #fff;
            color           : black;
            text-align      : center;
            line-height     : 35px;
        }

        .bordes {
            /* border: #24486C 1px solid; */
            border: 1px solid;
            border-collapse: collapse;
        }

        table.celdas {
            width: 100%;
            background-color: #fff;
            /* border: 1px solid; */
            border-collapse: collapse;
        }

        .celdas th {
            height: 10px;
            background-color: #E0E0E0;
            /* color: #fff; */
        }

        .celdas td {
            height: 12px;
        }

        .celdas th, .celdas td {
            border    : 1px solid black;
            padding   : 2px;
            text-align: center;
        }

        .celdabg {
            /* background-color: #E1ECF4; */
            background-color: #ffffff;
        }

    </style>
</head>
<body>
    <header>
        <table style="width:100%">
            <tr>
                <td style="text-align:center; font-family: 'Times New Roman', Times, serif; font-size:20px; line-height:100%">
                    <strong>{{ config('app.name') }}</strong>
                </td>
            </tr>
            <tr>
                <td style="text-align:center; font-family: 'Times New Roman', Times, serif; font-size:12px; line-height:100%">
                    <strong>PARTE DIARIO DE CAJA</strong>
                </td>
            </tr>
            <tr>
                <td style="text-align:center; font-family: 'Times New Roman', Times, serif; font-size:15px; line-height:100%">
                    <strong>{{ date('d/m/Y H:i:s') }}</strong>
                </td>
            </tr>
        </table>
        <hr>
    </header>
    <main>
        <table cellpadding="1" class="celdas" style="font-family: 'Times New Roman', Times, serif; font-size:10px; text-align:center">
            <thead>
                <tr><th rowspan="2">Comprobante</th><th rowspan="2">Fecha</th><th rowspan="2">Sucursal</th><th rowspan="2">Usuario</th>
                    <th rowspan="2">Concepto</th><th rowspan="2">Medio</th><th colspan="3">Efectivo</th><th colspan="3">Banco / Tarjeta</th></tr>
                <tr><th>Ingreso</th><th>Egreso</th><th>Saldo</th><th>Ingreso</th><th>Egreso</th><th>Saldo</th></tr>
            </thead>
            <tbody>
            @php
                $saldos = [];
                $totales = [0, 0, 0, 0];
            @endphp
            @foreach ($pagos as $pago)
                @php
                    $efectivo = $pago->tipo_pago === 'EFECTIVO';
                    $entrada = $pago->estado === 'INGRESO' ? $pago->monto : 0;
                    $salida = $pago->estado === 'SALIDA' ? $pago->monto : 0;
                    $llave = $pago->caja_id ?: 'sin-caja-' . $pago->punto_venta_id;
                    $saldos[$llave] ??= [0, 0];
                    $saldos[$llave][$efectivo ? 0 : 1] += $entrada - $salida;
                    $totales[$efectivo ? 0 : 2] += $entrada;
                    $totales[$efectivo ? 1 : 3] += $salida;
                @endphp
                <tr>
                    <td>#{{ $pago->id }} @if ($pago->factura) · Venta {{ $pago->factura->numero_factura ?? $pago->factura->numero_recibo }} @endif</td>
                    <td>{{ $pago->fecha }}</td><td>{{ $pago->puntoVenta?->sucursal?->nombre }}</td><td>{{ $pago->usuario?->name }}</td>
                    <td>{{ $pago->descripcion }}</td><td>{{ $pago->tipo_pago }}</td>
                    <td>{{ number_format($efectivo ? $entrada : 0, 2) }}</td><td>{{ number_format($efectivo ? $salida : 0, 2) }}</td><td>{{ number_format($saldos[$llave][0], 2) }}</td>
                    <td>{{ number_format(!$efectivo ? $entrada : 0, 2) }}</td><td>{{ number_format(!$efectivo ? $salida : 0, 2) }}</td><td>{{ number_format($saldos[$llave][1], 2) }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr><th colspan="6">{{ $pagos->count() }} movimientos</th>
                    <th>{{ number_format($totales[0], 2) }}</th><th>{{ number_format($totales[1], 2) }}</th><th>{{ number_format($totales[0] - $totales[1], 2) }}</th>
                    <th>{{ number_format($totales[2], 2) }}</th><th>{{ number_format($totales[3], 2) }}</th><th>{{ number_format($totales[2] - $totales[3], 2) }}</th></tr>
            </tfoot>
        </table>
    </main>
</body>
</html>
