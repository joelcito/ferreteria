@extends('layouts.app')
@section('css')
<link href="{{ asset('assets/plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet" type="text/css" />
@endsection
@section('metadatos')
<meta name="csrf-token" content="{{ csrf_token() }}" />
@endsection
@section('content')


<!--end::Modal - New Card-->
<div class="modal fade" id="modal_add_series_venta" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-700px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">Listado de productos con el mismo nombre <span id="nombre-add-producto-serie"
                        class="text-info"></span></h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>
            <div class="modal-body scroll-y">
                <div style="overflow-x:auto;">
                    <table class="table table-row-dashed" id="tabla-add-nuevas-series">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nombre</th>
                                <th>Serie</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
        <!--end::Modal content-->
    </div>
    <!--end::Modal dialog-->
</div>
<!--end::Modal - New Card-->

<!--end::Modal - New Card-->
<div class="modal fade" id="modal_lista_series" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-500px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">Listado de series adjuntos</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>
            <div class="modal-body scroll-y">
                <div class="row">
                    <div class="col-md-12">
                        <input type="hidden" name="nombre_producto_buscar_serie" id="nombre_producto_buscar_serie">
                        <button class="btn btn-success btn-sm w-100" onclick="agregarMasMismoSerie()">Agregar</button>
                    </div>
                </div>
                <div style="overflow-x:auto;">
                    <table class="table table-row-dashed">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Serie</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="table-series-adjuntas"></tbody>
                    </table>
                </div>
            </div>
        </div>
        <!--end::Modal content-->
    </div>
    <!--end::Modal dialog-->
</div>
<!--end::Modal - New Card-->

<!--end::Modal - New Card-->
<div class="modal fade" id="modal_new_cliente" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-900px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">Formulario de Cliente</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>
            <div class="modal-body scroll-y">
                <form id="formulario_new_cliente">
                    <div class="row">
                        <div class="col-md-3">
                            <label class="fs-6 fw-semibold form-label mb-2 required">Nombres</label>
                            <input type="text" class="form-control fw-bold form-control-solid"
                                name="nombres_cliente_new_usuaio_empresa" id="nombres_cliente_new_usuaio_empresa"
                                required>
                        </div>
                        <div class="col-md-3">
                            <label class="fs-6 fw-semibold form-label mb-2">Ap Paterno</label>
                            <input type="text" class="form-control fw-bold form-control-solid"
                                name="ap_paterno_cliente_new_usuaio_empresa" id="ap_paterno_cliente_new_usuaio_empresa">
                        </div>
                        <div class="col-md-3">
                            <label class="fs-6 fw-semibold form-label mb-2">Ap Materno</label>
                            <input type="text" class="form-control fw-bold form-control-solid"
                                name="ap_materno_cliente_new_usuaio_empresa" id="ap_materno_cliente_new_usuaio_empresa">
                        </div>
                        <div class="col-md-3">
                            <label class="fs-6 fw-semibold form-label mb-2">Numero de Celular</label>
                            <input type="number" class="form-control fw-bold form-control-solid"
                                name="num_ceular_cliente_new_usuaio_empresa" id="num_ceular_cliente_new_usuaio_empresa">
                        </div>
                    </div>
                    <div class="row mt-5">
                        <div class="col-md-2">
                            <label class="fs-6 fw-semibold form-label mb-2">Cedula</label>
                            <input type="number" class="form-control fw-bold form-control-solid"
                                name="cedula_cliente_new_usuaio_empresa" id="cedula_cliente_new_usuaio_empresa">
                        </div>
                        <div class="col-md-2">
                            <label class="fs-6 fw-semibold form-label mb-2">Complemento</label>
                            <input type="number" class="form-control fw-bold form-control-solid"
                                name="complemento_cliente_new_usuaio_empresa"
                                id="complemento_cliente_new_usuaio_empresa">
                        </div>
                        <div class="col-md-2">
                            <label class="fs-6 fw-semibold form-label mb-2">Nit</label>
                            <input type="number" class="form-control fw-bold form-control-solid"
                                name="nit_cliente_new_usuaio_empresa" id="nit_cliente_new_usuaio_empresa">
                        </div>
                        <div class="col-md-3">
                            <label class="fs-6 fw-semibold form-label mb-2">Razon Social</label>
                            <input type="text" class="form-control fw-bold form-control-solid"
                                name="razon_social_cliente_new_usuaio_empresa"
                                id="razon_social_cliente_new_usuaio_empresa">
                        </div>
                        <div class="col-md-3">
                            <label class="fs-6 fw-semibold form-label mb-2">Correo</label>
                            <input type="text" class="form-control fw-bold form-control-solid"
                                name="correo_cliente_new_usuaio_empresa" id="correo_cliente_new_usuaio_empresa">
                        </div>
                    </div>
                    <div class="row mt-5">
                        <div class="col-md-12">
                            <button type="button" class="btn btn-success w-100 btn-sm"
                                onclick="guardarClienteEmpresa()">Agregar Usuario</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <!--end::Modal content-->
    </div>
    <!--end::Modal dialog-->
</div>
<!--end::Modal - New Card-->

<!--begin::Modal - Add task-->
<div class="modal fade" id="modalAperturaCaja" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        @include('caja.components.formularioAperturaCaja')
    </div>
    <!--end::Modal dialog-->
</div>
<!--end::Modal - Add task-->


<!--begin::Modal - Add task-->
<div class="modal fade" id="modalCerrarCaja" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        @include('caja.components.formularioCerrarCaja', ['cajaAbierta' => $cajaAbierta])
    </div>
    <!--end::Modal dialog-->
</div>
<!--end::Modal - Add task-->


<!--end::Modal - New Card-->
<div class="modal fade" id="modal_lista_accesorios" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-600px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">AGREGAR ACCESORIOS</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                    <i class="ki-duotone ki-cross fs-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                </div>
            </div>
            <div class="modal-body scroll-y">
                <div class="row">
                    <div class="col-md-12">
                        <label class="fs-6 fw-semibold form-label mb-2 required">PRODUCTO</label>
                        <input type="text" class="form-control fw-bold form-control-solid"
                            name="nombre_producto_agregar" id="nombre_producto_agregar" readonly>
                    </div>
                </div>
                <div class="row mt-5">
                    <div class="col-md-12">
                        <div id="tabla_accesorios"></div>
                    </div>
                </div>
            </div>
        </div>
        <!--end::Modal content-->
    </div>
    <!--end::Modal dialog-->
</div>
<!--end::Modal - New Card-->


@if ($cajaAbierta)
<div class="d-flex flex-column flex-column-fluid">
    <!--begin::Content-->
    <div id="kt_app_content" class="app-content flex-column-fluid">
        <!--begin::Content container-->
        <div id="kt_app_content_container" class="app-container container-xxlg">
            <!--begin::Card-->
            <div class="card">
                <div class="card-body py-4">
                    <div class="row">
                        <div class="col-md-10">
                            <h1
                                class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                                Formulario de Venta</h1>
                        </div>
                        <div class="col-md-2">
                            <a class="btn btn-sm fw-bold btn-danger w-100" onclick="modalCerrarCaja()"><i
                                    class="fa fa-plus"></i>Cerrer Caja</a>
                        </div>
                    </div>
                    <hr>
                    <div id="tabla_clientes">
                    </div>
                    <hr>
                    <div id="tabla_ventas">
                        <form id="formulario_venta">
                            <div class="row">
                                <div class="col-md-11">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <label class="required fw-semibold fs-6 mb-2">Producto / Servicio</label>
                                            <select name="serivicio_id_venta" id="serivicio_id_venta"
                                                class="form-control form-control-sm" onchange="identificaSericio(this)"
                                                required>
                                                <option value="">SELECCIONE</option>
                                                @foreach ($servicios as $s)
                                                <option value="{{ $s }}">{{ $s->nombre." | ".$s->numero_serie }}
                                                </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3 visualizacion_m2">
                                            <div class="row">
                                                <div class="col-md">
                                                    <label class="required fw-semibold fs-6 mb-2">Cantidad</label>
                                                    <input type="text" class="form-control form-control-sm"
                                                        id="cantidad_venta" name="cantidad_venta" required
                                                        onchange="calcularPrecioTotal()">
                                                </div>
                                                <div class="col-md input-garantia">
                                                    <label class="required fw-semibold fs-6 mb-2">Garantia (Mes)</label>
                                                    <input type="text" class="form-control form-control-sm"
                                                        id="dias_garantia_venta" name="dias_garantia_venta"
                                                        onchange="calcularPrecioTotal()">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-2 visualizacion_m2">
                                            <label class="required fw-semibold fs-6 mb-2">Stock en Sucursal</label>
                                            <input type="text" class="form-control form-control-sm" id="stock_sucursal"
                                                name="stock_sucursal" required readonly>
                                        </div>
                                        <div class="col-md-2 visualizacion_m2">
                                            <label class="required fw-semibold fs-6 mb-2">Precio</label>
                                            <input type="text" class="form-control form-control-sm" id="precio_venta"
                                                name="precio_venta" onchange="calcularPrecioTotal()" required>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="required fw-semibold fs-6 mb-2">Total</label>
                                            <input type="number" class="form-control form-control-sm" id="total_venta"
                                                name="total_venta" value="0" min="1" required readonly>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-1 d-flex align-items-end">
                                    <div class="d-flex justify-content-center gap-2 w-100">
                                        {{-- <button class="btn btn-info btn-circle btn-sm btn-icon" type="button"
                                            onclick="modalAgregarProducto()" title="Agregar Producto">
                                            <i class="fa fa-cubes"></i> +
                                        </button> --}}
                                        {{-- <button class="btn btn-primary btn-circle btn-sm btn-icon" type="button"
                                            onclick="mostraBloqueMasDatosProdcuto()" title="Mostrar más opción">
                                            <i class="fa fa-note-sticky"></i> +
                                        </button> --}}
                                        <button class="btn btn-success btn-circle btn-sm btn-icon" type="button"
                                            onclick="agregarProducto()" title="Agregar al Carro de compras"
                                            id="boton-agrega-producto">
                                            <i class="fa fa-xs fa-shopping-cart"></i> +
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="row" style="display: none;" id="bloque_mas_datos_productos">
                                <div class="col-md-6">
                                    <label class="fw-semibold fs-6 mb-2">Descripcion Adicional</label>
                                    <textarea class="form-control form-control-sm" name="descripcion_adicional"
                                        id="descripcion_adicional" cols="30" rows="1"></textarea>
                                </div>
                                <div class="col-md-3">
                                    <label class=" fw-semibold fs-6 mb-2">Numero Serie</label>
                                    <input type="number" class="form-control form-control-sm" id="numero_serie"
                                        name="numero_serie" min="1">
                                </div>
                                <div class="col-md-3">
                                    <label class=" fw-semibold fs-6 mb-2">Codigo Imei</label>
                                    <input type="number" class="form-control form-control-sm" id="codigo_imei"
                                        name="codigo_imei" min="1">
                                </div>
                            </div>
                        </form>
                        <hr>
                        <div id="tabla_detalles">
                            <h2 class="text-center">CARRITO DE COMPRAS</h2>
                            <div class="table-responsive" style="max-width: 100%; overflow-x: auto;">
                                <table id="carrito" class="table align-middle table-row-dashed fs-6 gy-5">
                                    <thead>
                                        <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                            <th>Producto</th>
                                            <th>Nro Serie</th>
                                            <th>Precio</th>
                                            <th>Cantidad </th>
                                            <th>Garantia</th>
                                            <th>Total</th>
                                            <th>Descuento</th>
                                            <th>Sub Total</th>
                                            <th>Accesorios</th>
                                            <th>Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody class="text-gray-600 fw-semibold">
                                        <!-- Aquí se agregarán las filas del carrito -->
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="7">Descuento Adicional</th>
                                            <th colspan="3">Monto Total</th>
                                        </tr>
                                        <tr>
                                            <td colspan="7">
                                                <input class="form-control form-control-sm" name="descuento_adicional"
                                                    id="descuento_adicional" type="number" value="0"
                                                    onchange="ejecutarDescuentoAdicional()">
                                            </td>
                                            <td colspan="3">
                                                <input class="form-control form-control-sm" name="monto_total"
                                                    id="monto_total" type="number" readonly value="0">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td colspan="10">
                                                <input class="form-control form-control-sm"
                                                    name="descripcion_adicional_total" id="descripcion_adicional_total"
                                                    type="text" placeholder="Descripcion adicional de la venta">
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                        <hr>
                        {{-- @dd($cotizacionJson, $cotizacion) --}}
                        {{-- @php
                            $cliente_id = $cotizacion->cliente;
                            $cliente = App\Models\Cliente::find($cliente_id);
                        @endphp --}}
                        <div class="row" id="bloque_seleccionar_cliente">
                            {{-- @if ($cliente)
                            <div class="col-md-11">
                                <button class="btn btn-info btn-sm w-100" onclick="mostrarFormularioClientes()"><span id="nombre_cliente">{{ $cliente->nombres." ".$cliente->ap_paterno." ".$cliente->ap_materno }}</span> <i
                                        class="fa fa-user-alt"></i></button>
                                <input type="text" name="cliente_id_escogido" id="cliente_id_escogido" value="{{ $cliente->id }}" >
                            </div>
                            @else --}}
                            <div class="col-md-11">
                                <button class="btn btn-info btn-sm w-100" onclick="mostrarFormularioClientes()"><span id="nombre_cliente"></span> <i
                                        class="fa fa-user-alt"></i></button>
                                <input type="hidden" name="cliente_id_escogido" id="cliente_id_escogido">
                            </div>
                            {{-- @endif --}}
                            <div class="col-md-1">
                                <button title="Mostrar carro de compras" class="btn btn-dark btn-sm btn-circle btn-icon" onclick="mostrarCarritoVentas()"><i class="fa fa-shopping-basket"></i></button>
                                <button title="Agregar cliente" class="btn btn-primary btn-sm btn-circle btn-icon" onclick="modalAgregarCliente()"><i class="fa fa-user-plus"></i></button>
                            </div>
                        </div>
                        <form id="formulario_cliente_escogido" style="display: none">
                            <div class="row">
                                <div class="col-md-3">
                                    <label class="fs-6 fw-semibold form-label mb-2">Cedula / Nit</label>
                                    <input type="number" class="form-control form-control-sm buscar-persona"
                                        name="nit_escogido" id="nit_escogido">
                                </div>
                                <div class="col-md-3">
                                    <label class="fs-6 fw-semibold form-label mb-2">Nombre</label>
                                    <input type="text" class="form-control form-control-sm buscar-persona"
                                        name="nombre_escogido" id="nombre_escogido">
                                </div>
                                <div class="col-md-3">
                                    <label class="fs-6 fw-semibold form-label mb-2">Ap Paterno</label>
                                    <input type="text" class="form-control form-control-sm buscar-persona"
                                        name="ap_paterno_escogido" id="ap_paterno_escogido">
                                </div>
                                <div class="col-md-3">
                                    <label class="fs-6 fw-semibold form-label mb-2">Ap Materno</label>
                                    <input type="text" class="form-control form-control-sm buscar-persona"
                                        name="ap_materno_escogido" id="ap_materno_escogido">
                                </div>
                            </div>
                        </form>
                        <div id="tabla-clientes-buscados">

                        </div>
                    </div>
                    <hr>
                    {{-- <div class="row" id="bloque-botones-emisiones" style="display: none">
                        <div class="col-md-12">
                            <button class="btn btn-dark w-100 btn-sm" onclick="escogerVentaTipo('RECIBO')">TICKED
                                RECEPCION</button>
                        </div>
                        <div class="col-md-6">
                            <button class="btn btn-success w-100 btn-sm"
                                onclick="escogerVentaTipo('FACTURA')">FACTURA</button>
                        </div>
                    </div>
                    <hr> --}}
                    <div class="row" id="bloque_recibo">
                        <div class="col-md-12 bg-light-success">
                            <div class="row">
                                <div class="col-md-12">
                                    <h2 class="text-center text-success">DATOS DE VENTA Y PAGO</h2>
                                </div>
                            </div>
                            <form id="formularioGeneraRecibo">
                                <div class="row">
                                    <div class="col-md-2">
                                        <label class="required">Tipo Pago</label>
                                        <select name="tipo_pago_pagado_recibo" id="tipo_pago_pagado_recibo"
                                            class="form-control form-control-sm" onchange="validarCamposRecibo(1)">
                                            <option value="">Seleccione</option>
                                            @foreach ($tipoPagos as $tipoPago)
                                            <option data-tipo="{{ $tipoPago->estado }}" value="{{$tipoPago->id}}"> {{
                                                ($tipoPago->estado == "QR")? $tipoPago->banco." (".$tipoPago->estado.")"
                                                : $tipoPago->estado }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    {{-- <div class="col-md-2">
                                        <label class="required">Realizara algun Pago?</label>
                                        <div class="d-flex align-items-center mt-3">
                                            <label class="form-check form-check-custom form-check-solid me-3"> --}}
                                                <input class="form-check-input h-20px w-20px" type="checkbox"
                                                    name="realizo_pago_recibo" value="pago" id="realizo_pago_recibo"
                                                    style="display: none" />
                                                {{-- <span class="form-check-label fw-semibold">Realizo un
                                                    pago</span>
                                            </label>
                                        </div>
                                    </div> --}}
                                    <div class="col-md-2">
                                        <label class="required">Monto a Pagar</label>
                                        <input type="number" class="form-control form-control-sm"
                                            id="monto_pagado_recibo" name="monto_pagado_recibo" value="0"
                                            onkeyup="caluclarCambioRecibo(this, 1)" min="1">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="required">Cambio</label>
                                        <input type="number" class="form-control form-control-sm" readonly
                                            id="cambio_pagado_recibo" name="cambio_pagado_recibo" value="0">
                                    </div>

                                    <div class="col-md-3">
                                        <label class="required">Monto Total Venta</label>
                                        <input type="number" class="form-control form-control-sm bg-success text-white"
                                            readonly id="monto_total_pagado_recibo" name="monto_total_pagado_recibo"
                                            value="0">
                                    </div>


                                    <div class="col-md-3">
                                        <label class="required">Vendedor</label>
                                        <select name="usuario_vendedor_id" id="usuario_vendedor_id"
                                            class="form-select form-select-sm" required>
                                            <option value="">Seleccione</option>
                                            @foreach ($vendedores as $vendedor)
                                            <option @selected($cotizacionJson['vendedor'] == $vendedor->id) value="{{ $vendedor->id }}"> {{ $vendedor->nombres." ".$vendedor->ap_paterno." ".$vendedor->ap_materno }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="row mt-5">
                                    <div class="col-md-2">
                                        <label class="">Tipo Pago</label>
                                        <select name="tipo_pago_pagado_recibo_2" id="tipo_pago_pagado_recibo_2"
                                            class="form-control form-control-sm" onchange="validarCamposRecibo(2)">
                                            <option value="">Seleccione</option>
                                            @foreach ($tipoPagos as $tipoPago)
                                            <option data-tipo="{{ $tipoPago->estado }}" value="{{$tipoPago->id}}"> {{
                                                ($tipoPago->estado == "QR")? $tipoPago->banco." (".$tipoPago->estado.")"
                                                : $tipoPago->estado }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="">Monto a Pagar</label>
                                        <input type="number" class="form-control form-control-sm"
                                            id="monto_pagado_recibo_2" name="monto_pagado_recibo_2" value="0"
                                            onkeyup="caluclarCambioRecibo(this, 2)">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="">Cambio</label>
                                        <input type="number" class="form-control form-control-sm" readonly
                                            id="cambio_pagado_recibo_2" name="cambio_pagado_recibo_2" value="0">
                                    </div>

                                </div>
                            </form>
                            <div class="row mt-3">
                                {{-- <div class="col-md">
                                    <button class="btn btn-sm w-100 btn-primary"
                                        onclick="emitirDocumento('COTIZACION')">
                                        <i class="fa fa-spinner fa-spin" style="display:none;"></i>Generar
                                        Cotizacion</button>
                                </div> --}}
                                <div class="col-md">
                                    {{-- <button class="btn btn-sm w-100 btn-success"
                                        onclick="emitirDocumento('RECIBO')" id="boton_enviar_recibo"> <i
                                            class="fa fa-spinner fa-spin" style="display:none;"></i>Enviar</button> --}}
                                    <button class="btn btn-sm w-100 btn-success" onclick="emitirRecibo()"
                                        id="boton_enviar_recibo"> <i class="fa fa-spinner fa-spin"
                                            style="display:none;"></i>Enviar</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!--end::Card body-->
            </div>
            <!--end::Card-->
        </div>
        <!--end::Content container-->
    </div>
    <!--end::Content-->
</div>
@else
<!--begin::Content wrapper-->
<div class="d-flex flex-column flex-column-fluid">
    <div id="kt_app_content" class="app-content flex-column-fluid">
        <!--begin::Content container-->
        <div id="kt_app_content_container" class="app-container container-xxlg">
            <!--begin::Card-->
            <div class="card">
                <div class="card-header flex-wrap py-4">
                    <h3
                        class="card-title page-heading d-flex text-danger fw-bold fs-3 flex-column justify-content-center my-0">
                        NO SE APERTURO LA CAJA</h3>
                    <div class="card-toolbar">
                        @if ($cajaAbierta)
                        <a class="btn btn-sm fw-bold btn-danger" onclick="modalCerrarCaja()"><i
                                class="fa fa-plus"></i>Cerrer Caja</a>
                        @else
                        <a class="btn btn-sm fw-bold btn-success" onclick="modalAperturaCaja()"><i
                                class="fa fa-plus"></i>Abrir Caja</a>
                        @endif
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
@endif

@stop()

@section('js')
<script src="{{ asset('assets/plugins/custom/datatables/datatables.bundle.js') }}"></script>
<script>
    $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        })

        var arrayProductos           = [];
        var arrayProductosAccesorios = {};
        var arrayPagos               = [];
        var table;
        var arrayProductoCar    = [];
        var arrayProductoSeries = {};

        let cotizacionData      = @json($cotizacionJson);
        arrayProductoCar = normalizarCarrito(cotizacionData.carrito);
        arrayProductoSeries = generarSeries(arrayProductoCar);

        $(document).ready(function() {

            $("#serivicio_id_venta, #documento_sector_siat_id_new_servicio, #actividad_economica_siat_id_new_servicio, #producto_servicio_siat_id_new_servicio, #unidad_medida_siat_id_new_servicio, #facturacion_datos_tipo_metodo_pago, #facturacion_datos_tipo_moneda, #tipo_documento")
                .select2();

            // Inicializa el DataTable
            table = $('#carrito').DataTable({
                // rowId: function(row) {
                //     return 'producto-' + row[10];
                // },
                lengthMenu: [10, 25, 50, 100], // Opciones de longitud de página
                // dom: '<"dt-head row"<"col-md-6"l><"col-md-6"f>><"clear">t<"dt-footer row"<"col-md-5"i><"col-md-7"p>>', // Use dom for basic layout
                dom: '<"dt-head row"><"clear">t', // Use dom for basic layout
                language: {
                    paginate: {
                        first: 'Primero',
                        last: 'Último',
                        next: 'Siguiente',
                        previous: 'Anterior'
                    },
                    search: 'Buscar:',
                    lengthMenu: 'Mostrar _MENU_ registros por página',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                    emptyTable: 'No hay datos disponibles'
                },
                order: [],
                responsive: true
            });


            let debounceTimer;
            $('.buscar-persona').on('keyup', function() {

                //ajaxListadoClientes();
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function() {
                    ajaxListadoClientes();
                }, 300); // Espera 300 ms antes de ejecutar la función
            });


            $('input[name="uso_cafc"]').on('change', function() {
                verificarRadioSeleccionado();
            });

            @php
                $cliente_id = $cotizacion->cliente;
                $cliente = App\Models\Cliente::find($cliente_id);
            @endphp
            @if ($cliente)
                $('#nombre_cliente').text('{{ $cliente->nombres." ".$cliente->ap_paterno." ".$cliente->ap_materno }}')
                $('#cliente_id_escogido').val({{ $cliente->id }})
            @else
                $('#nombre_cliente').text('SELECCIONAR CLIENTE')
                $('#cliente_id_escogido').val(null)
            @endif


            if (typeof cotizacionData !== 'undefined' && cotizacionData?.carrito) {

                arrayProductoCar = normalizarCarrito(cotizacionData.carrito);
                arrayProductoSeries = generarSeries(arrayProductoCar);

                console.log(
                    cotizacionData,
                    arrayProductoCar,
                    arrayProductoSeries
                );

                cargarCarritoEnTabla(arrayProductoCar);

                // AGREGAMOS LOS ACCESORIOS
                let aces = cotizacionData.accesorios;
                Object.entries(aces).forEach(([key, value]) => {
                    value.forEach(e => {
                        agregarAccesorio(key, e.id, e.nombre);
                    });
                });

            }

            tableAddSeries = $('#tabla-add-nuevas-series').DataTable({
                lengthMenu: [10, 25, 50, 100],
                dom: '<"dt-head row"<"col-md-6"l><"col-md-6"f>>rt<"dt-footer row"<"col-md-5"i> <"col-md-7"p>>',
                language: {
                    paginate: {
                        first: 'Primero',
                        last: 'Último',
                        next: 'Siguiente',
                        previous: 'Anterior'
                    },
                    search: 'Buscar:',
                    lengthMenu: 'Mostrar _MENU_ registros por página',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                    emptyTable: 'No hay datos disponibles'
                },
                order: [],
                responsive: true
            });

        });

        function ajaxListadoServicios() {
            let datos = {}
            $.ajax({
                url: "{{ url('factura/ajaxListadoServicios') }}",
                method: "POST",
                data: datos,
                success: function(data) {
                    if (data.estado === 'success') {
                        $('#tabla_clientes').html(data.listado)
                    } else {

                    }
                }
            })
        }

        function identificaSericio(selected) {

            if (selected.value != '') {
                var json = JSON.parse(selected.value);

                console.log(json);

                let cantidad_venta = 1;
                let precio_venta   = json.precio_venta;
                let numero_serie   = json.numero_serie;
                let stock          = json.stock;
                let garantia       = json.garantia;

                $('#cantidad_venta').val(cantidad_venta);
                $('#precio_venta').val((cantidad_venta * precio_venta));
                $('#total_venta').val(precio_venta * cantidad_venta);
                $('#numero_serie').val(numero_serie);
                $('#stock_sucursal').val(stock);
                $('#dias_garantia_venta').val(garantia);

                if (parseInt(stock) > 0) {
                    $("#stock_sucursal").addClass("is-valid").removeClass("is-invalid");
                    $('#boton-agrega-producto').attr('disabled', false)
                } else {
                    $("#stock_sucursal").addClass("is-invalid").removeClass("is-valid");
                    $('#boton-agrega-producto').attr('disabled', true)
                }

                if(json.numero_serie){
                    $('.input-garantia').show('toggle')
                }else{
                    $('.input-garantia').hide('toggle')
                }
            }
        }

        function agregaProductoArma(
            servicioDatos,
            precio,
            cantidad,
            descripcion_adicional,
            monto_total,
            codigo_imei,
            garantia
        ){

            let id            = servicioDatos.id;
            var filaExistente = table.row("#producto-" + id);

            var precio   = parseFloat(precio).toFixed(2);
            var cantidad = parseFloat(cantidad);

            var total    = parseFloat(precio * cantidad).toFixed(2);
            var subTotal = (precio * cantidad) - 0;

            var descripcion_adicional = descripcion_adicional;
            var monto_total           = monto_total;

            var numero_serie = servicioDatos.numero_serie;

            var codigo_imei = codigo_imei;
            var garantia    = garantia;

            let servicio = {
                servicio_id          : servicioDatos.id,
                descripcion          : servicioDatos.nombre,
                precio               : parseFloat(precio).toFixed(2),
                numero_serie         : numero_serie,
                numero_imei          : codigo_imei,
                empresa_id           : servicioDatos.empresa_id,
                cantidad             : parseFloat(cantidad),
                total                : parseFloat(total).toFixed(2),
                descuento            : parseFloat(0).toFixed(2),
                subTotal             : parseFloat(subTotal.toFixed(2)),
                descripcion_adicional: descripcion_adicional,
                garantia             : garantia
            }

            if (filaExistente.node()) {
                console.log("ENTRE POR VERDAD!!!!");
            } else {
            var subTotal = (precio * cantidad).toFixed(2);

            let btnSeries = `<button class="btn btn-icon btn-primary btn-circle btn-sm"
                onclick="modalVerSerienAdjuntas('${servicioDatos.nombre}')" title="Ver Series">
                <i class="fa fa-eye"></i>
            </button>`;

            let btnAccesorios = `<button class="btn btn-icon btn-info btn-circle btn-sm" data-id="${id}"
                data-nombre="${servicioDatos.nombre}" onclick="modalAgregarAccesorios(this)" title="Agregar Accesorios">
                <i class="fa fa-plus"></i>
            </button>`;

            let btnEliminar = `<button class='eliminar btn btn-icon btn-danger btn-circle btn-sm' title='Eliminar del carro'
                onclick='eliminarItem(${id})'>
                <i class='fa fa-trash'></i>
            </button>`;

            // ++++++++++++++++++ AQUI COMENZAMOS EL AGRUPADO ++++++++++++++++++
            let key = servicio.descripcion;

            // 🔹 Si no existe el grupo → lo creas
            if (!arrayProductoSeries[key]) {
                arrayProductoSeries[key] = [];

                // 👉 PRIMERA VEZ: agregar a tabla
                table.row.add([
                servicioDatos.nombre + " " + descripcion_adicional,
                numero_serie,
                `<input class="form-control form-control-sm" value="${precio}" onchange="modificarPrecio(this, '${key}')" />`,
                "<span class='cantidad'>" + cantidad + "</span>",
                `<input class="form-control form-control-sm" value="${garantia}" onchange="modificarGarantia(this, '${key}')" />`,
                "<span class='total'>" + total + "</span>",
                '<input class="form-control form-control-sm" type="text" name="descuento_' + id + '" id="descuento_' + id + '" value="0" onchange="ejecutarDescuento(this)">',
                "<span class='subTotal'>" + subTotal + "</span>",
                "<div id='contenedor_accesorio_" + id + "'></div>",
                btnSeries + btnAccesorios + btnEliminar
                ]).node().id = 'producto-' + id;

                table.draw(false);


            } else {

                let grupo = arrayProductoSeries[key];
                let idFila = grupo[0].servicio_id;
                let filaNode = $(table.rows().nodes()).filter('#producto-' + idFila);

                if (filaNode.length) {

                    let filaDT = table.row(filaNode);
                    let data = filaDT.data();

                    let cantidadActual = parseFloat($(data[3]).text());
                    let totalActual = parseFloat($(data[5]).text());
                    let subTotalActual = parseFloat($(data[7]).text());

                    let cantidadNueva = parseFloat(servicio.cantidad);
                    let totalNuevo = parseFloat(servicio.total);
                    let subTotalNuevo = parseFloat(servicio.subTotal);

                    let nuevaCantidad = cantidadActual + cantidadNueva;
                    let nuevoTotal = totalActual + totalNuevo;
                    let nuevoSubTotal = subTotalActual + subTotalNuevo;

                    data[3] = "<span class='cantidad'>" + nuevaCantidad + "</span>";
                    data[5] = "<span class='total'>" + nuevoTotal.toFixed(2) + "</span>";
                    data[7] = "<span class='subTotal'>" + nuevoSubTotal.toFixed(2) + "</span>";

                    filaDT.data(data);
                    table.draw(false);

                } else {
                    console.log("❌ NO encontró fila:", '#producto-' + idFila);
                }
            }

            // SIEMPRE se guarda en el array agrupado
            arrayProductoSeries[key].push(servicio);

            // AGREGAMOS AL CARRO LOS PRODUSTOS
            arrayProductoCar.push(servicio);
            // AGREGAMOS AL CARRO LOS PRODUSTOS

            recalcularTotalGeneral();

            $('#cantidad_venta').val(0)
            $('#precio_venta').val(0)
            $('#total_venta').val(0)
            $('#numero_serie').val('')
            $('#stock_sucursal').val(0)

            $("#stock_sucursal").removeClass("is-invalid is-valid");

            }

        }

        function agregarProducto() {

            if ($("#formulario_venta")[0].checkValidity()) {

                var servicioDatos = JSON.parse($("#serivicio_id_venta").val());

                let precio = parseFloat($('#precio_venta').val()).toFixed(2);
                let cantidad = parseFloat($('#cantidad_venta').val());
                let descripcion_adicional = $('#descripcion_adicional').val();
                let monto_total = $('#monto_total').val();
                let codigo_imei = $("#codigo_imei").val();
                let garantia = $("#dias_garantia_venta").val();

                agregaProductoArma(
                    servicioDatos,
                    precio,
                    cantidad,
                    descripcion_adicional,
                    monto_total,
                    codigo_imei,
                    garantia
                );

                // BORRAMOS LOS ITEM QUE AGREGAMOS
                $('#serivicio_id_venta').val(null).trigger('change');
                $('#tabla_detalles').show('toggle')
                $('#bloque_seleccionar_cliente').show('toggle')
                $("#cantidad_stock").val(0)


                // PARA LOS DATOS DEL PAGO
                $('#bloque_recibo').show('toggle');
                $('#bloqueDatosFactura').hide('toggle');
                $('#bloque_facturacion').hide('toggle');

            } else {
                $("#formulario_venta")[0].reportValidity();
            }

        }

        function ejecutarDescuento(valor) {

            let valorDescuento = valor.value;
            let valorId = valor.id;
            let id = valorId.split("_")[1]
            var filaExistente = table.row("#producto-" + id);

            if (filaExistente.node()) {
                var totalCell = $(filaExistente.node()).find('.total');
                var valorTotal = parseFloat(totalCell.text());
                var subTotalCell = $(filaExistente.node()).find('.subTotal');

                if (parseFloat(valorDescuento) >= 0 && parseFloat(valorDescuento) <= 100) {
                // if (parseFloat(valorDescuento) > -1) {

                    let montoDescuento = (valorTotal * valorDescuento) / 100;
                    let nuevoSubTotal = valorTotal - montoDescuento;

                    // if (valorDescuento < valorTotal) {
                        // subTotalCell.text((valorTotal - valorDescuento).toFixed(2));
                        subTotalCell.text((nuevoSubTotal).toFixed(2));
                        let servicio = arrayProductoCar.find(s => s.servicio_id === parseInt(id));
                        if (servicio) {
                            servicio.descuento = parseFloat(montoDescuento);
                            servicio.subTotal = parseFloat(servicio.total) - parseFloat(montoDescuento);

                            // EJECUTAMOS EL DESCUENTO
                            let sumaTotal = arrayProductoCar.reduce((sum, current) => sum + current.subTotal, 0);
                            let descuentoAdicional = $('#descuento_adicional').val()
                            $('#monto_total, #monto_total_pagado, #monto_total_pagado_recibo').val(parseFloat(sumaTotal) - parseFloat(
                                descuentoAdicional))
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: "ERROR!",
                                text: "Error al actualizar el descuento",
                                timer: 4000
                            })
                        }

                    // } else {
                    //     Swal.fire({
                    //         icon: 'error',
                    //         title: "ERROR!",
                    //         text: "El valor de descuento no debe ser mayor al valor Total",
                    //         timer: 4000
                    //     })
                    //     $('#descuento_' + id).val(valorTotal - parseFloat(subTotalCell.text()))
                    // }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: "ERROR!",
                        text: "El valor de descuento debe ser mayor a 0!",
                        timer: 4000
                    })
                    $('#descuento_' + id).val(valorTotal - parseFloat(subTotalCell.text()))
                }
            } else {
                Swal.fire({
                    icon: 'error',
                    title: "ERROR!",
                    text: "Servicion no encontrado",
                    timer: 4000
                })
            }
        }

        function ajaxListadoClientes() {

            // if (
            //     $('#nit_escogido').val().length > 3 ||
            //     $('#nombre_escogido').val().length >= 3 ||
            //     $('#ap_paterno_escogido').val().length > 3 ||
            //     $('#ap_materno_escogido').val().length > 3
            // ) {
            let datos = $('#formulario_cliente_escogido').serializeArray();
            $.ajax({
                url: "{{ url('factura/ajaxListadoClientesBusqueda') }}",
                method: "POST",
                data: datos,
                success: function(data) {
                    if (data.estado) {
                        if (data.data.cantidad > 0)
                            $('#tabla-clientes-buscados').show('toogle')

                        $('#tabla-clientes-buscados').html(data.data.listado)
                    } else {

                    }
                }
            })
            // }
        }

        function mostraBloqueMasDatosProdcuto() {

            $('#bloque_mas_datos_productos').toggle('show')
        }

        function escogerCliente(cliente, nombres, ap_paterno, ap_materno, cedula, nit, razon_social) {

            $('#cliente_id_escogido').val(cliente);

            $('#nombre_escogido').val('');
            $('#ap_paterno_escogido').val('');
            $('#ap_materno_escogido ').val('');
            $('#cedula_escogido').val('');

            $('#nit_factura').val(nit);
            $('#razon_factura').val(razon_social);

            $('#tabla-clientes-buscados').hide('toggle')

            let nombreusuario = "CLIENTE ESCOGIDO: " + cedula + " | " + nombres + " | " + ap_paterno + " | " + ap_materno;

            $('#nombre_cliente').text(nombreusuario)

            $('#formulario_cliente_escogido').toggle('hide');

            $('#bloque-botones-emisiones').show('toggle');

            // $('#bloque_recibo').hide('toggle');
            // $('#bloqueDatosFactura').hide('toggle');
            // $('#bloque_facturacion').hide('toggle');
        }

        function escogerVentaTipo(tipo) {

            if (tipo === 'RECIBO') {
                $('#bloque_recibo').show('toggle');
                $('#bloqueDatosFactura').hide('toggle');
                $('#bloque_facturacion').hide('toggle');
            } else {
                $('#bloqueDatosFactura').show('toggle');
                $('#bloque_facturacion').show('toggle');
                $('#bloque_recibo').hide('toggle');
            }

        }

        function mostrarFormularioClientes() {
            $('#formulario_cliente_escogido').toggle('show');
            // $('#tabla_detalles').hide('toggle');
        }

        function muestraDatosFactura() {

            $('#bloqueDatosFactura').show('toogle')

        }


        function verificaTipoPago(select) {

            let arrayTarjeta = [2, 10, 16, 17, 18, 19, 20, 39, 40, 41, 42, 43, 82, 83, 84, 85, 87, 88, 89, 134, 135, 136,
                137, 139, 140, 141, 142, 143, 144, 145, 147, 148, 149, 150, 151, 152, 154, 155, 156, 157, 158, 160, 161,
                162, 163, 165, 166, 167, 169, 170, 171, 172, 173, 174, 175, 176, 177, 297
            ];
            let arrayGiftCard = [27, 30, 35, 64, 68, 76, 77, 304, 94, 102, 109, 115, 120, 124, 128, 129, 130, 182, 189, 195,
                200, 204, 217, 224, 225, 228, 232, 241, 246, 250, 261, 265, 269, 270, 271, 275, 279, 280, 281, 291, 292,
                293
            ];
            let arrayTarjetaGiftCard = [86, 138, 146, 153, 159, 164, 168, 223];
            let valor = parseInt(select.value);
            // if(valor == 2 || valor == 10  || valor == 83 || valor == 86){
            if (arrayTarjeta.includes(valor)) {
                $('#bloque-tipo-pago').show('toggle')
                $('#monto_gift_card').val(null)
                $('#bloque-gifr-card').hide('toggle')
                // }else if(valor == 27 || valor == 35){
            } else if (arrayGiftCard.includes(valor)) {
                $('#bloque-gifr-card').show('toggle')
                $('#numero_tarjeta').val(null)
                $('#bloque-tipo-pago').hide('toggle')
            } else if (arrayTarjetaGiftCard.includes(valor)) {
                $('#bloque-gifr-card').show('toggle')
                $('#bloque-tipo-pago').show('toggle')
            } else {
                $('#monto_gift_card').val(null)
                $('#numero_tarjeta').val(null)

                $('#bloque-gifr-card').hide('toggle')
                $('#bloque-tipo-pago').hide('toggle')
            }
        }

        function verificarNumeroTarjeta() {
            const input = document.getElementById("numero_tarjeta");
            let valor = input.value;

            // Asegurarse de que solo se ingresen números
            valor = valor.replace(/\D/g, ""); // Elimina cualquier carácter no numérico

            // Enmascarar el número de la tarjeta
            if (valor.length > 8) {
                // const primeros4 = valor.substring(0, 4);
                // const ultimos4 = valor.slice(-4);
                // const masked = `${primeros4}${"x".repeat(valor.length - 8)}${ultimos4}`;
                input.value = masked;
            } else {
                input.value = valor; // Muestra el valor completo si es menor o igual a 8 dígitos
            }

        }

        function ejecutarDescuentoAdicional() {
            let descuentoAdcional = parseFloat($('#descuento_adicional').val())
            let montoTotal = parseFloat($('#monto_total').val())

            if (descuentoAdcional > -1) {
                if (descuentoAdcional < montoTotal) {
                    let sumaTotal = arrayProductoCar.reduce((sum, current) => sum + current.subTotal, 0);
                    let descuentoAdicional = $('#descuento_adicional').val();
                    $('#monto_total, #monto_total_pagado, #monto_total_pagado_recibo').val(parseFloat(sumaTotal) - parseFloat(descuentoAdicional))
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: "Error",
                        text: 'El descuento Adicional no debe ser mayor al monto total!',
                    })
                    let sumaTotal = arrayProductoCar.reduce((sum, current) => sum + current.subTotal, 0);
                    let descuentoAdicional = 0;
                    $('#monto_total, #monto_total_pagado, #monto_total_pagado_recibo').val(parseFloat(sumaTotal) - parseFloat(descuentoAdicional))
                    $('#descuento_adicional').val(0);
                }
            } else {
                Swal.fire({
                    icon: 'error',
                    title: "Error",
                    text: 'El descuento debe ser mayor a 0!',
                })
                let sumaTotal = arrayProductoCar.reduce((sum, current) => sum + current.subTotal, 0);
                let descuentoAdicional = 0;
                $('#monto_total, #monto_total_pagado, #monto_total_pagado_recibo').val(parseFloat(sumaTotal) - parseFloat(descuentoAdicional))
                $('#descuento_adicional').val(0);
            }
        }

        function bloqueCAFC() {
            if ($('#tipo_facturacion').val() === "offline") {

                let tipo_documento = $('#tipo_documento').val();
                let emision = $('#tipo_facturacion').val();

                verificarExcepcion(tipo_documento, emision);

            } else {
                $('#numero_factura_cafc').val(null)
                $('#bloque_cafc, #numero_fac_cafc').hide('toggle')
                $('#execpcion').prop('checked', false);

                $('#select_cufd_vigentes').html('')
                $('#bloque_cufd_offline').hide('toggle');

                // Marcar el radio button con value="No" usando name
                $('input[name="uso_cafc"][value="No"]').prop('checked', true);
            }
        }

        function verificarRadioSeleccionado() {
            var valorSeleccionado = $('input[name="uso_cafc"]:checked').val();
            if (valorSeleccionado === 'No') {

                $('#numero_fac_cafc').hide('toggle');
                $('#numero_factura_cafc').val(0)

            } else if (valorSeleccionado === 'Si') {
                $.ajax({
                    url: "{{ url('factura/sacaNumeroCafcUltimo') }}",
                    method: "POST",
                    dataType: 'json',
                    success: function(data) {
                        if (data.estado) {
                            $("#numero_factura_cafc").val(data.data.numero);
                            $('#numero_fac_cafc').show('toggle');
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: "Algo fallo"
                            })
                        }
                    }
                })
            }
        }

        function eliminarItem(id) {

            var fila = table.row("#producto-" + id);
            //     // Si la cantidad es 0 o menos, elimina la fila de la tabla
            table.row(fila).remove().draw(false);

            // Elimina el producto del array
            arrayProductoCar = arrayProductoCar.filter(s => s.servicio_id !== id);

            // Actualizar el monto total
            // let sumaTotal = arrayProductoCar.reduce((sum, current) => sum + current.subTotal, 0);
            // let descuentoAdicional = $('#descuento_adicional').val();
            // $('#monto_total, #monto_total_pagado').val(parseFloat(sumaTotal) - parseFloat(descuentoAdicional));

            recalcularTotalGeneral();

        }

        function mostrarCarritoVentas() {
            $('#tabla_detalles').toggle('show')
        }

        function calcularPrecioTotal() {
            let precio = $('#precio_venta').val();
            let cantidad = $('#cantidad_venta').val();
            let total = parseFloat(precio) * parseFloat(cantidad);

            // CALCULAMOS LAS CANTIDAD DE CAJAS Y PIEZAS
            let equivalente_unidadM2 = parseFloat($('#equivalente_unidad').val());
            let cantidad_por_caja = parseFloat($('#cantidad_por_caja').val());

            let cantidadTotalPiezas = parseFloat(cantidad) / equivalente_unidadM2;
            let cantidadTotalCajas = cantidadTotalPiezas / cantidad_por_caja;
            let cantidadTotalPiezasSueltas = cantidadTotalPiezas % cantidad_por_caja;

            if (Math.round(cantidadTotalPiezasSueltas) == cantidad_por_caja) {
                $('#nro_cajas').val(Math.floor(cantidadTotalCajas) + 1);
                $('#nro_piezas').val(0);
            } else {
                $('#nro_cajas').val(Math.floor(cantidadTotalCajas));
                $('#nro_piezas').val(cantidadTotalPiezasSueltas);
            }

            $('#total_venta').val(total.toFixed(2))
        }

        function modalAgregarCliente() {
            $('#modal_new_cliente').modal('show');
        }

        function guardarClienteEmpresa() {
            if ($("#formulario_new_cliente")[0].checkValidity()) {
                let datos = {
                    id            : 0,
                    nombres       : $('#nombres_cliente_new_usuaio_empresa').val(),
                    ap_paterno    : $('#ap_paterno_cliente_new_usuaio_empresa').val(),
                    ap_materno    : $('#ap_materno_cliente_new_usuaio_empresa').val(),
                    cedula        : $('#cedula_cliente_new_usuaio_empresa').val(),
                    complemento   : $('#complemento_cliente_new_usuaio_empresa').val(),
                    nit           : $('#nit_cliente_new_usuaio_empresa').val(),
                    razon_social  : $('#razon_social_cliente_new_usuaio_empresa').val(),
                    correo        : $('#correo_cliente_new_usuaio_empresa').val(),
                    numero_celular: $('#num_ceular_cliente_new_usuaio_empresa').val()
                };
                $.ajax({
                    url: "{{ url('cliente/guardarCliente') }}",
                    method: "POST",
                    data: datos,
                    success: function(data) {
                        if (data.estado) {
                            Swal.fire({
                                icon: 'success',
                                title: "EXITO!",
                                text: "SE REGISTRO CON EXITO",
                            })

                            console.log(data.data.cliente);

                            $('#cliente_id_escogido').val(data.data.cliente.id);

                            let cedula = $('#cedula_cliente_new_usuaio_empresa').val();
                            let nombres = $('#nombres_cliente_new_usuaio_empresa').val();
                            let ap_paterno = $('#ap_paterno_cliente_new_usuaio_empresa').val();
                            let ap_materno = $('#ap_materno_cliente_new_usuaio_empresa').val();

                            let nombreusuario = cedula + " | " + nombres + " | " + ap_paterno + " | " +
                                ap_materno;
                            $('#nombre_cliente').text(nombreusuario)

                            $('#nit_factura').val($('#nit_cliente_new_usuaio_empresa').val());
                            $('#razon_factura').val($('#razon_social_cliente_new_usuaio_empresa').val());

                            $('#bloqueDatosFactura, #bloque_facturacion, #bloque-botones-emisiones').show('toggle');

                            //ajaxListado();
                        } else if (data.estado === 'error') {
                            Swal.fire({
                                icon: 'warning',
                                title: "ALTO!",
                                text: data.text,
                            })
                        } else {

                        }
                        $('#modal_new_cliente').modal('hide');
                    }
                })
            } else {
                $("#formulario_new_cliente")[0].reportValidity();
            }
        }

        function modalAgregarProducto() {
            $('#modal_new_servicio').modal('show');
        }

        function guardarNewServioEmpresa() {
            if ($("#formulario_new_servicio")[0].checkValidity()) {
                // let datos = $('#formulario_new_servicio').serializeArray();
                let formData = new FormData($("#formulario_new_servicio")[0]);
                $.ajax({
                    url: "{{ url('empresa/guardarNewServioEmpresaFormularioFacturacion') }}",
                    method: "POST",
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(data) {
                        if (data.estado === 'success') {


                            Swal.fire({
                                icon: 'success',
                                title: "EXITO!",
                                text: "SE REGISTRO CON EXITO",
                            })

                            let nuevosServicios = data.servicio;

                            var select = $('#serivicio_id_venta');

                            // Vaciar el select
                            select.empty();

                            // Añadir la opción por defecto
                            select.append('<option value="">SELECCIONE</option>');

                            // Volver a llenar el select con las nuevas opciones
                            $.each(nuevosServicios, function(index, servicio) {
                                let d = JSON.stringify(servicio)
                                select.append('<option value=\'' + d + '\'>' + servicio.descripcion +
                                    '</option>');
                            });

                            //ajaxListado();
                        } else if (data.estado === 'error') {
                            Swal.fire({
                                icon: 'warning',
                                title: "ALTO!",
                                text: data.text,
                            })
                        }
                        $('#modal_new_servicio').modal('hide');
                    }
                })
            } else {
                $("#formulario_new_servicio")[0].reportValidity();
            }
        }

        function verificarExcepcion(tipo_documento, emision, uso_cafse) {
            if (emision === "offline") {
                if (tipo_documento == "5") { //VERIFICAMOS QUE SEA NIT
                    $('#execpcion').prop('checked', true);
                } else {
                    $('#execpcion').prop('checked', false);
                }
                $('#bloque_cafc').show('toggle')

                $.ajax({
                    url: "{{ url('eventoSignificativo/sacarCufdsPorTipoEvento') }}",
                    method: "POST",
                    data: {},
                    success: function(data) {
                        if (data.estado) {
                            // REMPLAZAR LOS CUFDS VIGENTES
                            $('#select_cufd_vigentes').html(data.data.select)
                            $('#bloque_cufd_offline').show('toggle');
                        } else {
                            $('#select_cufd_vigentes').html('')
                            $('#bloque_cufd_offline').hide('toggle');
                            Swal.fire({
                                icon: 'error',
                                title: "Error!",
                                text: data.text,
                            })
                        }
                    }
                })
            }
        }

        function modalAperturaCaja() {
            // $('#nombre').val('')
            $('#monto_apertura').val(0)
            $('#descripcion').val('')
            $('#modalAperturaCaja').modal('show')
        }

        function guardarAperturaCaja() {
            if ($('#formularioAperturaCaja')[0].checkValidity()) {
                $('#boton_abrir_caja').attr('disabled', true);
                let datos = $('#formularioAperturaCaja').serializeArray();
                $.ajax({
                    url: "{{ url('caja/guardarAperturaCaja') }}",
                    method: "POST",
                    data: datos,
                    success: function(resultado) {
                        if (resultado.estado) {
                            Swal.fire({
                                title: "EL REGISTRO FUE EXITOSO.",
                                icon: "success",
                                timer: 3000, // Se cierra en 3 segundos
                                showConfirmButton: false
                            });

                            location.reload();
                        } else {

                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Ocurrió un error inesperado.' + xhr,
                        });
                    }
                });
            } else {
                $('#formularioAperturaCaja')[0].reportValidity()
            }
        }

        function caluclarCambio(select) {

            let monto_total_pagado = parseFloat($('#monto_total_pagado').val())
            let monto_pagado = parseFloat(select.value)

            if (monto_pagado > monto_total_pagado) {
                $('#cambio_pagado').val(monto_pagado - monto_total_pagado)
            } else if (monto_pagado <= monto_total_pagado) {
                $('#cambio_pagado').val(0)
            }

            if (monto_pagado === 0) {
                $('#tipo_pago_pagado').prop('required', false)
                $('#realizo_pago').prop('required', false)
            } else {
                $('#tipo_pago_pagado').prop('required', true)
                $('#realizo_pago').prop('required', true)
            }

        }

        function modalCerrarCaja() {
            $('#modalCerrarCaja').modal('show')
        }

        function guardarCerrarCaja() {
            if ($('#formularioCerrarCaja')[0].checkValidity()) {
                $('#boton_cerrar_caja').attr('disabled', true);
                let datos = $('#formularioCerrarCaja').serializeArray();
                $.ajax({
                    url: "{{ url('caja/guardarCerrarCaja') }}",
                    method: "POST",
                    data: datos,
                    success: function(resultado) {
                        if (resultado.estado) {
                            Swal.fire({
                                title: "EL REGISTRO FUE EXITOSO.",
                                icon: "success",
                                timer: 3000, // Se cierra en 3 segundos
                                showConfirmButton: false
                            });

                            location.reload();
                        } else {

                        }
                    },
                    error: function(xhr) {

                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Ocurrió un error inesperado.' + xhr,
                        });

                        // limpiarErorres();

                        // if (xhr.status === 422) {
                        //     let errores = xhr.responseJSON.errors;

                        //     for (let campo in errores) {
                        //         let mensaje = errores[campo][0];

                        //         let input = $(`[name="${campo}"]`);
                        //         input.addClass("is-invalid");
                        //         input.after(`<div class="invalid-feedback">${mensaje}</div>`);
                        //     }
                        // } else {
                        //     Swal.fire({
                        //         icon: 'error',
                        //         title: 'Error',
                        //         text: 'Ocurrió un error inesperado.',
                        //     });
                        // }
                    }
                });
            } else {
                $()[0].reportValidity();
            }
        }

        function validarCampos() {
            let tipo_pago = $('#tipo_pago_pagado').val()

            if (tipo_pago === 'EFECTIVO' || tipo_pago === 'TRANSFERENCIA' || tipo_pago === 'QR') {
                $('#realizo_pago').prop('required', true);
                $('#monto_pagado').prop('required', true);
                $('#cambio_pagado').prop('required', true);
                $('#realizo_pago').prop('checked', true);
                $('#monto_pagado').attr('min', 1);
            } else {
                $('#realizo_pago').prop('required', false);
                $('#monto_pagado').prop('required', false);
                $('#cambio_pagado').prop('required', false);
                $('#realizo_pago').prop('checked', false);
                $('#monto_pagado').attr('min', 0);
            }
        }

        function validarCamposRecibo(cual) {
            if(cual === 1){
                let tipo_pago = $('#tipo_pago_pagado_recibo option:selected').data('tipo');
                if (tipo_pago === 'EFECTIVO' || tipo_pago === 'TRANSFERENCIA' || tipo_pago === 'QR') {
                    $('#realizo_pago_recibo').prop('required', true);
                    $('#monto_pagado_recibo').prop('required', true);
                    $('#cambio_pagado_recibo').prop('required', true);
                    $('#realizo_pago_recibo').prop('checked', true);
                    $('#monto_pagado_recibo').attr('min', 1);
                } else {
                    $('#realizo_pago_recibo').prop('required', false);
                    $('#monto_pagado_recibo').prop('required', false);
                    $('#cambio_pagado_recibo').prop('required', false);
                    $('#realizo_pago_recibo').prop('checked', false);
                    $('#monto_pagado_recibo').attr('min', 0);
                }
            }else{
                let tipo_pago = $('#tipo_pago_pagado_recibo_2 option:selected').data('tipo');
                if (tipo_pago === 'EFECTIVO' || tipo_pago === 'TRANSFERENCIA' || tipo_pago === 'QR') {
                    $('#realizo_pago_recibo').prop('required', true);
                    $('#monto_pagado_recibo_2').prop('required', true);
                    $('#cambio_pagado_recibo_2').prop('required', true);
                    $('#realizo_pago_recibo').prop('checked', true);
                    $('#monto_pagado_recibo_2').attr('min', 1);
                } else {
                    $('#realizo_pago_recibo').prop('required', false);
                    $('#monto_pagado_recibo_2').prop('required', false);
                    $('#cambio_pagado_recibo').prop('required', false);
                    $('#realizo_pago_recibo').prop('checked', false);
                    $('#monto_pagado_recibo_2').attr('min', 0);
                    $('#cambio_pagado_recibo_2').val(0);
                    $('#monto_pagado_recibo_2').val(0);
                }

            }
        }

        function caluclarCambioRecibo(select, cual) {

            let monto_total_pagado = parseFloat($('#monto_total_pagado_recibo').val())
            let monto_pagado = parseFloat(select.value)

            if(cual === 1){
                if (monto_pagado > monto_total_pagado) {
                    let ca = monto_pagado - monto_total_pagado;
                    if(ca>=0){
                        $('#tipo_pago_pagado_recibo_2').val("");
                        $('#monto_pagado_recibo_2').val(0);
                        $('#cambio_pagado_recibo_2').val(0);

                        $('#tipo_pago_pagado_recibo_2').prop('readonly', true);
                        $('#monto_pagado_recibo_2').prop('readonly', true);
                        $('#tipo_pago_pagado_recibo_2').prop('disabled', true);

                    }else{
                        $('#tipo_pago_pagado_recibo_2').prop('readonly', false);
                        $('#monto_pagado_recibo_2').prop('readonly', false);
                        $('#tipo_pago_pagado_recibo_2').prop('disabled', false);
                    }
                    $('#cambio_pagado_recibo').val(monto_pagado - monto_total_pagado)
                } else if (monto_pagado <= monto_total_pagado) {
                    $('#cambio_pagado_recibo').val(0)
                    $('#tipo_pago_pagado_recibo_2').prop('readonly', false);
                    $('#monto_pagado_recibo_2').prop('readonly', false);
                    $('#tipo_pago_pagado_recibo_2').prop('disabled', false);
                }
                if (monto_pagado === 0) {
                    $('#tipo_pago_pagado_recibo').prop('required', false)
                    $('#realizo_pago_recibo').prop('required', false)
                } else {
                    $('#tipo_pago_pagado_recibo').prop('required', true)
                    $('#realizo_pago_recibo').prop('required', true)
                }
            }else{
                let primerPago = parseFloat($('#monto_pagado_recibo').val());
                let totalPagado = monto_pagado + primerPago;
                let cambio = totalPagado - monto_total_pagado
                if(cambio > 0){
                    $('#cambio_pagado_recibo_2').val(totalPagado - monto_total_pagado);
                }else{
                    $('#cambio_pagado_recibo_2').val(0);
                }
            }
        }

        function emitirDocumento(tipo) {

            if (!$("#formularioGeneraRecibo")[0].checkValidity()) {
                $("#formularioGeneraRecibo")[0].reportValidity();
                return;
            }

            if (arrayProductoCar.length === 0) {
                Swal.fire('Error', 'Debe agregar productos', 'error');
                return;
            }

            let boton = $("#boton_enviar_recibo");
            let icono = boton.find("i");

            boton.prop("disabled", true);
            icono.show();

            $.ajax({
                url: "{{ url('factura/emitirDocumento') }}",
                method: "POST",
                data: {
                    tipo: tipo, // 👈 CLAVE
                    cliente_id         : $('#cliente_id_escogido').val(),
                    carrito            : arrayProductoCar,
                    carritoAccesorio   : arrayProductosAccesorios,
                    nit_factura        : $('#nit_factura').val(),
                    razon_factura      : $('#razon_factura').val(),
                    descuento_adicional: $('#descuento_adicional').val(),
                    monto_total        : $('#monto_total').val(),
                    tipo_pago_pagado   : $('#tipo_pago_pagado_recibo').val(),
                    realizo_pago       : $('#realizo_pago_recibo').is(':checked'),
                    monto_total_pagado : $('#monto_total_pagado_recibo').val(),
                    monto_pagado       : $('#monto_pagado_recibo').val(),
                    cambio_pagado      : $('#cambio_pagado_recibo').val(),
                    qr_banco_id        : $('#qr_banco_id').val(),
                    descripcion        : $('#descripcion_adicional_total').val(),
                    vendedor           : $('#usuario_vendedor_id').val(),

                    tipo_pago_pagado_recibo_2 : $('#tipo_pago_pagado_recibo_2').val(),
                    monto_pagado_recibo_2     : $('#monto_pagado_recibo_2').val(),
                    cambio_pagado_recibo_2    : $('#cambio_pagado_recibo_2').val()
                },
                success: function (data) {
                    if (data.estado) {
                        window.open(data.data.url_pdf, "_blank");
                        location.reload();
                    } else {
                        Swal.fire('Error', data.mensaje, 'error');
                    }
                    boton.prop("disabled", false);
                    icono.hide();
                }
            });
        }

        function emitirRecibo() {
            if ($("#formularioGeneraRecibo")[0].checkValidity()) {

                if (arrayProductoCar.length > 0) {
                    if($('#cliente_id_escogido').val() != null && $('#cliente_id_escogido').val() != ''){

                        let pago1       = parseFloat($('#monto_pagado_recibo').val() - $('#cambio_pagado_recibo').val());
                        let pago2       = parseFloat($('#monto_pagado_recibo_2').val() - $('#cambio_pagado_recibo_2').val());
                        let totalPagado = parseFloat($('#monto_total_pagado_recibo').val());

                        // if((pago1 + pago2) == totalPagado){
                            // Obtén el botón y el icono de carga
                            var boton = $("#boton_enviar_recibo");
                            var iconoCarga = boton.find("i");
                            // Deshabilita el botón y muestra el icono de carga
                            boton.attr("disabled", true);
                            iconoCarga.show();

                            console.log(
                                arrayProductoCar,
                                arrayProductosAccesorios,
                                arrayProductoSeries
                            );

                            $.ajax({
                                url: "{{ url('factura/emitirRecibo') }}",
                                method: "POST",
                                data: {
                                    cliente_id         : $('#cliente_id_escogido').val(),
                                    carrito            : arrayProductoCar,
                                    carritoAccesorio   : arrayProductosAccesorios,
                                    carritoSeries      : arrayProductoSeries,
                                    nit_factura        : $('#nit_factura').val(),
                                    razon_factura      : $('#razon_factura').val(),
                                    descuento_adicional: $('#descuento_adicional').val(),
                                    monto_total        : $('#monto_total').val(),
                                    tipo_pago_pagado   : $('#tipo_pago_pagado_recibo').val(),
                                    realizo_pago       : $('#realizo_pago_recibo').is(':checked'),
                                    monto_total_pagado : $('#monto_total_pagado_recibo').val(),
                                    monto_pagado       : $('#monto_pagado_recibo').val(),
                                    cambio_pagado      : $('#cambio_pagado_recibo').val(),
                                    qr_banco_id        : $('#qr_banco_id').val(),
                                    descripcion        : $('#descripcion_adicional_total').val(),
                                    vendedor           : $('#usuario_vendedor_id').val(),
                                    tipo_pago_pagado_2 : $('#tipo_pago_pagado_recibo_2').val(),
                                    monto_pagado_2     : $('#monto_pagado_recibo_2').val(),
                                    cambio_pagado_2    : $('#cambio_pagado_recibo_2').val(),
                                    es_cotizacion    : {{ $cotizacion->id }},
                                },
                                success: function(data) {
                                    if (data.estado) {
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Excelente!',
                                            text: 'EL TICKED FUE VALIDADA',
                                            timer: 3000
                                        })
                                        if (data.data.numero != null && data.data.numero != '') {
                                            window.open("{{ url('factura/imprimeRecibo') }}/" + data.data.numero,
                                                "_blank", "width=800,height=600");
                                            // window.location.reload();
                                            window.location.href = "{{ url('factura/formulario') }}"
                                        } else {
                                            window.location.href = "{{ url('factura/listado') }}"
                                        }
                                    } else {
                                        Swal.fire({
                                            icon: 'error',
                                            title: JSON.stringify(data),
                                            text: 'EL RECIBO RECHAZADA',
                                        })
                                        // Habilita el botón y oculta el icono de carga después de completar
                                        boton.attr("disabled", false);
                                        iconoCarga.hide();
                                    }
                                },
                                error: function(error) {

                                }
                            })
                        // }else{
                        //     Swal.fire({
                        //         icon: 'warning',
                        //         title: 'Alerta!',
                        //         text: "Debe cancelar el total del precio de venta!",
                        //         showConfirmButton: false,
                        //         timer: 5000,
                        //         timerProgressBar: true
                        //     })
                        // }
                    }else{
                        Swal.fire({
                            icon: 'warning',
                            title: 'Alerta!',
                            text: "Debe seleccionar un cliente!",
                            showConfirmButton: false,
                            timer: 5000,
                            timerProgressBar: true
                        })
                    }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: "Debe tener al menos un producto agregado al carrito!",
                        showConfirmButton: false,
                        timer: 5000,
                        timerProgressBar: true
                    })
                }
            } else {
                $("#formularioGeneraRecibo")[0].reportValidity();
            }
        }

        function calcularCajasPiezas() {
            let nro_cajas = parseFloat($('#nro_cajas').val());
            let nro_piezas = parseFloat($('#nro_piezas').val());
            let cantidad_por_caja = parseFloat($('#cantidad_por_caja').val());
            let equivalente_unidad = parseFloat($('#equivalente_unidad').val());

            if (nro_piezas == cantidad_por_caja) {
                nro_piezas = 0;
                nro_cajas = nro_cajas + 1
                $('#nro_piezas').val(nro_piezas);
                $('#nro_cajas').val(nro_cajas);
            } else if (nro_piezas > cantidad_por_caja) {

                let calcula_nro_cajas = Math.floor(nro_piezas / cantidad_por_caja);
                let calcula_nro_piezas_sobrantes = nro_piezas % cantidad_por_caja;

                nro_piezas = calcula_nro_piezas_sobrantes;
                nro_cajas = nro_cajas + calcula_nro_cajas

                $('#nro_piezas').val(nro_piezas);
                $('#nro_cajas').val(nro_cajas);

            }

            let cantidad_piezas_totales = (cantidad_por_caja * nro_cajas) + nro_piezas;
            let cantidad_metro_cuadrado = cantidad_piezas_totales * equivalente_unidad;

            $('#cantidad_venta').val(cantidad_metro_cuadrado.toFixed(2));

            // PARA CALCULAR EL PRECIO
            let precio = $('#precio_venta').val();
            let cantidad = $('#cantidad_venta').val();
            let total = parseFloat(precio) * parseFloat(cantidad);
            $('#total_venta').val(total.toFixed(2))

        }

        function modalAgregarAccesorios(btn) {

            let id = btn.getAttribute("data-id");

            $.ajax({
                url: "{{ url('producto/ajaxListadoAccesorios') }}",
                method: "POST",
                data: {
                    prodcuto: id
                },
                success: function(response) {
                    if (response.estado) {


                        let nombre = decodeURIComponent(btn.getAttribute("data-nombre"));

                        $('#tabla_accesorios').html(response.data.listado);
                        $('#nombre_producto_agregar').val(nombre)
                        $('#modal_lista_accesorios').modal('show')
                    }
                },
                error: function(error) {

                }
            })
        }

        function  agregarProductosAccesorios() {
            console.log($('#formularioAccesorios').serializeArray());

            // buscar SOLO inputs accesorios
            $('input[name^="accesorioadd_"]').each(function () {

                let cantidad = parseInt($(this).val() || 0);

                console.log(cantidad);

                // solo los que tengan cantidad > 0
                if (cantidad > 0) {

                    let producto_destino = $(this).data('productodestino');
                    let producto = $(this).data('productoaccesorio');
                    let nombre = $(this).data('nombreproductoaccesorio');

                    for (let index = 0; index < cantidad; index++) {
                        // const element = array[index];
                        // llamar a tu función
                        agregarAccesorio(producto_destino, producto, nombre);
                    }

                    // opcional: resetear cantidad
                    $(this).val(0);
                }
            });

        }

        function agregarAccesorio(producto_destino, producto, nombre) {
            if (!arrayProductosAccesorios[producto_destino]) {
                arrayProductosAccesorios[producto_destino] = [];
            }

            arrayProductosAccesorios[producto_destino].push({
                id: producto,
                nombre: nombre
            });

            let html = '';
            arrayProductosAccesorios[producto_destino].forEach(function(item) {
                html += '<span class="badge badge-primary mt-1">' + item.nombre +
                    '<button type="button" class="btn-close btn-close-white btn-sm ms-1" aria-label="Close" onclick="eliminarBadge(this, ' +
                    producto_destino + ', ' + item.id + ')"></button></span> ';
            });

            $('#contenedor_accesorio_' + producto_destino).html(html);

            $('#modal_lista_accesorios').modal('hide');
        }

        function eliminarBadge(elem, producto_destino, producto) {

            elem.parentElement.remove();
            if (arrayProductosAccesorios[producto_destino]) {
                const index = arrayProductosAccesorios[producto_destino].findIndex(item => item.id == producto);
                if (index > -1) {
                    arrayProductosAccesorios[producto_destino].splice(index, 1);
                }else{
                    console.log("NOSE ENCONTRO...");
                    console.log(producto_destino, producto);
                }
            }
        }

        function modalVerSerienAdjuntas(nombre){

            let contenedor = $('#table-series-adjuntas');
            contenedor.html("");

            $('#nombre_producto_buscar_serie').val(nombre)
            $('#nombre-add-producto-serie').text(nombre)

            let serviciosEnviado = @json($servicios);
            tableAddSeries.clear().draw();
            let filtrados = serviciosEnviado.filter(d => d.nombre == nombre);
            filtrados.forEach((item, index) => {

                let boton = `
                <button class="btn btn-sm btn-primary" onclick='agregarSerie(${JSON.stringify(item)})'>
                    Agregar
                </button>
                `;

                tableAddSeries.row.add([
                    index + 1,
                    item.nombre,
                    item.numero_serie ?? '-',
                    boton
                ]);

            });

            tableAddSeries.draw(false);

            let grupo = arrayProductoSeries[nombre];

            if (!grupo || grupo.length === 0) {
                contenedor.append(`
                    <tr>
                        <td colspan="3" class="text-center">Sin registros</td>
                    </tr>
                `);
                return;
            }

            grupo.forEach((item, index) => {

                let button = `<button class='eliminar btn btn-icon btn-danger btn-circle btn-sm'
                                title='Eliminar del serie'
                                onclick='eliminarSerie("${nombre}", "${item.numero_serie}")'>
                                <i class='fa fa-trash'></i>
                            </button>`;

                contenedor.append(`
                    <tr>
                        <td>${index + 1}</td>
                        <td>${item.numero_serie ?? '-'}</td>
                        <td>${button}</td>
                    </tr>
                `);

            });

            // 🔥 abrir modal
            $('#modal_lista_series').modal('show');
        }

        function eliminarSerie(nombre, serie){

            let grupo = arrayProductoSeries[nombre];

            let eliminado = grupo.find(item => item.numero_serie === serie);

            arrayProductoSeries[nombre] = grupo.filter(item => item.numero_serie !== serie);

            arrayProductoCar = arrayProductoCar.filter(item => item.numero_serie !== serie);

            if (arrayProductoSeries[nombre].length === 0) {
                delete arrayProductoSeries[nombre];
            }

            actualizarFilaPrincipal(nombre);

            modalVerSerienAdjuntas(nombre);

            recalcularTotalGeneral();

        }

        function actualizarFilaPrincipal(nombre){

            let grupo = arrayProductoSeries[nombre];

            if (!grupo || grupo.length === 0) {

                let filaNode = $(table.rows().nodes()).filter(function () {
                    return $(this).find("td:first").text().trim().includes(nombre);
                });

                if (filaNode.length) {
                    table.row(filaNode).remove().draw(false);
                }

                return;
            }

            let nuevaCantidad = grupo.reduce((acc, item) => acc + item.cantidad, 0);
            let nuevoTotal = grupo.reduce((acc, item) => acc + parseFloat(item.subTotal), 0);

            let filaNode = $(table.rows().nodes()).filter(function () {
                return $(this).find("td:first").text().trim().includes(nombre);
            });

            if (filaNode.length) {

                let filaDT = table.row(filaNode);
                let data = filaDT.data();

                data[3] = "<span class='cantidad'>" + nuevaCantidad + "</span>";
                data[5] = "<span class='total'>" + nuevoTotal.toFixed(2) + "</span>";
                data[7] = "<span class='subTotal'>" + nuevoTotal.toFixed(2) + "</span>";

                let precio = grupo[0].precio;
                let garantia = grupo[0].garantia;

                data[2] = `<input class="form-control form-control-sm" value="${precio}"
                    onchange="modificarPrecio(this, '${nombre}')" />`;

                data[4] = `<input class="form-control form-control-sm" value="${garantia}"
                    onchange="modificarGarantia(this, '${nombre}')" />`;

                filaDT.data(data).draw(false);
            }
        }

        function recalcularTotalGeneral(){

            let total = 0;

            arrayProductoCar.forEach(item => {
                total += parseFloat(item.subTotal);
            });

            $('#monto_total, #monto_total_pagado, #monto_total_pagado_recibo')
                .val(total.toFixed(2));

            $('#monto_pagado_hasta_momento').attr('min', total.toFixed(2));
            $('#monto_gift_card').attr('max', total);

        }






        function normalizarCarrito(carrito) {
        let nuevo = [];

        carrito.forEach(item => {

        let producto = {
        servicio_id: item.servicio_id ?? null,

        descripcion: item.descripcion
        ?? item.nombre_producto
        ?? (item.producto?.nombre ?? ''),

        precio: parseFloat(item.precio ?? 0).toFixed(2),

        numero_serie: item.numero_serie
        ?? (item.producto?.numero_serie ?? null),

        numero_imei: item.numero_imei ?? null,

        cantidad: parseFloat(item.cantidad ?? 1),

        total: parseFloat(item.total ?? 0).toFixed(2),

        descuento: parseFloat(item.descuento ?? 0).toFixed(2),

        subTotal: parseFloat(item.subTotal ?? item.total ?? 0),

        descripcion_adicional: item.descripcion_adicional ?? null,

        garantia: item.garantia
        ?? (item.producto?.garantia_venta ?? 0)
        };

        nuevo.push(producto);
        });

        return nuevo;
        }


        function cargarCarritoEnTabla(carrito) {

            table.clear();

            carrito.forEach(item => {

                // let btnEliminar = `<button class='btn btn-danger btn-sm' onclick='eliminarItem(${item.servicio_id})'>
                //     <i class='fa fa-trash'></i>
                // </button>`;

                console.log(item);

                let btnSeries = `<button class="btn btn-icon btn-primary btn-circle btn-sm"
                    onclick="modalVerSerienAdjuntas('${item.descripcion}')" title="Ver Series">
                    <i class="fa fa-eye"></i>
                </button>`;

                let btnAccesorios = `<button class="btn btn-icon btn-info btn-circle btn-sm" data-id="${item.servicio_id}"
                    data-nombre="${item.descripcion}" onclick="modalAgregarAccesorios(this)" title="Agregar Accesorios">
                    <i class="fa fa-plus"></i>
                </button>`;

                let btnEliminar = `<button class='eliminar btn btn-icon btn-danger btn-circle btn-sm' title='Eliminar del carro'
                    onclick='eliminarItem(${item.servicio_id})'>
                    <i class='fa fa-trash'></i>
                </button>`;

                table.row.add([
                    item.descripcion,
                    item.numero_serie ?? '-',
                    // item.precio,
                    `<input class="form-control form-control-sm" value="${item.precio}" onchange="modificarPrecio(this, '${item.descripcion}')" />`,
                    "<span class='cantidad'>" + item.cantidad + "</span>",
                    // "<span class='cantidad'>" + item.garantia + "</span>",
                    `<input class="form-control form-control-sm" value="${item.garantia}" onchange="modificarGarantia(this, '${item.descripcion}')" />`,
                    "<span class='total'>" + item.total + "</span>",
                    "<span>0</span>",
                    "<span class='subTotal'>" + item.subTotal + "</span>",
                    '<div id="contenedor_accesorio_'+item.servicio_id+'"></div>',
                    btnSeries + btnAccesorios + btnEliminar
                ]).node().id = 'producto-' + item.servicio_id;

            });
            table.draw(false);

            recalcularTotalGeneral();
        }

        function generarSeries(carrito) {
            let series = {};
            carrito.forEach(item => {
                    let key = item.descripcion;
                    if (!series[key]) {
                        series[key] = [];
                }
                series[key].push(item);
            });
            return series;
        }


        function modificarPrecio(inputs, nombre){
            let nuevoPrecio = parseFloat(inputs.value);
            arrayProductoCar.forEach(d => {
                if(d.descripcion == nombre){
                    d.precio = nuevoPrecio;
                    d.subTotal = nuevoPrecio * d.cantidad;
                    d.total = d.subTotal;
                }
            });
            arrayProductoSeries[nombre].forEach(d => {
                d.precio = nuevoPrecio;
                d.subTotal = nuevoPrecio * d.cantidad;
                d.total = d.subTotal;
            });
            recalcularTotalGeneral();
            actualizarFilaPrincipal(nombre);
        }

        function modificarGarantia(inputs, nombre){
            let garantia = parseFloat(inputs.value);
            arrayProductoCar.forEach(d => {
                if(d.descripcion == nombre){
                    d.garantia = garantia;
                }
            });
            arrayProductoSeries[nombre].forEach(d => {
                d.garantia = garantia;
            });
        }

        function agregarMasMismoSerie(){
            $('#modal_lista_series').modal('hide')
            $('#modal_add_series_venta').modal('show')
        }

        function agregarSerie(d){

            let servicioDatos         = d;
            let precio                = d.precio_venta;
            let cantidad              = 1;
            let descripcion_adicional = '';
            let monto_total           = 1 * d.precio_venta;
            let codigo_imei           = '';
            let garantia              = d.garantia;

            console.log(d);

            agregaProductoArma(
                servicioDatos,
                precio,
                cantidad,
                descripcion_adicional,
                monto_total,
                codigo_imei,
                garantia
            );

            modalVerSerienAdjuntas(d.nombre);

            $('#modal_lista_series').modal('show')
            $('#modal_add_series_venta').modal('hide')

        }
</script>
@endsection
