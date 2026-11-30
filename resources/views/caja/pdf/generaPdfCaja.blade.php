<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cierre y arqueo de caja</title>
    <style>
        @page { margin: 30px 42px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; }
        h1 { margin: 0; font-size: 13px; text-align: center; }
        h2 { font-size: 11px; margin: 12px 0 3px; text-align: center; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 2px 4px; }
        .detalle th { text-align: right; }
        .detalle th:first-child, .detalle td:first-child { text-align: left; width: 48%; }
        .detalle td, .derecha { text-align: right; }
        .totales { border-top: 1px solid #111; font-weight: bold; }
        .cortes { width: 48%; margin: 0 auto; text-align: right; }
        .cortes td, .cortes thead th { border-left: 1px solid #111; border-right: 1px solid #111; }
        .cortes thead { border-top: 1px solid #111; border-bottom: 1px solid #111; }
        .resumen { width: 55%; margin: 14px 0 0 10%; }
        .firmas { margin-top: 25px; text-align: center; }
        .firmas td { width: 50%; }
        .linea-firma { display: block; border-top: 1px solid #111; margin: 0 27px; padding-top: 4px; }
    </style>
</head>
<body>
@forelse ($arqueos as ['caja' => $caja, 'resumenArqueo' => $resumenArqueo])
    @if (!$loop->first)
        <div style="page-break-before: always"></div>
    @endif
    @php
        $sucursal = $caja->puntoVenta?->sucursal?->nombre;
        $responsable = $caja->usuario?->name;
        $cierre = \Carbon\Carbon::parse($caja->fecha_cierre);
        $efectivo = $resumenArqueo['medios']['EFECTIVO'];
        $banco = collect($resumenArqueo['medios'])->except('EFECTIVO');
        $saldoBanco = $banco->sum('ingreso') - $banco->sum('egreso');
        $totalContado = (float) $caja->monto_cierre;
        $diferencia = (float) $caja->saldo;
        $efectivoEsperado = $caja->arqueo !== null ? $totalContado - $diferencia : $resumenArqueo['efectivo_esperado'];
        $formato = fn ($importe) => number_format((float) $importe, 2);
    @endphp
    <h1>CIERRE DE CAJA - {{ $sucursal }} - {{ $responsable }}</h1>
    <div style="text-align: center">Al {{ $cierre->format('d-m-Y') }} · Turno N.º {{ $caja->id }}</div>
    <div class="derecha" style="margin-bottom: 8px">Fecha {{ $cierre->format('d-m-Y') }} · Hrs {{ $cierre->format('H:i:s') }}</div>

    <table class="detalle">
        <thead><tr><th>EFECTIVO</th><th>Ingreso Bs</th><th>Egreso Bs</th><th>Saldo efectivo</th></tr></thead>
        <tbody>
            <tr><td>Saldo inicial</td><td></td><td></td><td>{{ $formato($resumenArqueo['fondo']) }}</td></tr>
            <tr><td>Cobros de ventas en efectivo</td><td>{{ $formato($resumenArqueo['cobros_efectivo']) }}</td><td></td><td></td></tr>
            <tr><td>Otros ingresos en efectivo</td><td>{{ $formato($efectivo['ingreso'] - $resumenArqueo['cobros_efectivo']) }}</td><td></td><td></td></tr>
            <tr><td>Salidas en efectivo</td><td></td><td>{{ $formato($efectivo['egreso']) }}</td><td></td></tr>
            <tr class="totales"><td>Totales</td><td>{{ $formato($efectivo['ingreso']) }}</td><td>{{ $formato($efectivo['egreso']) }}</td><td>{{ $formato($efectivoEsperado) }}</td></tr>
        </tbody>
    </table>

    <table class="detalle" style="margin-top: 10px">
        <thead><tr><th>BANCO - TARJETA</th><th>Ingreso Bs</th><th>Egreso Bs</th><th>Saldo banco-tarjeta</th></tr></thead>
        <tbody>
            @foreach (['QR' => 'QR', 'TRANSFERENCIA' => 'Transferencia', 'TARJETA' => 'Tarjeta'] as $medio => $nombre)
                <tr>
                    <td>{{ $nombre }}</td><td>{{ $formato($banco[$medio]['ingreso']) }}</td>
                    <td>{{ $formato($banco[$medio]['egreso']) }}</td><td></td>
                </tr>
            @endforeach
            <tr class="totales"><td>Totales</td><td>{{ $formato($banco->sum('ingreso')) }}</td><td>{{ $formato($banco->sum('egreso')) }}</td><td>{{ $formato($saldoBanco) }}</td></tr>
        </tbody>
    </table>

    <h2>Arqueo de caja - {{ $sucursal }}</h2>
    <table class="cortes">
        <thead>
            <tr><th colspan="3" style="text-align: center">BOLIVIANOS</th></tr>
            <tr><th>CORTES</th><th>CANTIDAD</th><th>IMPORTE</th></tr>
        </thead>
        <tbody>
            @forelse ($caja->arqueo ?? [] as $corte => $cantidad)
                <tr><td>{{ $corte / 100 }}</td><td>{{ $cantidad }}</td><td>{{ $formato($corte * $cantidad / 100) }}</td></tr>
            @empty
                <tr><td colspan="3" style="text-align: center">Sin conteo por cortes registrado.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr class="totales"><th>Total</th><td></td><td>{{ $formato($totalContado) }}</td></tr></tfoot>
    </table>
    <table class="resumen">
        <tr><td>Total arqueo</td><td>Bs</td><td class="derecha">{{ $formato($totalContado) }}</td></tr>
        <tr><td>Total efectivo esperado</td><td>Bs</td><td class="derecha">{{ $formato($efectivoEsperado) }}</td></tr>
        <tr><td>Total banco</td><td>Bs</td><td class="derecha">{{ $formato($saldoBanco) }}</td></tr>
        <tr><td>Fondo de cambio</td><td>Bs</td><td class="derecha">{{ $formato($resumenArqueo['fondo']) }}</td></tr>
        <tr><td>Monto a depositar al banco</td><td>Bs</td><td class="derecha">{{ $formato(max(0, $totalContado - $resumenArqueo['fondo'])) }}</td></tr>
        <tr class="totales"><td>Diferencia</td><td>Bs</td><td class="derecha">{{ $formato($diferencia) }}</td></tr>
    </table>
    <p style="margin: 12px 0 2px">Observación: {{ $caja->descripcion_cierre }}</p>
    <div>Impreso: {{ now()->format('d-m-Y, H:i:s') }}</div>
    <table class="firmas"><tr>
        <td><span class="linea-firma">Encargado de caja: {{ $responsable }}</span></td>
        <td><span class="linea-firma">Gerencia Comercial</span></td>
    </tr></table>
@empty
    <h1>CIERRE Y ARQUEO DE CAJA</h1>
    <p style="text-align: center">No hay turnos cerrados para los filtros seleccionados.</p>
@endforelse
</body>
</html>
