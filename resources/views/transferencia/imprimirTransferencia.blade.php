<!DOCTYPE html>
<html>
<head>
	<title>TRANSFERENCIA</title>
	<link href='https://fonts.googleapis.com/css?family=Source+Sans+Pro:400,300,700&subset=latin,latin-ext' rel='stylesheet' type='text/css'>
	<!-- <link rel="stylesheet" href="sass/main.css" media="screen" charset="utf-8"/> -->
	<meta content="width=device-width, initial-scale=1.0" name="viewport">
	<meta http-equiv="content-type" content="text-html; charset=utf-8">
	<style type="text/css">
		html, body, div, span, applet, object, iframe,
		h1, h2, h3, h4, h5, h6, p, blockquote, pre,
		a, abbr, acronym, address, big, cite, code,
		del, dfn, em, img, ins, kbd, q, s, samp,
		small, strike, strong, sub, sup, tt, var,
		b, u, i, center,
		dl, dt, dd, ol, ul, li,
		fieldset, form, label, legend,
		table, caption, tbody, tfoot, thead, tr, th, td,
		article, aside, canvas, details, embed,
		figure, figcaption, footer, header, hgroup,
		menu, nav, output, ruby, section, summary,
		time, mark, audio, video {
			margin: 0;
			padding: 0;
			border: 0;
			font: inherit;
			font-size: 100%;
			vertical-align: baseline;
		}

		html {
			line-height: 1;
		}

		ol, ul {
			list-style: none;
		}

		table {
			border-collapse: collapse;
			border-spacing: 0;
		}

		caption, th, td {
			text-align: left;
			font-weight: normal;
			vertical-align: middle;
		}

		q, blockquote {
			quotes: none;
		}
		q:before, q:after, blockquote:before, blockquote:after {
			content: "";
			content: none;
		}

		a img {
			border: none;
		}

		article, aside, details, figcaption, figure, footer, header, hgroup, main, menu, nav, section, summary {
			display: block;
		}

		body {
			font-family: 'Source Sans Pro', sans-serif;
			font-weight: 300;
			font-size: 12px;
			margin: 0;
			padding: 0;
		}
		body a {
			text-decoration: none;
			color: inherit;
		}
		body a:hover {
			color: inherit;
			opacity: 0.7;
		}
		body .container {
			min-width: 500px;
			margin: 0 auto;
			padding: 0 20px;
		}
		body .clearfix:after {
			content: "";
			display: table;
			clear: both;
		}
		body .left {
			float: left;
		}
		body .right {
			float: right;
		}
		body .helper {
			display: inline-block;
			height: 100%;
			vertical-align: middle;
		}
		body .no-break {
			page-break-inside: avoid;
		}

		header {
			margin-top: 20px;
			margin-bottom: 50px;
		}
		header figure {
			float: left;
			width: 90px;
			height: 90px;
			margin-right: 10px;
			text-align: center;
		}
		header figure img {
			margin-top: 13px;
		}
		header .company-address {
			float: left;
			max-width: 150px;
			line-height: 1.7em;
		}
		header .company-address .title {
			color: #4a70c3;
			font-weight: 400;
			font-size: 1.5em;
			text-transform: uppercase;
		}
		header .company-contact {
			float: right;
			height: 60px;
			padding: 0 10px;
			background-color: #4a70c3;
			color: white;
		}
		header .company-contact span {
			display: inline-block;
			vertical-align: middle;
		}
		header .company-contact .circle {
			width: 20px;
			height: 20px;
			background-color: white;
			border-radius: 50%;
			text-align: center;
		}
		header .company-contact .circle img {
			vertical-align: middle;
		}
		header .company-contact .phone {
			height: 100%;
			margin-right: 20px;
		}
		header .company-contact .email {
			height: 100%;
			min-width: 100px;
			text-align: right;
		}

		section .details {
			margin-bottom: 55px;
		}
		section .details .client {
			width: 50%;
			line-height: 20px;
		}
		section .details .client .name {
			color: #4a70c3;
		}
		section .details .data {
			width: 50%;
			text-align: right;
		}
		section .details .title {
			margin-bottom: 15px;
			color: #4a70c3;
			font-size: 3em;
			font-weight: 400;
			text-transform: uppercase;
		}
		section table {
			width: 100%;
			border-collapse: collapse;
			border-spacing: 0;
			font-size: 0.9166em;
		}
		section table .qty, section table .unit, section table .total {
			width: 15%;
		}
		section table .desc {
			width: 55%;
		}
		section table thead {
			display: table-header-group;
			vertical-align: middle;
			border-color: inherit;
		}
		section table thead th {
			padding: 5px 10px;
			background: #4a70c3;
			border-bottom: 5px solid #FFFFFF;
			border-right: 4px solid #FFFFFF;
			text-align: right;
			color: white;
			font-weight: 400;
			text-transform: uppercase;
		}
		section table thead th:last-child {
			border-right: none;
		}
		section table thead .desc {
			text-align: left;
		}
		section table thead .qty {
			text-align: center;
		}
		section table tbody td {
			padding: 10px;
			background: #dbe7f3;
			color: #777777;
			/* text-align: left; */
			border-bottom: 5px solid #FFFFFF;
			border-right: 4px solid #dbe7f3;
		}
		section table tbody td:last-child {
			border-right: none;
		}
		section table tbody h3 {
			margin-bottom: 5px;
			color: #4a70c3;
			font-weight: 600;
		}
		section table tbody .desc {
			text-align: left;
		}
		section table tbody .qty {
			text-align: center;
		}
		section table.grand-total {
			margin-bottom: 45px;
		}
		section table.grand-total td {
			padding: 5px 10px;
			border: none;
			color: #777777;
			text-align: right;
		}
		section table.grand-total .desc {
			background-color: transparent;
		}
		section table.grand-total tr:last-child td {
			font-weight: 600;
			color: #4a70c3;
			font-size: 1.18181818181818em;
		}

		footer {
			margin-bottom: 20px;
		}
		footer .thanks {
			margin-bottom: 40px;
			color: #4a70c3;
			font-size: 1.16666666666667em;
			font-weight: 600;
		}
		footer .notice {
			margin-bottom: 25px;
		}
		footer .end {
			padding-top: 5px;
			border-top: 2px solid #4a70c3;
			text-align: center;
		}
	</style>
</head>
@php
    use Carbon\Carbon;
    $sucursalEnvio = $transferencia->deSucursal;
    $sucursalRecepcion = $transferencia->aSucursal;
    $usuarioEnvio = $transferencia->usuarioEnvia;
    $usuarioRecepcion = $transferencia->usuarioRecepcion;
    $detalles = $transferencia->detalles;

	// $path = public_path('assets/img/Logo_Click_Transparente.png');
    // $type = pathinfo($path, PATHINFO_EXTENSION);
    // $data = file_get_contents($path);
    // $base64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
@endphp
<body>
	<header class="clearfix">
		<div class="container">
			<figure>
				{{-- <img src="{{ $base64 }}" alt="Imagen" width="90"> --}}
			</figure>
			<div class="company-address">
				<h2 class="title">CLICK</h2>
				<p>
					De {{ $sucursalEnvio->nombre }}<br>
					A {{ $sucursalRecepcion->nombre }}
				</p>
			</div>
		</div>
	</header>

	<section>
		<div class="container">
			<div class="details clearfix">
				<div class="client left">
					<p><strong>Enviado Por:</strong> {{ $usuarioEnvio->name }}</p>
					@if ($usuarioRecepcion)
						<p><strong>Recepcionado Por:</strong> {{ $usuarioRecepcion->name }}</p>
					@endif
				</div>
				<div class="data right">
					<div class="date">
						Fecha Envio: {{ Carbon::parse($transferencia->fecha_envio)->format('d/m/Y h:i A') }}<br>
						@if ($usuarioRecepcion)
							Fecha Recepcion: {{ Carbon::parse($transferencia->fecha_recepcion)->format('d/m/Y h:i A') }}
						@endif
					</div>
				</div>
			</div>

			<table border="0" cellspacing="0" cellpadding="0">
				<thead>
					<tr>
						<th style="width: 5%; text-align: center;">Nro.</th>
						<th style="width: 25%; text-align: center;">Producto - Numero Serie</th>
						<th style="width: 10%; text-align: center;">Precio Venta</th>
						{{-- <th style="width: 25%; text-align: center;">Caracteristicas</th>
						<th style="width: 25%; text-align: center;">Multiuso</th> --}}
						<th style="width: 10%; text-align: center;">Cantidad</th>
					</tr>
				</thead>
				<tbody>
                    @foreach ($detalles as $nro=>$detalle)
					@php
						$prod = $detalle->producto;
					@endphp
					<tr>
						<td style="text-align: center">{{ $nro+1 }}</td>
						<td>{{ $prod->nombre }} {{ $prod->numero_serie ? ' - '.$prod->numero_serie : '' }}</td>
						<td style="text-align: center">{{ $prod->precio_venta }}</td>
						{{-- <td>{{ $prod->caracteristicas }}</td>
						<td>{{ $prod->multiuso }}</td> --}}
						<td style="text-align: center">{{ $detalle->cantidad }}</td>
					</tr>
                    @endforeach
				</tbody>
			</table>
		</div>
	</section>

	{{-- <footer>
		<div class="container">
			<div class="thanks">Gracias por su compra!</div>
			<div class="notice">
				<div>ABARROTE</div>
				<div>Siempre con los mejores productos.</div>
			</div>
			<div class="end">Gracias.</div>
		</div>
	</footer> --}}

</body>

</html>
