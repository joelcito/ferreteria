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
                        <input type="hidden" name="id" id="id">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Nombre</label>
                                    <input type="text" class="form-control form-control-sm" id="nombre"
                                        name="nombre">
                                    <div class="text-danger error-message" id="error-nombre"></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Numero de Serie</label>
                                    <input type="text" class="form-control form-control-sm" id="numero_serie"
                                        name="numero_serie">
                                    <div class="text-danger error-message" id="error-numero_serie"></div>
                                </div>
                            </div>
                            @php
                                $esAdmin = Auth::user()->rol_id == 1 ? true : false;
                                $nroCol = $esAdmin ? '4' : '6';
                            @endphp
                            @if ($esAdmin)
                                <div class="col-md d-none" id="div_select_sucursal">
                                    <div class="fv-row mb-7">
                                        <label class="fs-6 fw-semibold form-label mb-2 required">Sucursal</label>
                                        <select data-control="select2" data-placeholder="Seleccione"
                                            data-dropdown-parent="#modalProducto"
                                            class="form-select form-select-solid fw-bold" name="select_sucursal_id"
                                            id="select_sucursal_id">
                                            <option></option>
                                            @foreach ($sucursales as $su)
                                                <option value="{{ $su->id }}">{{ $su->nombre }}</option>
                                            @endforeach
                                        </select>
                                        <div class="text-danger error-message" id="error-select_sucursal_id"></div>
                                    </div>
                                </div>
                            @endif
                            <div class="col-md">
                                <div class="fv-row mb-7">
                                    <label class="fs-6 fw-semibold form-label mb-2 required">Categoria</label>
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
                            <div class="col-md" id="div_subcategoria">
                                <div class="fv-row mb-7">
                                    <label class="fs-6 fw-semibold form-label mb-2 required">Sub Categoria</label>
                                    <select data-control="select2" data-placeholder="Seleccione"
                                        data-dropdown-parent="#modalProducto" class="form-select form-select-solid fw-bold"
                                        name="sub_categoria_id" id="sub_categoria_id">
                                        <option></option>
                                        {{-- @foreach ($subCategorias as $sub)
                                            <option value="{{ $sub->id }}">{{ $sub->nombre }}</option>
                                        @endforeach --}}
                                    </select>
                                    <div class="text-danger error-message" id="error-sub_categoria_id"></div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Precio Compra</label>
                                    <input type="number" class="form-control form-control-sm" id="precio_compra"
                                        name="precio_compra">
                                    <div class="text-danger error-message" id="error-precio_compra"></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Precio Venta</label>
                                    <input type="number" class="form-control form-control-sm" id="precio_venta"
                                        name="precio_venta">
                                    <div class="text-danger error-message" id="error-precio_venta"></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Tiempo de Garantia (Meses)</label>
                                    <input type="number" class="form-control form-control-sm" id="garantia" name="garantia">
                                    <div class="text-danger error-message" id="error-garantia"></div>
                                </div>
                            </div>
                            <div class="col-md-4 d-none" id="div_minimo_stock">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Minimo Stock</label>
                                    <input type="text" class="form-control form-control-sm" id="minimo_stock"
                                        name="minimo_stock">
                                    <div class="text-danger error-message" id="error-minimo_stock"></div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <label class="fw-semibold fs-6 mb-2">Caracteristicas</label>
                                <textarea class="form-control form-control-sm" name="caracteristicas" id="caracteristicas" cols="30"
                                    rows="3"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="fw-semibold fs-6 mb-2">Multiuso</label>
                                <textarea class="form-control form-control-sm" name="multiuso" id="multiuso" cols="30" rows="3"></textarea>
                            </div>
                        </div>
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
                                    id="excel_producto_masivo" accept=".xlsx, .xls">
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

    <!--begin::Modal - Add task-->
    <div class="modal fade" id="modalProductoLote" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header" id="kt_modal_add_user_header">
                    <h3 class="fw-bold">FORMULARIO DE EDICION POR LOTE DE PRODUCTO <span class="text-info" id="nombre_busqueda_lote"></span></h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body scroll-y">
                    <form id="formularioProductoLoteEdicion">
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <button type="button" class="btn btn-sm btn-info w-100" onclick="mostrarTablaCambios()"> <i class="fa fa-eye"></i>Mostrar productos</button>
                            </div>
                        </div>

                        <div class="row" style="display: none" id="cambioProductos">
                            <div class="col-md-12">
                                <h6 class="text-center text-primary">PRODUCTOS A MODIFICARSE</h6>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped table-hover" id="tablaProductosLote">
                                        <thead class="table-dark">
                                            <tr>
                                                <th>#</th>
                                                <th>Producto</th>
                                                <th>Sucursal</th>
                                                <th>Categoría</th>
                                                <th>Subcategoría</th>
                                                <th>Stock</th>
                                            </tr>
                                        </thead>
                                        <tbody id="tbodyProductosLote">
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <hr>
                        <h6 class="text-info text-center">FILTRO DE CAMBIOS</h6>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Sucursal</label>
                                    <select class="form-select form-select-sm" name="cambio_nombre_lote_sucursal_id" id="cambio_nombre_lote_sucursal_id" onchange="actualizarTabla()"></select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Categoria</label>
                                    <select class="form-select form-select-sm" name="cambio_nombre_lote_categoria_id" id="cambio_nombre_lote_categoria_id" onchange="actualizarTabla()"></select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Sub Categoria</label>
                                    <select class="form-select form-select-sm" name="cambio_nombre_lote_sub_categoria_id" id="cambio_nombre_lote_sub_categoria_id" onchange="actualizarTabla()"></select>
                                </div>
                            </div>
                        </div>
                        <hr>
                        <h6 class="text-info text-center">CAMPOS DE EDICION</h6>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Nombre</label>
                                    <input type="hidden" name="nombre_original" id="nombre_original">
                                    <input class="form-control form-control-sm" type="text" name="cambio_nombre_lote_nombre" id="cambio_nombre_lote_nombre">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Precio de venta</label>
                                    <input class="form-control form-control-sm" type="number" step="0.01" name="cambio_nombre_lote_precio_venta" id="cambio_nombre_lote_precio_venta">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Garantia</label>
                                    <input class="form-control form-control-sm" type="number" step="0.01" name="cambio_nombre_lote_garantia" id="cambio_nombre_lote_garantia">
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <div class="row">
                        <div class="col-md-12">
                            <button class="btn btn-sm w-100 btn-success" onclick="guardarProductoLote()">Guardar</button>
                        </div>
                    </div>
                </div>
                <!--end::Modal body-->
            </div>
        </div>
        <!--end::Modal dialog-->
    </div>
    <!--end::Modal - Add task-->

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
                            LISTADO DE PRODUCTOS CON SERIE</h3>
                        <div class="card-toolbar">
                            <div class="row">
                                @rol(1){{-- ADMIN --}}
                                <div class="col-md-6">
                                    <a class="btn btn-sm fw-bold btn-success ml-5" onclick="modalProductoMasivo()"><i
                                            class="fa fa-upload"></i>Registro Masivo</a>
                                </div>
                                <div class="col-md-6">
                                    <a class="btn btn-sm fw-bold btn-primary" onclick="modalNuevoProducto()"><i
                                            class="fa fa-plus"></i>Nuevo Producto</a>
                                </div>
                                @endrol
                            </div>
                        </div>
                    </div>
                    <div class="card-body py-4">
                        {{-- <div id="table_listado">

                        </div> --}}

                        <div style="overflow-x:auto;">
                            <div class="row mb-3">

                                <div class="col-md-3">

                                    <label class="form-label">Filtrar Estado</label>

                                    <select id="filtroEstado" class="form-select form-select-sm">
                                        <option value=""> TODOS </option>
                                        <option value="DISPONIBLE"> DISPONIBLE </option>
                                        <option value="VENDIDO"> VENDIDO </option>
                                        <option value="DE BAJA"> DE BAJA </option>
                                        <option value="EN SOPORTE"> EN SOPORTE </option>
                                    </select>

                                </div>

                                <div class="col-md-3">
                                    <label class="form-label">Sucursal</label>
                                    <select id="filtroSucursal" class="form-select form-select-sm">
                                        <option value=""> TODOS </option>
                                        @foreach ($sucursales as $sucursal)
                                        <option value="{{ $sucursal->id }}">{{ $sucursal->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-1">
                                    <button class="btn btn-success btn-sm mt-9 w-100" title="Descargar Excel de productos con serie" onclick="descargarExcelProductoSerie()"><i class="fa fa-file-excel"></i></button>
                                </div>

                            </div>
                            <table class="table align-middle table-row-dashed fs-7 gy-5" id="kt_table_users">
                                <thead>
                                    <tr class="text-start text-muted fw-bold fs-8 text-uppercase gs-0">
                                        <th>Nombre</th>
                                        <th>Numero de Serie</th>
                                        <th>Sucursal</th>
                                        <th>Precio Compra</th>
                                        <th>Precio Venta</th>
                                        <th>Caracteristicas</th>
                                        <th>Multiuso</th>
                                        <th>Estado</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                            </table>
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

        const user = @json($user);
        const subCategorias = @json($subCategorias);
        var tablaProductos;
        var CATEGORIA_LOTE = [];
        var SUB_CATEGORIA_LOTE = [];
        var PRODUCTOS = [];

        let tablaProductosLote = $('#tablaProductosLote').DataTable({
            processing: true,
            paging: true,
            searching: true,
            ordering: true,
            responsive: true,
            autoWidth: false,
            pageLength: 5,
            lengthMenu: [5, 10, 25, 50],

            language: {
                processing: "Procesando...",
                search: "Buscar:",
                lengthMenu: "Mostrar _MENU_ registros",
                info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                infoEmpty: "Mostrando 0 registros",
                infoFiltered: "(filtrado de _MAX_ registros)",
                loadingRecords: "Cargando...",
                zeroRecords: "No se encontraron registros",
                emptyTable: "No hay productos disponibles",
                paginate: {
                    first: "Primero",
                    previous: "Anterior",
                    next: "Siguiente",
                    last: "Último"
                }
            },

            columns: [
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    render: function(data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                {
                    data: 'nombre',
                    defaultContent: '-'
                },
                {
                    data: 'sucursal_nombre',
                    defaultContent: '-'
                },
                {
                    data: null,
                    render: function(data, type, row) {
                        return row.sub_categoria?.categoria?.nombre ?? '-';
                    }
                },
                {
                    data: null,
                    render: function(data, type, row) {
                        return row.sub_categoria?.nombre ?? '-';
                    }
                },
                {
                    data: 'stock',
                    className: 'text-center',
                    render: function(data, type, row) {

                        if (type !== 'display') {
                            return Number(data ?? 0);
                        }

                        return `
                            <span class="badge bg-success">
                                ${data ?? 0}
                            </span>
                        `;
                    }
                }
            ]
        });

        $(document).ready(function() {
            // ajaxListado();

            $('#numero_serie').on('input', function() {
                if (this.value.length > 0) {
                    $('#div_minimo_stock').addClass('d-none');
                    $('#div_select_sucursal').removeClass('d-none');
                } else {
                    $('#div_minimo_stock').removeClass('d-none');
                    $('#div_select_sucursal').addClass('d-none');
                }
            });

            $('#categoria_id').on('change', function() {
                const categoriaId = this.value;
                const selectSubCategoria = document.getElementById('sub_categoria_id');
                const divSubCategoria = document.getElementById('div_subcategoria');

                // Limpiar opciones anteriores
                selectSubCategoria.innerHTML = '<option></option>';
                if (!categoriaId) {
                    return;
                }

                // Filtrar las subcategorías que pertenecen a esta categoría
                const subcats = subCategorias.filter(sub => sub.categoria_id == categoriaId);

                if (subcats.length > 0) {

                    subcats.forEach(sub => {
                        const option = document.createElement('option');
                        option.value = sub.id;
                        option.text = sub.nombre;
                        selectSubCategoria.appendChild(option);
                    });
                }else{
                    Swal.fire({
                        icon: 'error',
                        title: 'Categoria sin SubCategorias',
                        text: 'Por favor, asegurese que la categoria tiene sub categorias para el correcto registro del nuevo producto.',
                    });
                }

                // Resetear Select2 si estás usándolo
                if ($(selectSubCategoria).hasClass("select2-hidden-accessible")) {
                    $(selectSubCategoria).val(null).trigger('change');
                }
            });

            tablaProductos = $('#kt_table_users').DataTable({

                processing: true,
                serverSide: true,
                responsive: true,

                dom:
                "<'row mb-3'" + "<'col-md-6 d-flex align-items-center'l>" + "<'col-md-6 d-flex justify-content-end'f>" + ">"
                    + "<'table-responsive'tr>" + "<'row mt-3'" + "<'col-md-5'i>" + "<'col-md-7 d-flex justify-content-end'p>" + ">" ,

                ajax: {
                    url: "{{ route('producto.ajaxListadoSerie') }}",
                    type: "POST",
                    data: function (d) {
                        d._token = "{{ csrf_token() }}";
                        d.estado_producto = $('#filtroEstado').val();
                        d.sucursal = $('#filtroSucursal').val();
                    }
                },
                pageLength: 10,
                columns: [
                    { data: 'nombre', name: 'nombre' },
                    { data: 'numero_serie', name: 'numero_serie' },
                    { data: 'sucursal', name: 'sucursal' },
                    { data: 'precio_compra', name: 'precio_compra' },
                    { data: 'precio_venta', name: 'precio_venta' },
                    { data: 'caracteristicas', name: 'caracteristicas' },
                    { data: 'multiuso', name: 'multiuso' },
                    { data: 'estado_badge', name: 'estado_producto' },
                    { data: 'acciones', orderable: false, searchable: false }
                ],
                language: {
                    paginate: {
                        first : 'Primero',
                        last : 'Último',
                        next : 'Siguiente',
                        previous: 'Anterior'
                    },
                    search : 'Buscar:',
                    lengthMenu: 'Mostrar _MENU_ registros',
                    info : 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                    emptyTable: 'No hay datos disponibles',
                    processing: 'Cargando...'
                }
            });

            $('#filtroEstado').on('change', function () {
                tablaProductos.ajax.reload();
            });

            $('#filtroSucursal').on('change', function () {
                tablaProductos.ajax.reload();
            });
        });

        function ajaxListado() {

            tablaProductos.ajax.reload(null, false);

            // let datos = {};
            // $.ajax({
            //     url: "{{ route('producto.ajaxListadoSerie') }}",
            //     method: "POST",
            //     data: datos,
            //     success: function(resultado) {

            //         if (resultado.estado) {
            //             $('#table_listado').html(resultado.data.listado)
            //         } else {

            //         }
            //         // Ocultar SweetAlert2 cuando la solicitud sea exitosa
            //         // Swal.close();
            //     }
            // })
        }

        function limpiarErorres() {
            $('.error-message').html('');
            $('.is-invalid').removeClass('is-invalid');
        }

        function modalNuevoProducto() {
            limpiarErorres();
            //$('#div_minimo_stock').removeClass('d-none');
            $('#div_select_sucursal').addClass('d-none');

            $('#id').val(0);
            $('#nombre').val('');
            $('#precio_compra').val('');
            $('#precio_venta').val('');
            $('#minimo_stock').val('');
            $('#numero_serie').val('');
            $('#numero_imei').val('');
            $('#caracteristicas').val('');
            $('#multiuso').val('');
            $('#garantia').val('');
            $('#select_sucursal_id').val(null).trigger('change');
            $('#categoria_id').val(null).trigger('change');
            $('#sub_categoria_id').val(null).trigger('change');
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
            console.log(producto);


            if (producto.numero_serie.length > 0) {
                $('#div_minimo_stock').addClass('d-none');
                $('#div_select_sucursal').removeClass('d-none');
                $('#select_sucursal_id').val(producto.movimientos[0].sucursal_id).trigger('change');

                if (user.rol_id == 6 || user.rol_id == 3) {
                    $('#numero_serie').attr('readonly', true);
                }
            } else {
                $('#div_minimo_stock').removeClass('d-none');
                $('#div_select_sucursal').addClass('d-none');
            }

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

            // Seleccionar categoría y subcategoría
            if (producto.sub_categoria_id) {
                // Buscar la subcategoría del producto
                let subcat = subCategorias.find(s => s.id == producto.sub_categoria_id);
                if (subcat) {
                    // Seleccionar categoría correspondiente
                    $('#categoria_id').val(subcat.categoria_id).trigger('change');

                    // Filtrar y cargar subcategorías de esa categoría
                    let opciones = subCategorias
                        .filter(s => s.categoria_id == subcat.categoria_id)
                        .map(s => `<option value="${s.id}">${s.nombre}</option>`)
                        .join('');

                    $('#sub_categoria_id').html(opciones);

                    // Seleccionar la subcategoría del producto
                    $('#sub_categoria_id').val(producto.sub_categoria_id).trigger('change');
                }
            }

            $('#modalProducto').modal('show');
        }

        function eliminarProducto(producto) {
            Swal.fire({
                title: "Quieres dar de baja el producto " + producto.nombre,
                text: "Ya no podras recuperarlo!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Si, dar de baja!",
                cancelButtonText: "No, cancelar!",
                reverseButtons: true
            }).then(function(result) {
                if (result.value) {
                    $.ajax({
                        url: "{{ route('producto.darBajaProducto') }}",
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
            let datos = $('#formularioTransferenciaSucursal').serializeArray();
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
                url: "{{ route('producto.descargarFormatoImportarSerieExcel') }}",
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

                Swal.fire({
                    title: 'Importando...',
                    text: 'Espere un momento',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                $.ajax({
                    url: "{{ route('producto.importarServiciosProductosSerieExcel') }}",
                    method: "POST",
                    data: datos,

                    contentType: false,
                    processData: false,
                    cache: false,

                    xhrFields: {
                        responseType: 'blob'
                    },

                    dataType: 'binary',

                    success: function(data, status, xhr) {

                        Swal.close();

                        const contentType = xhr.getResponseHeader('Content-Type');

                        console.log(contentType);

                        // ==================================================
                        // SI ES EXCEL
                        // ==================================================
                        if (
                            contentType &&
                            contentType.includes(
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                            )
                        ) {

                            Swal.fire({
                                icon: 'warning',
                                title: 'ERROR!',
                                text: 'Se encontraron errores. Se descargará el Excel.'
                            });

                            const blob = new Blob([data], {
                                type: contentType
                            });

                            const link = document.createElement('a');

                            link.href = window.URL.createObjectURL(blob);

                            link.download = 'errores_importacion.xlsx';

                            document.body.appendChild(link);

                            link.click();

                            document.body.removeChild(link);

                            $('#modalRegistroMasivo').modal('hide');

                            return;
                        }

                        // ==================================================
                        // SI ES JSON
                        // ==================================================

                        const reader = new FileReader();

                        reader.onload = function() {

                            const respuesta = JSON.parse(reader.result);

                            console.log(respuesta);

                            if (respuesta.estado === 'success') {

                                Swal.fire({
                                    icon: 'success',
                                    title: 'EXITO!',
                                    text: respuesta.text
                                });

                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'ERROR!',
                                    text: respuesta.text
                                });
                            }

                            $('#modalRegistroMasivo').modal('hide');
                            ajaxListado();
                            $('#boton_importar_datos_excel').prop('disabled', false);
                        };
                        reader.readAsText(data);
                    },
                    error: function(xhr) {
                        Swal.close();
                        Swal.fire({
                            icon: 'error',
                            title: 'ERROR!',
                            text: 'Ocurrió un error inesperado'
                        });
                        $('#boton_importar_datos_excel').prop('disabled', false);
                    }
                });

            } else {

                $("#formulario_importar_servicios_productos_excel")[0].reportValidity();

                $('#boton_importar_datos_excel').prop('disabled', false);
            }
        }

        //GUARDAR SOPORTE
        function guardarSoporte(producto){

            Swal.fire({
                title: "Quieres enviar a soporte el producto "+producto.nombre+" - "+producto.numero_serie,
                text: "El producto ya no estara disponible para la venta!",
                input: "text", // Agrega un input de tipo texto
                inputAttributes: {
                    autocapitalize: "off"
                },
                inputLabel: "¿Por qué quieres enviar a soporte este producto?", // Opcional: etiqueta para el input
                inputPlaceholder: "Ingresa un motivo aquí...", // Opcional: placeholder para el input
                inputValidator: (value) => { // Opcional: validación para el input
                    if (!value) {
                        return "¡Necesitas escribir algo para continuar!"
                    }
                },
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Si, Enviar a Soporte!",
                cancelButtonText: "No, cancelar!",
                reverseButtons: true,
            }).then(function(result) {
                if (result.isConfirmed) {
                    // El valor ingresado por el usuario está en result.value
                    let motivo = result.value;

                    // Prepara los datos para enviar al servidor
                    let data = {
                        ...producto, // Copia los datos de "producto"
                        descripcion_soporte: motivo // Agrega el motivo al objeto de datos
                    };
                    $.ajax({
                        url: "{{ route('garantia.guardarSoporte') }}",
                        method: "POST",
                        data: data,
                        success: function (resultado) {
                            if(resultado.estado){
                                Swal.fire({
                                    title: "EL PRODUCTO SE ENCUENTRA EN SOPORTE.",
                                    icon: "success",
                                    timer: 2000, // Se cierra en 2 segundos
                                    showConfirmButton: false
                                });
                                ajaxListado();
                            }else{
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: 'Ocurrió un error inesperado.',
                                });
                            }
                        },
                        error: function (xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Ocurrió un error inesperado.',

                            });
                        }
                    });
                } else if (result.isDismissed) {
                    Swal.fire(
                        "Cancelado",
                        "La operacion fue cancelada",
                        "error"
                    )
                }
            });
        }

        function datosProductoLote(producto){

            $.ajax({
                url: "{{ route('producto.datosProductoLote') }}",
                method: "POST",
                data: {
                    producto:producto.id
                },
                success: function(resultado) {
                    if (resultado.estado) {
                        $('#nombre_busqueda_lote').text(producto.nombre);
                        $('#cambioProductos').hide();

                        $('#nombre_original').val(producto.nombre);

                        // GUARDAR INFORMACIÓN DEL SERVIDOR
                        PRODUCTOS = resultado.data.productos || [];
                        CATEGORIA_LOTE = resultado.data.categorias || [];
                        SUB_CATEGORIA_LOTE = resultado.data.subcategorias || [];

                        let selectSucursal = $('#cambio_nombre_lote_sucursal_id');
                        selectSucursal.empty();
                        selectSucursal.append('<option value="">Todos los sucursales</option>');
                        resultado.data.sucursales.forEach(e => {
                            selectSucursal.append(
                                `<option value="${e.id}">${e.nombre}</option>`
                            );
                        });

                        selectSucursal.val('');

                        // LLENAR CATEGORÍAS SEGÚN LOS PRODUCTOS
                        llenarCategoriasLote();

                        // MOSTRAR MODAL
                        $('#cambio_nombre_lote_nombre').val(producto.nombre);
                        $('#cambio_nombre_lote_precio_venta').val(null);
                        $('#cambio_nombre_lote_garantia').val(null);

                        $('#modalProductoLote').modal('show');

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

        function mostrarTablaCambios(){
            const contenedor = $('#cambioProductos');

            if (contenedor.is(':visible')) {
                contenedor.slideUp(200);
            } else {
                contenedor.slideDown(200, function() {

                    tablaProductosLote.columns.adjust();

                    if (tablaProductosLote.responsive) {
                        tablaProductosLote.responsive.recalc();
                    }

                    tablaProductosLote.draw(false);
                });
            }
        }

        function actualizarTabla() {

            const sucursalId = $('#cambio_nombre_lote_sucursal_id').val();
            const categoriaId = $('#cambio_nombre_lote_categoria_id').val();
            const subCategoriaId = $('#cambio_nombre_lote_sub_categoria_id').val();

            const productosFiltrados = PRODUCTOS.filter(producto => {

                const cumpleSucursal = !sucursalId ||
                    String(producto.sucursal_id) === String(sucursalId);

                const cumpleCategoria = !categoriaId ||
                    String(producto.sub_categoria?.categoria_id) === String(categoriaId);

                const cumpleSubCategoria = !subCategoriaId ||
                    String(producto.sub_categoria_id) === String(subCategoriaId);

                return cumpleSucursal &&
                    cumpleCategoria &&
                    cumpleSubCategoria;
            });

            tablaProductosLote.clear();
            tablaProductosLote.rows.add(productosFiltrados);
            tablaProductosLote.draw();
        }

        // =====================================================
        // LLENAR CATEGORÍAS SEGÚN LA SUCURSAL SELECCIONADA
        // =====================================================
        function llenarCategoriasLote() {

            const sucursalId = $('#cambio_nombre_lote_sucursal_id').val();

            const selectCategoria = $('#cambio_nombre_lote_categoria_id');

            selectCategoria.empty();
            selectCategoria.append(
                new Option('Todas las categorías', '')
            );

            // FILTRAR PRODUCTOS DE LA SUCURSAL
            const productosSucursal = PRODUCTOS.filter(producto => {
                return !sucursalId ||
                    String(producto.sucursal_id) === String(sucursalId);
            });

            // OBTENER LOS IDs DE CATEGORÍAS QUE TIENEN PRODUCTOS
            const categoriasIds = new Set();

            productosSucursal.forEach(producto => {
                const categoriaId = producto.sub_categoria?.categoria_id;

                if (categoriaId != null) {
                    categoriasIds.add(String(categoriaId));
                }
            });

            // LLENAR SIN DUPLICADOS
            CATEGORIA_LOTE.forEach(categoria => {

                if (categoriasIds.has(String(categoria.id))) {
                    selectCategoria.append(
                        new Option(categoria.nombre, categoria.id)
                    );
                }

            });

            selectCategoria.val('');

            // ACTUALIZAR SUBCATEGORÍAS
            llenarSubCategoriasLote();
        }


        // =====================================================
        // LLENAR SUBCATEGORÍAS SEGÚN SUCURSAL Y CATEGORÍA
        // =====================================================
        function llenarSubCategoriasLote() {

            const sucursalId = $('#cambio_nombre_lote_sucursal_id').val();
            const categoriaId = $('#cambio_nombre_lote_categoria_id').val();

            const selectSubCategoria = $('#cambio_nombre_lote_sub_categoria_id');

            selectSubCategoria.empty();
            selectSubCategoria.append(
                new Option('Todas las subcategorías', '')
            );

            // FILTRAR PRODUCTOS POR SUCURSAL Y CATEGORÍA
            const productosFiltrados = PRODUCTOS.filter(producto => {

                const cumpleSucursal = !sucursalId ||
                    String(producto.sucursal_id) === String(sucursalId);

                const cumpleCategoria = !categoriaId ||
                    String(producto.sub_categoria?.categoria_id) === String(categoriaId);

                return cumpleSucursal && cumpleCategoria;
            });

            // OBTENER IDs DE SUBCATEGORÍAS DISPONIBLES
            const subCategoriasIds = new Set();

            productosFiltrados.forEach(producto => {

                if (producto.sub_categoria_id != null) {
                    subCategoriasIds.add(String(producto.sub_categoria_id));
                }

            });

            // LLENAR SUBCATEGORÍAS SIN REPETIR
            SUB_CATEGORIA_LOTE.forEach(subCategoria => {

                if (subCategoriasIds.has(String(subCategoria.id))) {
                    selectSubCategoria.append(
                        new Option(subCategoria.nombre, subCategoria.id)
                    );
                }

            });

            selectSubCategoria.val('');

            actualizarTabla();
        }

        function guardarProductoLote(){
            let datos = $('#formularioProductoLoteEdicion').serializeArray();
            $.ajax({
                url: "{{ route('producto.guardarProductoLote') }}",
                method: "POST",
                data: datos,
                success: function(resultado) {

                    if (resultado.estado) {

                        let cantidad = resultado.data.cantidadActualizados;

                        Swal.fire({
                            icon: 'success',
                            title: 'Exito',
                            text: 'Se modifico '+cantidad+' registros con exito',
                            timer: 9000
                        });

                        ajaxListado();

                        $('#modalProductoLote').modal('hide');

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

        function descargarExcelProductoSerie(){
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
                url: "{{ route('producto.descargarExcelProductoSerie') }}",
                method: "POST",
                data: {
                    tipo:$('#filtroEstado').val(),
                    sucursal:$('#filtroSucursal').val(),
                },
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
                    link.download = 'ImportarServiciosProductosConSerie.xlsx'; // Nombre del archivo Excel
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
    </script>
@endsection
