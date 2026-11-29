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
            KARDEX
        </h2>
        <p style="margin: 2pt 0; font-size: 12pt;">{{ $producto->numero_serie }} - {{ $producto->nombre }}</p>
    </div>
</div>

<p><strong>Caracteristicas:</strong> {{ $producto->caracteristicas ?? '' }}</p>
<p><strong>Multiuso:</strong> {{ $producto->multiuso ?? '' }}</p>

<table>
    <thead>
        <tr>
            <th>Fecha</th>
            <th>Hora</th>
            <th>Sucursal</th>
            <th>Detalle</th>
        </tr>
    </thead>
    <tbody>
    @foreach($movimientos as $mov)
        <tr>
            <td>{{ Carbon::parse($mov->fecha)->format('d/m/Y') }}</td>
            <td>{{ Carbon::parse($mov->fecha)->format('H:i:s') }}</td>
            <td>{{ $mov->sucursal->nombre ?? '' }}</td>
            <td>{{ $mov->descripcion }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
