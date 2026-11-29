<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Lista de Cajas</title>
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
                    <strong>LISTA DE CAJAS</strong>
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
                <th>SUCURSAL</th>
                <th>USUARIO</th>
                <th>DESCRIPCION</th>
                <th>FECHA APERTURA</th>
                <th>MONTO APERTURA</th>
                <th>FECHA CIERRE</th>
                <th>MONTO CIERRE</th>
                <th>TOTAL VENTA</th>
                <th>TOTAL CONTADO</th>
                <th>OTRO INGRESO</th>
                <th>QR</th>
                <th>TRANSFERENCIA</th>
                <th>TOTAL SALIDA</th>
                <th>SALDO</th>
                <th>ESTADO</th>
            </tr>
            @php
                $totalVenta = 0;
            @endphp
            @foreach ( $cajas as $key => $caja)
                {{-- @php
                    $totalVenta  = $totalVenta + $pago->monto;
                @endphp --}}
                <tr>
                    <td>{{ $caja->puntoVenta->sucursal->nombre }}</td>
                    <td>{{ $caja->usuario->name }}</td>
                    <td>{{ $caja->descripcion }}</td>
                    <td>{{ $caja->fecha_apertura }}</td>
                    <td>{{ $caja->monto_apertura }}</td>
                    <td>{{ $caja->fecha_cierre }}</td>
                    <td>{{ $caja->monto_cierre }}</td>
                    <td>{{ $caja->total_venta }}</td>
                    <td>{{ $caja->venta_contado }}</td>
                    <td>{{ $caja->otro_ingreso }}</td>
                    <td>{{ $caja->total_qr }}</td>
                    <td>{{ $caja->total_transferencia }}</td>
                    <td>{{ $caja->total_salida }}</td>
                    <td>{{ $caja->saldo }}</td>
                    <td>{{ $caja->estado }}</td>
                </tr>
            @endforeach
            {{-- <tr>
                <th colspan="6">TOTAL VENTA</th>
                <th>{{ number_format($totalVenta, 2) }}</th>
            </tr> --}}
        </table>
        @foreach ($cajas as $caja)
            @if ($caja->arqueo)
                <h3>Arqueo {{ $caja->id }} · {{ $caja->puntoVenta?->sucursal?->nombre }}</h3>
                <p>Responsable {{ $caja->usuario?->name }} ? Cierre {{ $caja->fecha_cierre }}</p>
                <table class="celdas">
                    <tr><th>Corte Bs</th><th>Cantidad</th><th>Importe Bs</th></tr>
                    @foreach ($caja->arqueo as $corte => $cantidad)
                        <tr><td>{{ number_format($corte / 100, 2) }}</td><td>{{ $cantidad }}</td><td>{{ number_format($corte * $cantidad / 100, 2) }}</td></tr>
                    @endforeach
                    <tr><th colspan="2">Total contado</th><td>{{ $caja->monto_cierre }}</td></tr>
                    <tr><th colspan="2">Efectivo esperado</th><td>{{ number_format($caja->monto_cierre - $caja->saldo, 2) }}</td></tr>
                    <tr><th colspan="2">Diferencia</th><td>{{ $caja->saldo }}</td></tr>
                </table>
                <p>Fondo de apertura Bs {{ $caja->monto_apertura }} ? QR/Banco Bs {{ number_format($caja->total_qr + $caja->total_transferencia, 2) }}</p>
                <p>{{ $caja->descripcion_cierre }}</p>
                <p>____________________ Responsable &nbsp;&nbsp; ____________________ Administración</p>
            @endif
        @endforeach
    </main>
</body>
</html>
