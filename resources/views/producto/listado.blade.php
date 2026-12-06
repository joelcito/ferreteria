@extends('layouts.app')
@section('css')
    <link href="{{ asset('assets/plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet" type="text/css" />
    <style>
        .tamanio_boton {
            font-size: 6px;
        }
    </style>
@endsection
@section('metadatos')
    <meta name="csrf-token" content="{{ csrf_token() }}" />
@endsection
@section('content')
    @rol(1,6)
        <div class="modal fade" id="modalCompraProducto" tabindex="-1" aria-labelledby="tituloCompraProducto" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <form method="POST" action="{{ route('producto.guardarCompra') }}" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h3 class="modal-title" id="tituloCompraProducto">Ingreso por compra</h3>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        @if ($errors->compra->any())
                            <ul class="alert alert-danger ps-8">
                                @foreach ($errors->compra->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        @endif
                        <div class="row g-3 mb-4">
                            <label class="col-md-4">Proveedor
                                <select name="proveedor_id" class="form-select" required>
                                    <option value="">Seleccione un proveedor</option>
                                    @foreach ($proveedores as $proveedor)
                                        <option value="{{ $proveedor->id }}" @selected(old('proveedor_id') == $proveedor->id)>{{ $proveedor->nombre }} {{ $proveedor->razon_social }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="col-md-4">Sucursal de ingreso
                                @rol(1)
                                    <select name="sucursal_id" class="form-select" required>
                                        <option value="">Seleccione la sucursal</option>
                                        @foreach ($sucursales as $sucursal)
                                            <option value="{{ $sucursal->id }}"
                                                @selected(old('sucursal_id', $sucursales->count() === 1 ? $sucursal->id : null) == $sucursal->id)>
                                                {{ $sucursal->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                @else
                                    <input class="form-control" value="{{ auth()->user()->puntoVenta?->sucursal?->nombre ?? 'Sin sucursal asignada' }}" readonly>
                                @endrol
                            </label>
                            <label class="col-md-4">Observación
                                <input class="form-control" name="observacion" maxlength="500" value="{{ old('observacion') }}">
                            </label>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm table-row-bordered align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col">N.º</th><th scope="col">Código</th><th scope="col">Producto</th>
                                        <th scope="col">Unidad</th><th scope="col">Cantidad</th><th scope="col">Costo unitario (Bs)</th>
                                        <th scope="col">Precio de venta A (Bs)</th><th scope="col" class="text-end">Subtotal (Bs)</th>
                                        <th scope="col"><span class="visually-hidden">Acciones</span></th>
                                    </tr>
                                </thead>
                                <tbody id="items-compra"></tbody>
                                <tfoot class="table-light fw-bold">
                                    <tr>
                                        <th scope="row" colspan="4">Totales</th>
                                        <td id="cantidad-total-compra">0</td>
                                        <td colspan="2" class="text-end">Total de la compra</td>
                                        <td id="importe-total-compra" class="text-end text-nowrap" aria-live="polite">Bs 0,00</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <template id="fila-compra">
                            <tr>
                                <td data-numero></td>
                                <td data-codigo></td>
                                <td style="min-width: 14rem">
                                    <select data-campo="producto_id" class="form-select form-select-sm" aria-label="Producto" required>
                                        <option value="">Seleccione</option>
                                        @foreach ($productosCompra as $producto)
                                            <option value="{{ $producto->id }}" data-codigo="{{ $producto->codigo }}"
                                                data-unidad="{{ $producto->unidadMedida?->descripcion }}"
                                                data-costo="{{ $producto->precio_compra }}" data-venta="{{ $producto->precio_venta }}">
                                                {{ $producto->codigo }} {{ $producto->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td data-unidad></td>
                                <td><input data-campo="cantidad" type="number" min="0.01" step="0.01" class="form-control form-control-sm" aria-label="Cantidad" required></td>
                                <td><input data-campo="costo" type="number" min="0" step="0.01" class="form-control form-control-sm" aria-label="Costo unitario" required></td>
                                <td><input data-campo="precio_venta" type="number" min="0" step="0.01" class="form-control form-control-sm" aria-label="Precio de venta A" required></td>
                                <td data-subtotal class="text-end text-nowrap"></td>
                                <td><button type="button" class="btn btn-sm btn-light-danger" aria-label="Quitar producto">Quitar</button></td>
                            </tr>
                        </template>
                        <button type="button" class="btn btn-sm btn-light-primary" id="agregar-item-compra">Agregar ítem</button>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Registrar compra</button>
                    </div>
                </form>
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const items = document.getElementById('items-compra');
                const template = document.getElementById('fila-compra');
                const cantidadTotal = document.getElementById('cantidad-total-compra');
                const importeTotal = document.getElementById('importe-total-compra');
                const formatoImporte = new Intl.NumberFormat('es-BO', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                const formatoCantidad = new Intl.NumberFormat('es-BO', {maximumFractionDigits: 2});
                let indice = 0;

                function actualizarTotales() {
                    let cantidad = 0;
                    let importe = 0;
                    [...items.rows].forEach((fila, posicion) => {
                        const opcion = fila.querySelector('select').selectedOptions[0];
                        const unidades = Math.round((Number(fila.querySelector('[data-campo="cantidad"]').value) || 0) * 100);
                        const costo = Math.round((Number(fila.querySelector('[data-campo="costo"]').value) || 0) * 100);
                        const subtotal = Math.round(unidades * costo / 100);
                        fila.querySelector('[data-numero]').textContent = posicion + 1;
                        fila.querySelector('td[data-codigo]').textContent = opcion?.dataset.codigo || '—';
                        fila.querySelector('td[data-unidad]').textContent = opcion?.dataset.unidad || '—';
                        fila.querySelector('[data-subtotal]').textContent = formatoImporte.format(subtotal / 100);
                        cantidad += unidades;
                        importe += subtotal;
                    });
                    cantidadTotal.textContent = formatoCantidad.format(cantidad / 100);
                    importeTotal.textContent = 'Bs ' + formatoImporte.format(importe / 100);
                }

                function agregar(datos = {}) {
                    const fila = template.content.firstElementChild.cloneNode(true);
                    fila.querySelectorAll('[data-campo]').forEach(campo => {
                        campo.name = 'items[' + indice + '][' + campo.dataset.campo + ']';
                        campo.value = datos[campo.dataset.campo] ?? '';
                    });
                    indice++;
                    items.append(fila);
                }

                const anteriores = Object.values(@json(old('items', [])) || {});
                (anteriores.length ? anteriores : [{}]).forEach(agregar);
                actualizarTotales();

                items.addEventListener('change', evento => {
                    if (!evento.target.matches('[data-campo="producto_id"]')) return;
                    const opcion = evento.target.selectedOptions[0];
                    const fila = evento.target.closest('tr');
                    fila.querySelector('[data-campo="costo"]').value = opcion?.dataset.costo ?? '';
                    fila.querySelector('[data-campo="precio_venta"]').value = opcion?.dataset.venta ?? '';
                    actualizarTotales();
                });
                items.addEventListener('input', actualizarTotales);
                items.addEventListener('click', evento => {
                    const boton = evento.target.closest('button');
                    if (!boton) return;
                    boton.closest('tr').remove();
                    if (!items.rows.length) agregar();
                    actualizarTotales();
                });
                document.getElementById('agregar-item-compra').addEventListener('click', () => {
                    agregar();
                    actualizarTotales();
                });

                @if ($errors->compra->any())
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCompraProducto')).show();
                @endif
            });
        </script>
    @endrol

    @if (session('compra_registrada'))
        <div class="app-container container-xxlg">
            <div class="alert alert-success" role="status">{{ session('compra_registrada') }}</div>
        </div>
    @endif

    <!--begin::Modal - Add task-->
    <div class="modal fade" id="modalProducto" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header" id="kt_modal_add_user_header">
                    <h3 class="fw-bold">FORMULARIO DE PRODUCTO <span class="text-info" id="nombre_busqueda"></span></h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body scroll-y">
                    <form id="formularioProducto">
                        <div class="row g-3 mb-4">
                            <div class="col-md-3">
                                <label for="codigo">Código de producto</label>
                                <input type="text" class="form-control form-control-sm" id="codigo" name="codigo">
                                <div class="text-danger error-message" id="error-codigo"></div>
                            </div>
                            <div class="col-md-3">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Descripción producto</label>
                                    <input type="text" class="form-control form-control-sm" id="nombre"
                                        name="nombre">
                                    <div class="text-danger error-message" id="error-nombre"></div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label for="unidad_medida_id">Unidad de medida</label>
                                <select class="form-select form-select-sm" id="unidad_medida_id" name="unidad_medida_id">
                                    <option value="">Seleccione</option>
                                    @foreach ($unidades as $unidad)
                                        <option value="{{ $unidad->id }}">{{ $unidad->descripcion }}</option>
                                    @endforeach
                                </select>
                                <div class="text-danger error-message" id="error-unidad_medida_id"></div>
                            </div>
                            <div class="col-md-3">
                                <label for="pais_origen">País de origen</label>
                                <input type="text" class="form-control form-control-sm" id="pais_origen" name="pais_origen">
                                <div class="text-danger error-message" id="error-pais_origen"></div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Precio Compra</label>
                                    <input type="number" class="form-control form-control-sm" id="precio_compra"
                                        name="precio_compra">
                                    <div class="text-danger error-message" id="error-precio_compra"></div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Precio A</label>
                                    <input type="number" class="form-control form-control-sm" id="precio_venta"
                                        name="precio_venta">
                                    <div class="text-danger error-message" id="error-precio_venta"></div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label for="precio_venta_b">Precio B</label>
                                <input type="number" class="form-control form-control-sm" id="precio_venta_b" name="precio_venta_b" min="0" step="0.01">
                                <div class="text-danger error-message" id="error-precio_venta_b"></div>
                            </div>
                            <div class="col-md-3">
                                <label for="precio_venta_c">Precio C</label>
                                <input type="number" class="form-control form-control-sm" id="precio_venta_c" name="precio_venta_c" min="0" step="0.01">
                                <div class="text-danger error-message" id="error-precio_venta_c"></div>
                            </div>
                        </div>
                        <input type="hidden" name="id" id="id">
                        <div class="row">
                            <div class="col-md-3">
                                <label for="foto">Foto</label>
                                <input type="file" accept=".jpg,.jpeg,.png,.webp,.gif,.bmp" class="form-control form-control-sm" id="foto" name="foto">
                                <div class="form-text">Hasta 32 MB.</div>
                                <div class="text-danger error-message" id="error-foto"></div>
                                <img id="foto_producto_actual" alt="Foto del producto" height="80" hidden>
                            </div>
                            <div class="col-md-3">
                                <label for="familia" class="fs-6 fw-semibold form-label mb-2">Familia</label>
                                <input type="text" class="form-control form-control-sm" id="familia" name="familia" maxlength="100">
                                <div class="text-danger error-message" id="error-familia"></div>
                            </div>
                            <div class="col-md-3">
                                <div class="fv-row mb-7">
                                    <label class="fs-6 fw-semibold form-label mb-2 required" for="categoria_id">Categoría</label>
                                    <select data-control="select2" data-placeholder="Seleccione"
                                        data-dropdown-parent="#modalProducto" class="form-select form-select-solid fw-bold"
                                        name="categoria_id" id="categoria_id">
                                        <option></option>
                                        @foreach ($categorias as $cat)
                                            <option value="{{ $cat->id }}">{{ $cat->nombre }}</option>
                                        @endforeach
                                    </select>
                                    <div class="text-danger error-message" id="error-categoria_id"></div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Minimo Stock</label>
                                    <input type="text" class="form-control form-control-sm" id="minimo_stock"
                                        name="minimo_stock">
                                    <div class="text-danger error-message" id="error-minimo_stock"></div>
                                </div>
                            </div>
                        </div>
                        {{-- <div class="row">
                            <div class="col-md-6">
                                <label class="fw-semibold fs-6 mb-2">Caracteristicas</label>
                                <textarea class="form-control form-control-sm" name="caracteristicas" id="caracteristicas" cols="30"
                                    rows="3"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="fw-semibold fs-6 mb-2">Multiuso</label>
                                <textarea class="form-control form-control-sm" name="multiuso" id="multiuso" cols="30" rows="3"></textarea>
                            </div>
                        </div> --}}
                    </form>
                </div>
                <div class="modal-footer">
                    <div class="row">
                        <div class="col-md-12">
                            <button class="btn btn-sm w-100 btn-success" onclick="guardarProducto()">Guardar</button>
                        </div>
                    </div>
                </div>
                <!--end::Modal body-->
            </div>
        </div>
        <!--end::Modal dialog-->
    </div>
    <!--end::Modal - Add task-->
    <!--Modal Stock de Sucursal-->
    <div class="modal fade" id="modalStockSucursal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header" id="kt_modal_add_user_header">
                    <h3 class="fw-bold">CANTIDAD STOCK POR SUCUSAL DEL PRODUCTO: <span class="text-info"
                            id="nombre_producto"></span></h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body scroll-y">
                    <div id="tabla_stock">
                    </div>
                </div>
                <div class="modal-footer">
                </div>
                <!--end::Modal body-->
            </div>
        </div>
        <!--end::Modal dialog-->
    </div>
    <div class="modal fade" id="modalStockSucursalProducto" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header" id="kt_modal_add_user_header">
                    <h3 class="fw-bold">INGRESO DE STOCK: <span class="text-info" id="nombre_producto_stock"></span></h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body scroll-y">
                    <form id="formularioStockSucursal">
                        <input type="hidden" name="producto_id" id="producto_id">
                        <input type="hidden" name="sucursal_id" id="sucursal_id">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="fv-row mb-7">
                                    <label class="fs-6 fw-semibold form-label mb-2 required">Sucursal</label>
                                    <input type="text" class="form-control form-control-sm" id="nombre_sucursal"
                                        name="nombre_sucursal" @readonly(true)>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Ingreso la cantidad</label>
                                    <input type="number" min="1" step="any"
                                        class="form-control form-control-sm" id="cantidad_ingreso"
                                        name="cantidad_ingreso">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Fecha de Registro</label>
                                    <input type="date" class="form-control form-control-sm" id="fecha"
                                        name="fecha" value="{{ date('Y-m-d') }}" @readonly(true)>
                                    <div class="text-danger error-message" id="error-fecha"></div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <label class="fw-semibold fs-6 mb-2">Descripcion</label>
                                <textarea class="form-control form-control-sm" name="descripcion" id="descripcion" cols="30" rows="3"></textarea>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <div class="row">
                        <div class="col-md-12">
                            <button class="btn btn-sm w-100 btn-success" onclick="guardarStockSucursal()">Guardar</button>
                        </div>
                    </div>
                </div>
                <!--end::Modal body-->
            </div>
        </div>
        <!--end::Modal dialog-->
    </div>
    <div class="modal fade" id="modalSalidaSucursalProducto" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header" id="kt_modal_add_user_header">
                    <h3 class="fw-bold">SALIDA DE STOCK: <span class="text-info" id="nombre_producto_salida"></span></h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body scroll-y">
                    <form id="formularioSalidaSucursal">
                        <input type="hidden" name="salida_producto_id" id="salida_producto_id">
                        <input type="hidden" name="salida_sucursal_id" id="salida_sucursal_id">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="fv-row mb-7">
                                    <label class="fs-6 fw-semibold form-label mb-2 required">Sucursal</label>
                                    <input type="text" class="form-control form-control-sm"
                                        id="salida_nombre_sucursal" name="salida_nombre_sucursal" @readonly(true)>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Salida de la cantidad</label>
                                    <input type="number" min="1" step="any"
                                        class="form-control form-control-sm" id="cantidad_salida" name="cantidad_salida">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Fecha de Registro</label>
                                    <input type="date" class="form-control form-control-sm" id="fecha"
                                        name="salida_fecha" value="{{ date('Y-m-d') }}" @readonly(true)>
                                    <div class="text-danger error-message" id="error-salida_fecha"></div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <label class="fw-semibold fs-6 mb-2">Descripcion</label>
                                <textarea class="form-control form-control-sm" name="salida_descripcion" id="salida_descripcion" cols="30"
                                    rows="3"></textarea>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <div class="row">
                        <div class="col-md-12">
                            <button class="btn btn-sm w-100 btn-success"
                                onclick="guardarSalidaSucursal()">Guardar</button>
                        </div>
                    </div>
                </div>
                <!--end::Modal body-->
            </div>
        </div>
        <!--end::Modal dialog-->
    </div>
    <!--Fin modal Stock de Sucursal-->
    <!--Modal tranferencia de sucursal-->
    <div class="modal fade" id="modalTransferenciaSucursal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header" id="kt_modal_add_user_header">
                    <h3 class="fw-bold">TRANSFERENCIA DE PRODUCTO: <span class="text-info"
                            id="nombre_producto_transferencia"></span></h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body scroll-y" id="formulario_transferencia">

                </div>
                <div class="modal-footer">
                    <div class="row">
                        <div class="col-md-12">
                            <button class="btn btn-sm w-100 btn-success"
                                onclick="guardarTransferenciaSucursal()">Guardar</button>
                        </div>
                    </div>
                </div>
                <!--end::Modal body-->
            </div>
        </div>
        <!--end::Modal dialog-->
    </div>
    <!--Fin modal transferencia de Sucursal-->
    <!--Modal recargar masivo -->
    <div class="modal fade" id="modalRegistroMasivo" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header" id="kt_modal_add_user_header">
                    <h3 class="fw-bold">REGISTRO DE PRODUCTO MASIVO: <span class="text-info"
                            id="nombre_producto_transferencia"></span></h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body scroll-y">
                    <form id="formulario_importar_servicios_productos_excel">
                        <div class="row">
                            {{-- <div class="col-md-6">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Depende Actividad</label>
                                    <select data-control="select2" data-placeholder="Seleccione" data-dropdown-parent="#modalRegistroMasivo" class="form-select form-select-sm fw-bold" name="depende_actividad_masivo_id" id="depende_actividad_masivo_id" required>
                                        @foreach ($depende_actividades as $depende_actividad)
                                            <option value="{{ $depende_actividad->id }}">{{ $depende_actividad->descripcion }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div> --}}
                            {{-- <div class="col-md-6">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Producto Servicio</label>
                                    <select data-control="select2" data-placeholder="Seleccione" data-dropdown-parent="#modalRegistroMasivo" class="form-select form-select-sm fw-bold" name="producto_servicio_masivo_id" id="producto_servicio_masivo_id" required>
                                        @foreach ($productoServicios as $producto_servicio)
                                            <option value="{{ $producto_servicio->id }}">{{ $producto_servicio->descripcion_producto }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div> --}}
                        </div>
                        <div class="row">
                            <div class="col-md-1">
                                <button type="button" onclick="descargarFormatoImportarExcel()"
                                    class="btn btn-success btn-icon btn-sm btn-circle" title="Descargar formato"><i
                                        class="fa fa-download"></i></button>
                            </div>
                            <div class="col-md-11">
                                <input type="file" class="form-control form-control-sm" name="excel_producto_masivo"
                                    id="excel_producto_masivo">
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <div class="row">
                        <div class="col-md-12">
                            <button class="btn btn-sm w-100 btn-success"
                                onclick="importarServiciosProductosExcel()">Guardar</button>
                        </div>
                    </div>
                </div>
                <!--end::Modal body-->
            </div>
        </div>
        <!--end::Modal dialog-->
    </div>
    <!--Fin modal recargar masivo-->

    <!--begin::Content wrapper-->
    <div class="d-flex flex-column flex-column-fluid">
        <!--begin::Content-->
        <div id="kt_app_content" class="app-content flex-column-fluid">
            <!--begin::Content container-->
            <div id="kt_app_content_container" class="app-container container-xxlg">
                <!--begin::Card-->
                <div class="card">
                    <div class="card-header flex-wrap bg-light-info py-4">
                        <h3
                            class="card-title page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                            PRODUCTOS DE FERRETERÍA</h3>
                        <div class="card-toolbar">
                            <div class="row">
                                {{-- <div class="col-md-4">
                                    <a class="btn btn-sm fw-bold btn-danger ml-5" onclick="modalStockMasivo()"><i class="fa fa-upload"></i>Registro Stock Masivo</a>
                                </div> --}}
                                @rol(1){{-- ADMIN --}}
                                {{-- <div class="col-md-6">
                                    <a class="btn btn-sm fw-bold btn-success ml-5" onclick="modalProductoMasivo()"><i
                                            class="fa fa-upload"></i>Registro Masivo</a>
                                </div> --}}
                                <div class="col-md-6">
                                    <a class="btn btn-sm fw-bold btn-primary" onclick="modalNuevoProducto()"><i
                                            class="fa fa-plus"></i>Nuevo Producto</a>
                                </div>
                                @endrol
                                @rol(1,6)
                                    <div class="col-auto">
                                        <button type="button" class="btn btn-sm fw-bold btn-light-primary"
                                            data-bs-toggle="modal" data-bs-target="#modalCompraProducto">Ingreso por compra</button>
                                    </div>
                                @endrol
                            </div>
                        </div>
                    </div>
                    <div class="card-body py-4">
                        <div id="table_listado">

                        </div>
                    </div>
                </div>
                <!--end::Card-->
            </div>
            <!--end::Content container-->
        </div>
        <!--end::Content-->
    </div>
    <!--end::Content wrapper-->

@stop()

@section('js')
    <script src="{{ asset('assets/plugins/custom/datatables/datatables.bundle.js') }}"></script>
    <script>
        $.ajaxSetup({
            // definimos cabecera donde estarra el token y poder hacer nuestras operaciones de put,post...
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        })

        $(document).ready(function() {
            ajaxListado();
        });

        function ajaxListado() {

            let datos = {};
            $.ajax({
                url: "{{ route('producto.ajaxListado') }}",
                method: "POST",
                data: datos,
                success: function(resultado) {

                    if (resultado.estado) {
                        $('#table_listado').html(resultado.data.listado)
                    } else {

                    }
                    // Ocultar SweetAlert2 cuando la solicitud sea exitosa
                    // Swal.close();
                }
            })
        }

        function limpiarErorres() {
            $('.error-message').html('');
            $('.is-invalid').removeClass('is-invalid');
        }

        function modalNuevoProducto() {
            limpiarErorres();
            $('#div_minimo_stock').removeClass('d-none');
            $('#div_select_sucursal').addClass('d-none');

            $('#id').val(0);
            $('#nombre, #codigo, #pais_origen, #familia, #precio_venta_b, #precio_venta_c, #unidad_medida_id, #foto').val('');
            $('#foto_producto_actual').prop('hidden', true).removeAttr('src');
            $('#precio_compra').val('');
            $('#precio_venta').val('');
            $('#minimo_stock').val('');
            $('#caracteristicas').val('');
            $('#multiuso').val('');
            $('#select_sucursal_id').val(null).trigger('change');
            $('#categoria_id, #producto_servicio_id').val(null).trigger('change');
            $('#modalProducto').modal('show')
        }

        function guardarProducto() {

            let formulario = $('#formularioProducto')[0];
            let datos = new FormData(formulario); // Aquí usamos FormData

            // let datos = $('#formularioProducto').serializeArray();
            $.ajax({
                url: "{{ route('producto.guardarProducto') }}",
                method: "POST",
                data: datos,
                processData: false, // Muy importante
                contentType: false, // Muy importante
                success: function(resultado) {
                    if (resultado.estado) {
                        Swal.fire({
                            title: "EL REGISTRO FUE EXITOSO.",
                            icon: "success",
                            timer: 2000, // Se cierra en 2 segundos
                            showConfirmButton: false
                        });
                        ajaxListado();
                        $('#modalProducto').modal('hide')
                    } else {

                    }
                },
                error: function(xhr) {
                    limpiarErorres();

                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        $.each(errors, function(key, messages) {
                            let input = $('[name="' + key + '"]');
                            let errorDiv = $('#error-' + key);

                            if (input.length > 0) {
                                input.addClass('is-invalid'); // Agregar clase de error
                                errorDiv.html('<span>' + messages[0] + '</span>'); // Mostrar mensaje
                            }
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Ocurrió un error inesperado.',
                        });
                    }
                }
            });
        }

        function editarProducto(producto) {
            limpiarErorres();


            $('#div_minimo_stock').removeClass('d-none');
            $('#div_select_sucursal').addClass('d-none');


            Object.keys(producto).forEach(key => {
                let input = $(`#${key}`);

                // Saltar los inputs de tipo file
                if (input.attr('type') === 'file') {
                    return; // ignorar este campo
                }

                if (input.is(':checkbox')) {
                    // Marcar si el valor es 1, true o "on"
                    input.prop('checked', producto[key] == 1 || producto[key] === true || producto[key] === "on");
                } else if (input.is('select')) {
                    // Para selects con librerías como Select2
                    input.val(producto[key]).trigger('change');
                } else if (input.length) {
                    // Para inputs normales (text, number, email, etc.)
                    input.val(producto[key]);
                }
            });

            if (producto.foto) {
                $('#foto_producto_actual').attr('src', @json(asset('storage')) + '/' + producto.foto).prop('hidden', false);
            }

            $('#modalProducto').modal('show');
        }

        function eliminarProducto(producto) {
            Swal.fire({
                title: "Quieres eliminar " + producto.nombre,
                text: "Ya no podras recuperarlo!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Si, borrar!",
                cancelButtonText: "No, cancelar!",
                reverseButtons: true
            }).then(function(result) {
                if (result.value) {
                    $.ajax({
                        url: "{{ route('producto.eliminarProducto') }}",
                        method: "POST",
                        data: producto,
                        success: function(resultado) {
                            if (resultado.estado) {
                                ajaxListado();
                            }
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Ocurrió un error inesperado.',

                            });
                        }
                    });
                } else if (result.dismiss === "cancel") {
                    Swal.fire(
                        "Cancelado",
                        "La operacion fue cancelada",
                        "error"
                    )
                }
            });

        }
        //ADICIONAR STOCK
        function adicionarStockSucursal(producto) {

            $('#nombre_producto').html('')
            $('#tabla_stock').html('');

            $('#nombre_producto_salida').html('')
            $.ajax({
                url: "{{ route('producto.ajaxStockSucursal') }}",
                method: "POST",
                data: {
                    producto_id: producto.id
                },
                success: function(resultado) {

                    if (resultado.estado) {
                        $('#nombre_producto').html(producto.nombre);
                        $('#tabla_stock').html(resultado.data.listado);

                        $('#nombre_producto_salida').html(producto.nombre);

                        $('#modalStockSucursal').modal('show');
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Ocurrió un error inesperado.',
                        });
                    }
                },
                error: function(xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Ocurrió un error inesperado.',
                    });
                }
            })
        }

        function adicionarStockSucursalProducto(sucursal, producto) {
            $('#nombre_producto_stock').html('')
            limpiarErorres();

            $('#nombre_producto_stock').html(producto.nombre)
            $('#nombre_sucursal').val(sucursal.nombre)
            $('#producto_id').val(producto.id)
            $('#sucursal_id').val(sucursal.id)
            $('#cantidad_ingreso').val('')
            $('#descripcion').val('')
            $('#modalStockSucursalProducto').modal('show')

        }

        function guardarStockSucursal() {
            let datos = $('#formularioStockSucursal').serializeArray();
            $.ajax({
                url: "{{ route('producto.guardarStockSucursal') }}",
                method: "POST",
                data: datos,
                success: function(resultado) {
                    if (resultado.estado) {
                        Swal.fire({
                            title: "EL REGISTRO FUE EXITOSO.",
                            icon: "success",
                            timer: 2000, // Se cierra en 3 segundos
                            showConfirmButton: false
                        });
                        adicionarStockSucursal(resultado.data);
                        $('#modalStockSucursalProducto').modal('hide');
                    }
                },
                error: function(xhr) {
                    limpiarErorres();

                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        $.each(errors, function(key, messages) {
                            let input = $('[name="' + key + '"]');
                            let errorDiv = $('#error-' + key);

                            if (input.length > 0) {
                                input.addClass('is-invalid'); // Agregar clase de error
                                errorDiv.html('<span>' + messages[0] + '</span>'); // Mostrar mensaje
                            }
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Ocurrió un error inesperado.',
                        });
                    }
                }
            });
        }

        //ADICIONAR SALIDA
        function adicionarSalidaSucursalProducto(sucursal, producto) {
            $('#nombre_producto_salida').html('')
            limpiarErorres();

            $('#nombre_producto_salida').html(producto.nombre)
            $('#salida_nombre_sucursal').val(sucursal.nombre)
            $('#salida_producto_id').val(producto.id)
            $('#salida_sucursal_id').val(sucursal.id)
            $('#salida_stock').val('')
            // $('#fecha').val('')
            $('#salida_descripcion').val('')
            $('#modalSalidaSucursalProducto').modal('show')

        }

        function guardarSalidaSucursal() {
            let datos = $('#formularioSalidaSucursal').serializeArray();
            $.ajax({
                url: "{{ route('producto.guardarSalidaSucursal') }}",
                method: "POST",
                data: datos,
                success: function(resultado) {
                    if (resultado.estado) {
                        Swal.fire({
                            title: "EL REGISTRO FUE EXITOSO.",
                            icon: "success",
                            timer: 2000, // Se cierra en 3 segundos
                            showConfirmButton: false
                        });
                        adicionarStockSucursal(resultado.data);
                        $('#modalSalidaSucursalProducto').modal('hide');
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: resultado.mensaje,
                        });
                    }
                },
                error: function(xhr) {
                    limpiarErorres();

                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        $.each(errors, function(key, messages) {
                            let input = $('[name="' + key + '"]');
                            let errorDiv = $('#error-' + key);

                            if (input.length > 0) {
                                input.addClass('is-invalid'); // Agregar clase de error
                                errorDiv.html('<span>' + messages[0] + '</span>'); // Mostrar mensaje
                            }
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Ocurrió un error inesperado.',
                        });
                    }
                }
            });
        }

        //TRANFERENCIA SUCURSALES
        function transferenciaSucursal(producto) {
            $('#nombre_producto_transferencia').html('')
            $('#mensaje-salida').html('')
            limpiarErorres();

            $('#nombre_producto_transferencia').html(producto.nombre)
            datos = {
                producto_id: producto.id
            }
            $.ajax({
                url: "{{ route('producto.ajaxFormTransferencia') }}",
                method: "POST",
                data: datos,
                success: function(resultado) {
                    if (resultado.estado) {
                        $('#formulario_transferencia').html(resultado.data.formulario)
                        // Re-inicializamos Select2 en los nuevos selects
                        $('#sucursal1_id, #sucursal2_id').select2({
                            dropdownParent: $('#modalTransferenciaSucursal')
                        });

                        // Configuramos el evento después de insertar el HTML
                        configurarEventoSucursal();

                        $('#modalTransferenciaSucursal').modal('show')
                    }
                }
            });
        }

        function configurarEventoSucursal() {
            const selectSucursal1 = $('#sucursal1_id');
            const selectSucursal2 = $('#sucursal2_id');

            // Guardamos las opciones originales por única vez
            const opcionesSucursal2 = selectSucursal2.html();

            // Evento cuando se selecciona una sucursal de salida
            selectSucursal1.off('select2:select').on('select2:select', function(e) {
                const sucursalSeleccionada = e.params.data.id;

                // Restauramos las opciones originales
                selectSucursal2.html(opcionesSucursal2);

                // Removemos la opción seleccionada en sucursal1 del select sucursal2
                selectSucursal2.find('option[value="' + sucursalSeleccionada + '"]').remove();

                // Refrescamos Select2
                selectSucursal2.val(null).trigger('change');
            });
        }

        function guardarTransferenciaSucursal() {
            const formulario = $('#formularioTransferenciaSucursal');
            if (!formulario[0].reportValidity()) return;
            let datos = formulario.serializeArray();
            $.ajax({
                url: "{{ route('producto.guardarTransferenciaSucursal') }}",
                method: "POST",
                data: datos,
                success: function(resultado) {
                    if (resultado.estado) {
                        Swal.fire({
                            title: "EL REGISTRO FUE EXITOSO.",
                            icon: "success",
                            timer: 2000, // Se cierra en 2 segundos
                            showConfirmButton: false
                        });
                        ajaxListado();
                        $('#modalTransferenciaSucursal').modal('hide')
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: resultado.mensaje,
                        });
                    }
                },
                error: function(xhr) {
                    limpiarErorres();

                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        $.each(errors, function(key, messages) {
                            let input = $('[name="' + key + '"]');
                            let errorDiv = $('#error-' + key);

                            if (input.length > 0) {
                                input.addClass('is-invalid'); // Agregar clase de error
                                errorDiv.html('<span>' + messages[0] + '</span>'); // Mostrar mensaje
                            }
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Ocurrió un error inesperado.',
                        });
                    }
                }
            });
        }

        //REPORTES
        function obtenerReporte(producto) {
            limpiarErorres();

            $('#ingreso_producto_id').val(producto.id)
            $('#ingreso_fecha_ini').val('')
            $('#ingreso_fecha_fin').val('')
            $('#ingreso_tipo').val(null).trigger('change')
            $('#salida_producto_id').val(producto.id)
            $('#salida_fecha_ini').val('')
            $('#salida_fecha_fin').val('')
            $('#salida_tipo').val(null).trigger('change')
            $('#modalReporte').modal('show')
        }

        //EXCEL
        function modalProductoMasivo() {
            $('#excel_producto_masivo').val('');
            $('#modalRegistroMasivo').modal('show');
        }

        function descargarFormatoImportarExcel() {
            // Mostrar SweetAlert2 antes de enviar la solicitud
            Swal.fire({
                title: 'Generando Excel...',
                text: 'Por favor espera mientras generamos el archivo.',
                allowOutsideClick: false, // Evitar que se cierre al hacer clic fuera
                didOpen: () => {
                    Swal.showLoading(); // Mostrar el spinner de carga
                }
            });

            $.ajax({
                url: "{{ route('producto.descargarFormatoImportarExcel') }}",
                method: "POST",
                // data: datos,
                xhrFields: {
                    responseType: 'blob' // Esto le dice a jQuery que espere un archivo binario (PDF)
                },
                success: function(data, status, xhr) {
                    // // Ocultar SweetAlert2 cuando la solicitud sea exitosa
                    Swal.close();

                    // Assume `data` contains the binary response from the server
                    var blob = new Blob([data], {
                        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                    });
                    var link = document.createElement('a');
                    link.href = window.URL.createObjectURL(blob);
                    link.download = 'ImportarServiciosProductos.xlsx'; // Nombre del archivo Excel
                    document.body.appendChild(link); // Required for Firefox
                    link.click();
                    document.body.removeChild(link);
                },
                error: function(xhr, status, error) {
                    // Mostrar error si algo falla
                    Swal.fire({
                        title: 'Error',
                        text: 'No se pudo generar el EXCEL. Inténtalo de nuevo.',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                }
            });
        }

        function importarServiciosProductosExcel() {

            $('#boton_importar_datos_excel').prop('disabled', true);

            if ($("#formulario_importar_servicios_productos_excel")[0].checkValidity()) {
                let datos = new FormData($("#formulario_importar_servicios_productos_excel")[0]);
                $.ajax({
                    url: "{{ route('producto.importarServiciosProductosExcel') }}",
                    method: "POST",
                    data: datos,
                    contentType: false,
                    processData: false,
                    success: function(data) {

                        if (data.estado === 'success') {
                            Swal.fire({
                                icon: 'success',
                                title: "EXITO!",
                                text: "SE REGISTRO CON EXITO",
                            })
                            $('#modalRegistroMasivo').modal('hide');
                        } else if (data.estado === 'warning') {

                            // Supongamos que `datosErroneos` es tu array con las observaciones
                            const datosErroneos = data.errores;

                            // Crea un string HTML a partir del array
                            const erroresHtml = datosErroneos.map(error =>
                                `<li>${error.texto} en el fila [ ${error.fila} ]</li>`).join('');

                            Swal.fire({
                                icon: 'warning',
                                title: data.titulo,
                                text: data.text,
                                html: `
                                    SE REGISTRÓ, PERO HAY OBSERVACIONES:<br>
                                    <ul>${erroresHtml}</ul>
                                `,
                            })

                            $('#modalRegistroMasivo').modal('hide');

                        } else if (data.estado === 'error') {
                            Swal.fire({
                                icon: 'error',
                                title: "ERROR!",
                                text: data.text,
                            })
                            $('#modalRegistroMasivo').modal('hide');
                        }

                        ajaxListado();

                        $('#boton_importar_datos_excel').prop('disabled', false);
                    }
                })

            } else {
                $("#formulario_importar_servicios_productos_excel")[0].reportValidity();
            }
        }
    </script>
@endsection
