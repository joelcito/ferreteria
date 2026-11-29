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
                            <div class="col-md-4">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Nombre</label>
                                    <input type="text" class="form-control form-control-sm" id="nombre"
                                        name="nombre">
                                    <div class="text-danger error-message" id="error-nombre"></div>
                                </div>
                            </div>
                            <div class="col-md-4">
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
                            <div class="col-md-4" id="div_subcategoria">
                                <div class="fv-row mb-7">
                                    <label class="fs-6 fw-semibold form-label mb-2 required">Sub Categoria</label>
                                    <select data-control="select2" data-placeholder="Seleccione"
                                        data-dropdown-parent="#modalProducto" class="form-select form-select-solid fw-bold"
                                        name="sub_categoria_id" id="sub_categoria_id">
                                        <option></option>
                                    </select>
                                    <div class="text-danger error-message" id="error-sub_categoria_id"></div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Precio Compra</label>
                                    <input type="number" class="form-control form-control-sm" id="precio_compra"
                                        name="precio_compra">
                                    <div class="text-danger error-message" id="error-precio_compra"></div>
                                </div>
                            </div>
                            <div class="col-md">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Precio Venta</label>
                                    <input type="number" class="form-control form-control-sm" id="precio_venta"
                                        name="precio_venta">
                                    <div class="text-danger error-message" id="error-precio_venta"></div>
                                </div>
                            </div>
                            <div class="col-md" id="div_minimo_stock">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Minimo Stock</label>
                                    <input type="text" class="form-control form-control-sm" id="minimo_stock"
                                        name="minimo_stock">
                                    <div class="text-danger error-message" id="error-minimo_stock"></div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-check">
                                    <br><br>
                                    <input class="form-check-input" type="checkbox" value="false" id="accesorio" name="accesorio"/>
                                    <label class="form-check-label" for="accesorio">
                                        Accesorio
                                    </label>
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
                            LISTADO DE PRODUCTOS SIN SERIE</h3>
                        <div class="card-toolbar">
                            <div class="row">
                                {{-- <div class="col-md-4">
                                    <a class="btn btn-sm fw-bold btn-danger ml-5" onclick="modalStockMasivo()"><i class="fa fa-upload"></i>Registro Stock Masivo</a>
                                </div> --}}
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

        const subCategorias = @json($subCategorias);
        $(document).ready(function() {
            ajaxListado();

            //OPCION PARA ACCESORIO
            $('#accesorio').on('click', function() {
                if (this.checked) {
                    this.value = 'true';
                } else {
                    this.value = 'false';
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
            $('#nombre').val('');
            $('#precio_compra').val('');
            $('#precio_venta').val('');
            $('#minimo_stock').val('');
            $('#numero_imei').val('');
            $('#caracteristicas').val('');
            $('#multiuso').val('');
            $('#accesorio').prop('checked', false);
            $('#accesorio').val('false');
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
