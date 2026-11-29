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
    <!-- Logo a la izquierda -->
    <div style="position: absolute; top: 0; left: 0;">
        <img src="{{ $base64 }}" alt="Logo" width="90">
    </div>

    <!-- Texto completamente centrado -->
    <div style="text-align: center;">
        <h2 style="margin: 0; font-size: 13pt;">
            TOTAL INVENTARIOS A DETALLE POR SUCURSAL
        </h2>
        <p style="margin: 2pt 0; font-size: 12pt;">Desde {{ Carbon::parse($fecha_ini)->format('d-m-Y') }} hasta {{ Carbon::parse($fecha_fin)->format('d-m-Y') }}</p>
        <p style="margin: 2pt 0; font-size: 12pt;"><strong>Sucursal:</strong> {{ $sucursal->nombre }}</p>
    </div>
</div>

<div class="section-title">Producto: {{ $producto->nombre }}</div>
{{-- <p style="margin: 1pt 0;">Cantidad por {{ $resultado['unidad'] }}</p> --}}

<table>
    <thead>
        <tr>
            <th>Fecha</th>
            <th>Cant. Inicio</th>
            <th>Cant. Ingreso</th>
            <th>Cant. Salida</th>
            <th>Detalle</th>
            <th>Cant. Detalle</th>
            <th>Cant. Saldo</th>
        </tr>
    </thead>
    <tbody>
    @foreach($resultado['movimientos'] as $mov)
        <tr>
            <td>{{ Carbon::parse($mov['fecha'])->format('d-m-Y') }}</td>
            <td>{{ $mov['cantidad_inicio'] }}</td>
            <td>{{ $mov['cantidad_ingreso'] }}</td>
            <td>{{ $mov['cantidad_salida'] }}</td>
            <td>
                @foreach($mov['detalles'] as $detalle)
                    <div>{{ $detalle['detalle'] }}</div>
                @endforeach
            </td>
            <td>
                @foreach($mov['detalles'] as $detalle)
                    <div>{{ $detalle['cantidad'] }}</div>
                @endforeach
            </td>
            <td>{{ $mov['cantidad_saldo'] }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
