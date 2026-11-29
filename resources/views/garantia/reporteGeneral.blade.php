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
            TOTAL GARANTIAS
        </h2>
        @if (isset($fecha_ini) && isset($fecha_fin))
            <p style="margin: 2pt 0; font-size: 12pt;">Desde {{ Carbon::parse($fecha_ini)->format('d-m-Y') }} hasta {{ Carbon::parse($fecha_fin)->format('d-m-Y') }}</p>
        @endif
    </div>
</div>
<table>
    <thead>
        <tr>
            <th></th>
            <th colspan="2">Datos Venta</th>
            <th colspan="3">Datos Solicitudes</th>
        </tr>
        <tr>
            <th>Fecha</th>
            <th>Fecha</th>
            <th>Venta</th>
            <th>Estado</th>
            <th>Producto</th>
            <th>Nro Serie</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($garantias as $ga)
            @php
                $solicitudes = $ga->solicitudes;
                $rowspan = count($solicitudes) > 0 ? count($solicitudes) : 1;
                $fac = $ga->factura;
            @endphp

            {{-- Iterar sobre las solicitudes --}}
            @foreach ($solicitudes as $index => $solicitud)
                <tr>
                    {{-- Celdas de la Garantía (solo en la primera fila) --}}
                    @if ($index === 0)
                        <td rowspan="{{ $rowspan }}">
                            {{ Carbon::parse($ga->fecha_recepcion)->format('d/m/Y') }}
                        </td>
                        @if ($fac)
                            <td rowspan="{{ $rowspan }}">
                                {{ Carbon::parse($fac->fecha)->format('d/m/Y') }}
                            </td>
                            <td rowspan="{{ $rowspan }}">
                                {{ $fac->facturado == 'Si' ? 'Fac. N '.$fac->numero_factura : 'Rec. N '.$fac->numero_recibo }}
                            </td>
                        @else
                            <td rowspan="{{ $rowspan }}">N/A</td>
                            <td rowspan="{{ $rowspan }}">N/A</td>
                        @endif
                    @endif
                    
                    {{-- Celdas de la Solicitud (en cada fila) --}}
                    <td>{{ $solicitud->estado_solicitud }}</td>
                    <td>{{ optional($solicitud->producto)->nombre }}</td> 
                    <td>{{ optional($solicitud->producto)->numero_serie }}</td>
                </tr>
            @endforeach

            {{-- Caso especial: Garantía sin Solicitudes --}}
            @if ($rowspan === 1 && $solicitudes->isEmpty())
                <tr>
                    <td>{{ Carbon::parse($ga->fecha_recepcion)->format('d/m/Y') }}</td>
                    @if ($fac)
                        <td>{{ Carbon::parse($fac->fecha)->format('d/m/Y') }}</td>
                        <td>{{ $fac->facturado == 'Si' ? 'Fac. N '.$fac->numero_factura : 'Rec. N '.$fac->numero_recibo }}</td>
                    @else
                        <td>N/A</td>
                        <td>N/A</td>
                    @endif
                    <td>N/A</td> 
                    <td>N/A</td> 
                    <td>0</td> 
                </tr>
            @endif
        @endforeach
    </tbody>
</table>