@php
    use Carbon\Carbon;

    $path = public_path('assets/img/Logo_Click_Transparente.png');
    $type = pathinfo($path, PATHINFO_EXTENSION);
    $data = file_get_contents($path);
    $base64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
    $ganancia_total = 0;
    $perdida_total = 0;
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
            GANANCIAS Y PERDIDAS POR SUCURSAL
        </h2>
        <p style="margin: 2pt 0; font-size: 12pt;">Desde {{ Carbon::parse($fecha_ini)->format('d-m-Y') }} hasta {{ Carbon::parse($fecha_fin)->format('d-m-Y') }}</p>
        <p style="margin: 2pt 0; font-size: 12pt;"><strong>Sucursal:</strong> {{ $sucursal->nombre }}</p>
    </div>
</div>
@foreach ($productos as $prod)
    @if ($prod->movimientos->count() > 0)
        <div class="section-title">Producto: {{ $prod->nombre }}</div>
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Precio Compra</th>
                    <th>Precio Venta</th>
                    <th>Cantidad</th>
                    <th>Precio Total Compra</th>
                    <th>Precio Total Real</th>
                    <th>Precio Final a Cliente</th>
                    <th>Ganancia Real</th>
                    <th>Ganancia Final</th>
                    <th>Perdida</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $sum_ganancia = 0;
                    $sum_perdida = 0;
                @endphp
                @foreach ($prod->movimientos as $mov)
                    @php
                        $precio_compra = $mov->salida * $prod->precio_compra;
                        $precio_final = optional($mov->detalle)->precio ?? 0;
                        if( $precio_final == 0 ){
                            $precio_real = 0;
                            $ganancia_real = 0;
                            $ganancia_final = 0;
                            $perdida = $precio_compra;
                        }else{
                            $precio_real = $mov->salida * $prod->precio_venta;
                            $ganancia_real = $precio_real - $precio_compra;
                            $ganancia_final = $precio_final - $precio_compra;
                            $perdida = $ganancia_final < $ganancia_real ? $ganancia_real - $ganancia_final : 0;
                        }

                        $sum_ganancia = $sum_ganancia + $ganancia_final;
                        $sum_perdida = $sum_perdida + $perdida;
                    @endphp
                    <tr>
                        <td>{{ Carbon::parse($mov->fecha)->format('d-m-Y') }}</td>
                        <td>{{ $prod->precio_compra }}</td>
                        <td>{{ $prod->precio_venta }}</td>
                        <td>{{ $mov->salida }}</td>
                        <td>{{ $precio_compra }}</td>
                        <td>{{ $precio_real }}</td>
                        <td>{{ $precio_final != 0 ? $precio_final : 'PERDIDA' }}</td>
                        <td>{{ $ganancia_real }}</td>
                        <td>{{ $ganancia_final }}</td>
                        <td>{{ $perdida }}</td>
                    </tr>
                @endforeach
                @php
                    $ganancia_total = $ganancia_total + $sum_ganancia;
                    $perdida_total = $perdida_total + $sum_perdida;
                @endphp
            </tbody>
            <tfoot>
                <tr class="fw-bold fs-6">
                    <td colspan="7"><strong>GANANCIAS</strong></td>
                    <td colspan="3">{{ $sum_ganancia }}</td>
                </tr>
                <tr class="fw-bold fs-6">
                    <td colspan="7"><strong>PERDIDAS</strong></td>
                    <td colspan="3">{{ $sum_perdida }}</td>
                </tr>
            </tfoot>
        </table>
    @endif
@endforeach
<div class="section-title">TOTAL GANANCIAS: {{ $ganancia_total }} Bs</div>
<div class="section-title">TOTAL PERDIDAS: {{ $perdida_total }} Bs</div>