@php
    use Carbon\Carbon;


@endphp

@unless ($enPantalla ?? false)
<style>
    body {
        font-family: DejaVu Sans, sans-serif;
        font-size: 12px;
        color: #333;
    }

    .header {
        text-align: center;
        margin-bottom: 20px;
    }

    .header h2 {
        margin: 0;
        font-size: 16pt;
        color: #2c3e50;
    }

    .header p {
        margin: 3px 0;
        font-size: 12pt;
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
    <div>{{ config('app.name') }}</div>

    <!-- Texto completamente centrado -->
    <div style="text-align: center;">
        <h2 style="margin: 0; font-size: 13pt;">
            KARDEX
        </h2>
        <p style="margin: 2pt 0; font-size: 12pt;">{{ $producto->codigo ?? $producto->numero_serie }} · {{ $producto->nombre }} · {{ $producto->unidadMedida?->descripcion }}</p>
    </div>
</div>

@else
    <div class="border rounded p-3 mb-3">
        <strong>{{ $producto->codigo ?? $producto->numero_serie }} · {{ $producto->nombre }}</strong>
        @if ($producto->unidadMedida)
            <span class="text-muted ms-2">{{ $producto->unidadMedida->descripcion }}</span>
        @endif
    </div>
    <div class="table-responsive">
@endunless

<table @if ($enPantalla ?? false) class="table table-striped table-bordered align-middle" @endif>
    <thead>
        <tr>
            <th>Fecha</th>
            <th>Hora</th>
            <th>Sucursal</th>
            <th>Movimiento</th><th>Factura / Venta</th><th>Ingreso</th><th>Egreso</th><th>Saldo</th><th>Observación</th><th>Usuario</th>
        </tr>
    </thead>
    <tbody>
    @foreach ($saldosAnteriores as $anterior)
        <tr @if ($enPantalla ?? false) class="table-light" @endif>
            <td>{{ $fechaSaldoAnterior }}</td><td>—</td><td>{{ $anterior['sucursal'] }}</td>
            <th scope="row" colspan="2">Saldo anterior</th><td>—</td><td>—</td>
            <td><strong>{{ number_format($anterior['saldo'], 2) }}</strong></td><td colspan="2"></td>
        </tr>
    @endforeach
    @forelse($movimientos as $mov)
        <tr>
            <td>{{ Carbon::parse($mov->fecha)->format('d/m/Y') }}</td>
            <td>{{ ($mov->agrupado ?? false) ? '—' : Carbon::parse($mov->fecha)->format('H:i:s') }}</td>
            <td>{{ $mov->sucursal->nombre ?? '' }}</td>
            <td>
                {{ $mov->tipo ?? 'Movimiento' }}
                @if (isset($mov->referencia))
                    <br><small>{{ $mov->referencia }}</small>
                @endif
            </td>
            <td>{{ $mov->factura ?? '—' }}</td>
            <td>{{ $mov->ingreso ?? 0 }}</td><td>{{ $mov->salida ?? 0 }}</td><td>{{ number_format($mov->saldo, 2) }}</td>
            <td>{{ $mov->descripcion }}</td><td>{{ $mov->usuario ?? '—' }}</td>
        </tr>
    @empty
        <tr><td colspan="10" class="text-center">No hay movimientos para los filtros seleccionados.</td></tr>
    @endforelse
    </tbody>
    <tfoot>
        <tr><th colspan="5">Totales del período</th><th>{{ $movimientos->sum('ingreso') }}</th><th>{{ $movimientos->sum('salida') }}</th><td colspan="3"></td></tr>
    </tfoot>
</table>

@if ($enPantalla ?? false)
    </div>
@endif
