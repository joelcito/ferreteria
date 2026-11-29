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
                    <strong>IMPORTADORA CLICK</strong>
                </td>
            </tr>
            <tr>
                <td style="text-align:center; font-family: 'Times New Roman', Times, serif; font-size:12px; line-height:100%">
                    <strong>LISTA DE PAGOS</strong>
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
            <tr>
                <th>N°</th>
                <th>SUCURSAL</th>
                <th>FECHA</th>
                <th>DESCRIPCION</th>
                <th>TIPO</th>
                <th>FAC</th>
                <th>MONTO</th>
                <th>MONTO</th>
                <th>ESTADO</th>
                <th>USUARIO</th>
                <th>VIGENCIA</th>
            </tr>
            @php
                $totalVenta = 0;
            @endphp
            @foreach ( $pagos as $key => $pago)
                @php
                    $totalVenta  = $totalVenta + $pago->monto;
                @endphp
                <tr>
                    <td>{{ ($key + 1) }}</td>
                    <td>{{ $pago->puntoVenta->sucursal->nombre }}</td>
                    <td>{{ $pago->fecha }}</td>
                    <td>{{ $pago->descripcion }}</td>
                    <td>{{ $pago->tipo_pago }}</td>
                    <td>{{ $pago->factura ? ($pago->factura->facturado == "Si" ? $pago->factura->numero_factura : $pago->factura->numero_recibo) : "" }}</td>
                    @php
                        if($pago->estado === 'INGRESO')
                            $m = ($pago->tipo_pago === 'EFECTIVO') ?$pago->monto : 0;
                        elseif($pago->estado === 'SALIDA')
                            $m = ($pago->tipo_pago === 'EFECTIVO') ?$pago->monto : 0;
                    @endphp
                    <td>{{ $m }}</td>
                    @php
                        if($pago->estado === 'INGRESO')
                            $m1 = ($pago->tipo_pago === 'TRANSFERENCIA' || $pago->tipo_pago === 'QR') ?$pago->monto : 0;
                        elseif($pago->estado === 'SALIDA')
                            $m1 = ($pago->tipo_pago === 'TRANSFERENCIA' || $pago->tipo_pago === 'QR') ?$pago->monto : 0;
                    @endphp
                    <td>{{ $m1 }}</td>
                    <td>{{ $pago->estado }}</td>
                    <td>{{ $pago->usuario->name }}</td>
                    <td>{{ is_null($pago->fecha_anulacion) ? 'Vigente' : 'Anulado'  }}</td>
                </tr>
            @endforeach
            {{-- <tr>
                <th colspan="6">TOTAL VENTA</th>
                <th>{{ number_format($totalVenta, 2) }}</th>
            </tr> --}}
        </table>
    </main>
</body>
</html>
