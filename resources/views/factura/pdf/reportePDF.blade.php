<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Lista de Facturas</title>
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
                    <strong>LISTA DE EMISION DE VENTAS</strong>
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
                <th>VENDEDOR</th>
                <th>DETALLE</th>
                <th>PROVEEDOR</th>
                <th>FECHA</th>
                <th>ESTADO</th>
                <th>MONTO</th>
            </tr>
            @php
                $totalVenta = 0;
            @endphp
            @foreach ( $facturas as $fac)
                @php
                    $totalVenta  = $totalVenta + $fac->total;
                @endphp
                <tr>
                    <td>
                        @if ($fac->facturador == "Si")
                            @if ($fac->uso_cafc == "Si")
                                <span class="text-primary">N° Cafc: </span>{{ $fac->numero_cafc }}
                            @else
                                {{ $fac->numero_factura }}
                            @endif
                        @else
                            {{ $fac->numero_recibo }}
                        @endif
                    </td>
                    <td>{{ $fac->sucursal->nombre }}</td>
                    <td>{{ $fac->vendedor?->nombres." ".$fac->vendedor?->ap_paterno." ".$fac->vendedor?->ap_materno }}</td>
                    <td>
                        @php
                            $agrupados = $fac->detallesAgrupados;
                            foreach ($agrupados as $key => $agrupado) {
                                echo (int) $agrupado['cantidad']." x ".$agrupado['nombre']." | ";
                            }
                        @endphp
                    </td>
                    <td>
                        @php
                            $proveedores = $fac->detalles
                            ->pluck('producto.proveedor')
                            ->filter()
                            ->unique('id')
                            ->values();
                        @endphp
                        @if($proveedores->isNotEmpty())
                            {{-- <ul class="list-unstyled mb-0"> --}}
                                @foreach($proveedores as $proveedor)
                                {{-- <li class="mb-1"> --}}
                                    {{-- <i class="fas fa-check-circle text-success me-1"></i> --}}
                                    {{ $proveedor->nombre }}
                                {{-- </li> --}}
                                @endforeach
                            {{-- </ul> --}}
                        @else
                            <span class="text-muted">Sin proveedores</span>
                        @endif
                    </td>
                    <td>{{ $fac->fecha }}</td>
                    <td>
                        @if (!is_null($fac->estado))
                            {{ $fac->estado }}
                        @else
                            Vigente
                        @endif
                    </td>
                    <td>{{ number_format($fac->total,2) }}</td>
                </tr>
            @endforeach
            <tr>
                <th colspan="7">TOTAL VENTA</th>
                <th>{{ number_format($totalVenta, 2) }}</th>
            </tr>
        </table>
    </main>
</body>
</html>
