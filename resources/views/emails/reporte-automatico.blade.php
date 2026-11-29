<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Reporte Automático</title>
    <style>
        body { font-family: Arial, sans-serif; }
        .header { text-align: center; margin-bottom: 30px; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { border: 1px solid #ddd; padding: 8px; }
        .table th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <div class="header">
        <h1>REPORTE DE INGRESO Y SALIDA</h1>
        <p>Generado el: {{ $fecha }}</p><br>
        <p>Rango de fechas: {{ $datos['reporte_pagos']['fecha_ini'] }} - {{ $datos['reporte_pagos']['fecha_fin'] }}</p>
    </div>

    @php
        $sucursales = $datos['reporte_pagos']['sucursales'];
        $fechaIni   = $datos['reporte_pagos']['fecha_ini'];
        $fechaFin   = $datos['reporte_pagos']['fecha_fin'];


    @endphp

    @foreach ($sucursales  as $sucursal)
        @php
            // $pagos = App\Models\Pago::pagosEfectuados($sucursal->id, $fechaIni, $fechaFin)->get();
            $pagos = App\Models\Pago::pagosEfectuados($sucursal->id, $fechaIni, $fechaFin);

            $montoAperturaCaja  = 0;
            $montoEfectivo      = 0;
            $montoTramsferencia = 0;
            $montoQr            = 0;
        @endphp
        <h3>{{ $sucursal->nombre }}</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>TIPO MOVIMIENTO</th>
                    <th>TIPO</th>
                    <th>FECHA</th>
                    <th>MONTO</th>
                    <th>USUARIO</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pagos as $pago)
                @php

                    if($pago->apertura_caja == "Si" )
                        $montoAperturaCaja = $montoAperturaCaja + $pago->monto;

                    if($pago->tipo_pago == "EFECTIVO" && $pago->apertura_caja == "No")
                        $montoEfectivo = $montoEfectivo + $pago->monto;

                    if($pago->tipo_pago == "TRANSFERENCIA" )
                        $montoTramsferencia = $montoTramsferencia + $pago->monto;

                    if($pago->tipo_pago == "QR" )
                        $montoQr = $montoQr + $pago->monto;

                @endphp
                <tr>
                    <td>{{ $pago->estado }}</td>
                    <td>{{ $pago->tipo_pago }}</td>
                    <td>{{ $pago->fecha }}</td>
                    <td>{{ $pago->monto }}</td>
                    <td>{{ $pago->usuario->nombre." ".$pago->usuario->ap_paterno." ".$pago->usuario->ap_materno }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th>APERTURA CAJA</th>
                    <th>EFECTIVO</th>
                    <th>TRANSFERENCIA</th>
                    <th>QR</th>
                    <th>TOTAL</th>
                </tr>
                <tr>
                    <td>{{ $montoAperturaCaja }}</td>
                    <td>{{ $montoEfectivo }}</td>
                    <td>{{ $montoTramsferencia }}</td>
                    <td>{{ $montoQr }}</td>
                    <td>{{ $montoEfectivo + $montoTramsferencia + $montoQr }}</td>
                </tr>
            </tfoot>
        </table>
    @endforeach



    <div style="margin-top: 30px; text-align: center;">
        <p>Este reporte fue generado automáticamente.</p>
    </div>
</body>
</html>
