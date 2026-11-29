@extends('layouts.app')

@section('content')
    <div class="app-content">
        <div class="app-container container-xxlg">
            <div class="card">
                <div class="card-header align-items-center">
                    <h1 class="card-title">{{ $cotizacion ? 'Venta desde cotización ' . $cotizacion->numero_cotizacion : 'Nueva venta' }}</h1>
                    <span class="text-muted">{{ $sucursal->nombre }} · {{ $usuario->name }}</span>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-lg-7">
                            <label for="cliente_venta" class="form-label">Cliente</label>
                            <select id="cliente_venta" class="form-select">
                                @if ($cliente)
                                    <option value="{{ $cliente->id }}" selected>{{ trim($cliente->nombres . ' ' . $cliente->ap_paterno . ' ' . $cliente->ap_materno) ?: $cliente->razon_social }}</option>
                                @endif
                            </select>
                            <a href="{{ route('cliente.listado') }}" target="_blank" rel="noopener">Gestionar clientes</a>
                        </div>
                        <div class="col-lg-5">
                            <div class="fw-semibold">Existencias en otras sucursales</div>
                            <div id="stock_otras_sucursales" class="text-muted" aria-live="polite">Selecciona un producto.</div>
                        </div>
                    </div>

                    <form id="formulario_venta" class="row g-3 align-items-end border-top mt-4 pt-3">
                        <div class="col-lg-5">
                            <label for="producto_venta" class="form-label">Código o descripción</label>
                            <select id="producto_venta" class="form-select" required>
                                <option value="">Buscar producto</option>
                                @foreach ($servicios as $producto)
                                    <option value="{{ $producto->id }}">{{ $producto->codigo }} {{ $producto->nombre }} · Stock {{ $producto->stock }} {{ $producto->unidad }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-2">
                            <label for="cantidad_venta" class="form-label">Cantidad</label>
                            <input id="cantidad_venta" type="number" min="0.01" step="0.01" value="1" class="form-control" required>
                        </div>
                        <div class="col-lg-1">
                            <label for="lista_precio" class="form-label">Lista</label>
                            <select id="lista_precio" class="form-select" required><option>A</option><option>B</option><option>C</option></select>
                        </div>
                        <div class="col-lg-2">
                            <label for="precio_venta" class="form-label">Precio unitario (Bs)</label>
                            <input id="precio_venta" type="number" min="0.01" step="0.01" class="form-control" required>
                        </div>
                        <div class="col-lg-2">
                            <button class="btn btn-primary w-100">Agregar</button>
                        </div>
                        <div class="col-12 text-muted" id="stock_sucursal" aria-live="polite"></div>
                    </form>

                    <div class="table-responsive mt-4">
                        <table class="table table-row-dashed align-middle">
                            <thead><tr><th>Código</th><th>Descripción</th><th>Unidad</th><th>Cantidad</th><th>Lista</th><th>Precio Bs</th><th>Importe Bs</th><th></th></tr></thead>
                            <tbody id="carrito"></tbody>
                            <tfoot><tr><th colspan="6">Total Bs</th><th id="total_venta">0.00</th><th></th></tr></tfoot>
                        </table>
                    </div>
                    <label for="descripcion_venta" class="form-label">Observaciones</label>
                    <textarea id="descripcion_venta" class="form-control" rows="2" maxlength="1000">{{ $datosCotizacion['descripcion'] ?? '' }}</textarea>
                    <div id="mensaje_venta" role="alert" class="text-danger my-3"></div>
                    <div class="d-flex flex-wrap justify-content-end gap-2">
                        @unless ($cotizacion)
                            <button type="button" id="cotizar" class="btn btn-light-primary">Generar cotización</button>
                        @endunless
                        <button type="button" id="enviar_caja" class="btn btn-success">Enviar a caja</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script>
        $(function () {
            const productos = new Map({{ Illuminate\Support\Js::from($servicios) }}.map(producto => [String(producto.id), producto]));
            const cotizacion = {{ Illuminate\Support\Js::from($cotizacion?->id) }};
            const previos = {{ Illuminate\Support\Js::from($datosCotizacion['carrito'] ?? []) }};
            const csrf = {{ Illuminate\Support\Js::from(csrf_token()) }};
            const carrito = [];
            const productoSelect = $('#producto_venta').select2();
            const lista = $('#lista_precio');
            const cantidad = $('#cantidad_venta');
            const precio = $('#precio_venta');
            const mensaje = $('#mensaje_venta');
            let solicitudStock;

            $('#cliente_venta').select2({
                placeholder: 'Busca por nombre, cédula o NIT',
                ajax: {
                    url: {{ Illuminate\Support\Js::from(route('factura.ajaxListadoClientesBusqueda')) }},
                    type: 'POST',
                    headers: {'X-CSRF-TOKEN': csrf},
                    dataType: 'json',
                    delay: 250,
                    data: parametros => ({termino: parametros.term || ''})
                }
            });

            function precioBase(producto, tipo) {
                return ({A: producto.precio_venta, B: producto.precio_venta_b, C: producto.precio_venta_c})[tipo];
            }

            function centavos(valor) {
                return Math.round(Number(valor) * 100);
            }

            function aplicarPrecio() {
                const producto = productos.get(productoSelect.val());
                const base = producto && precioBase(producto, lista.val());
                precio.attr('min', Math.max(0.01, Number(base) || 0)).val(base ?? '');
            }

            productoSelect.on('change', function () {
                const producto = productos.get(this.value);
                solicitudStock?.abort();
                const otras = $('#stock_otras_sucursales').text('Selecciona un producto.');
                $('#stock_sucursal').text('');
                if (!producto) {
                    precio.val('');
                    return;
                }
                lista.find('option').each(function () {
                    this.disabled = precioBase(producto, this.value) == null;
                });
                lista.val(lista.find('option:enabled').first().val() ?? '');
                cantidad.val(1);
                aplicarPrecio();
                $('#stock_sucursal').text('Stock en ' + @json($sucursal->nombre) + ': ' + producto.stock + ' ' + (producto.unidad ?? ''));
                otras.text('Consultando existencias…');
                solicitudStock = $.get(@json(url('factura/existenciasSucursales')) + '/' + producto.id)
                    .done(sucursales => otras.text(sucursales.map(s => s.nombre + ': ' + s.stock).join(' · ') || 'Sin otras sucursales.'))
                    .fail((_, estado) => {
                        if (estado !== 'abort') otras.text('No se pudieron consultar las existencias.');
                    });
            });
            lista.on('change', aplicarPrecio);

            function dibujarCarrito() {
                const tabla = $('#carrito').empty();
                let total = 0;
                carrito.forEach((fila, indice) => {
                    const producto = productos.get(String(fila.servicio_id));
                    const importe = Math.round(centavos(fila.precio) * fila.cantidad);
                    total += importe;
                    const tr = $('<tr>');
                    for (const valor of [producto.codigo ?? '', producto.nombre, producto.unidad ?? '', fila.cantidad,
                        fila.lista_precio, Number(fila.precio).toFixed(2), (importe / 100).toFixed(2)]) {
                        $('<td>').text(valor).appendTo(tr);
                    }
                    $('<td>').append($('<button>', {type: 'button', class: 'btn btn-sm btn-light-danger', text: 'Quitar'})
                        .on('click', () => { carrito.splice(indice, 1); dibujarCarrito(); })).appendTo(tr);
                    tabla.append(tr);
                });
                $('#total_venta').text((total / 100).toFixed(2));
            }

            let omitidos = 0;
            for (const fila of previos) {
                const producto = productos.get(String(fila.servicio_id));
                const tipo = fila.lista_precio || 'A';
                const base = producto && precioBase(producto, tipo);
                if (!producto || base == null || !Number.isFinite(Number(fila.cantidad)) || Number(fila.cantidad) <= 0) {
                    omitidos++;
                    continue;
                }
                carrito.push({servicio_id: producto.id, cantidad: Number(fila.cantidad),
                    precio: Math.max(Number(fila.precio), Number(base)), lista_precio: tipo});
            }
            if (omitidos) mensaje.text('Se omitieron ' + omitidos + ' ítems fuera del catálogo disponible. Revisa el carrito antes de enviarlo.');
            dibujarCarrito();

            $('#formulario_venta').on('submit', function (evento) {
                evento.preventDefault();
                const producto = productos.get(productoSelect.val());
                const tipo = lista.val();
                const base = producto && precioBase(producto, tipo);
                const unidades = Number(cantidad.val());
                const unitario = Number(precio.val());
                if (!producto || base == null || centavos(unitario) < centavos(base) || unitario <= 0 || unidades <= 0) {
                    mensaje.text('Selecciona un producto, una cantidad y un precio válido.');
                    return;
                }
                const existente = carrito.find(fila => fila.servicio_id === producto.id && fila.lista_precio === tipo && fila.precio === unitario);
                if (existente) {
                    existente.cantidad = (centavos(existente.cantidad) + centavos(unidades)) / 100;
                } else {
                    carrito.push({servicio_id: producto.id, cantidad: unidades, precio: unitario, lista_precio: tipo});
                }
                mensaje.empty();
                dibujarCarrito();
            });

            function enviar(tipo) {
                const cliente = $('#cliente_venta').val();
                if (!cliente || !carrito.length) {
                    mensaje.text('Selecciona un cliente y agrega al menos un producto.');
                    return;
                }
                const botones = $('#cotizar, #enviar_caja').prop('disabled', true);
                mensaje.empty();
                $.ajax({
                    url: @json(route('factura.emitirDocumento')),
                    method: 'POST',
                    contentType: 'application/json',
                    headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                    data: JSON.stringify({tipo, cliente_id: cliente, carrito, es_cotizacion: cotizacion,
                        descripcion: $('#descripcion_venta').val()})
                }).done(respuesta => {
                    if (!respuesta.estado) {
                        mensaje.text(respuesta.mensaje);
                        return;
                    }
                    if (tipo === 'COTIZACION') {
                        window.location.href = respuesta.data.url_pdf;
                        return;
                    }
                    window.location.href = @json(route('factura.listado'));
                }).fail(xhr => mensaje.text(xhr.responseJSON?.message ?? 'No se pudo guardar.'))
                    .always(() => botones.prop('disabled', false));
            }

            $('#cotizar').on('click', () => enviar('COTIZACION'));
            $('#enviar_caja').on('click', () => enviar('RECIBO'));
        });
    </script>
@endsection
