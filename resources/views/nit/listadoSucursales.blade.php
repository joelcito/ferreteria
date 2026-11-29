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
    <div class="modal fade" id="modalSucusal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header" id="kt_modal_add_user_header">
                    <h3 class="fw-bold">FORMULARIO DE SUCURSAL123 <span class="text-info" id="nombre_busqueda"></span></h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body scroll-y">
                    <form id="formularioSucursal">
                        <input type="hidden" name="id" id="id">
                        <input type="hidden" name="nit_id" id="nit_id" value="{{ $nit->id }}">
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
                                    <label class="required fw-semibold fs-6 mb-2">Codigo Sucursal</label>
                                    <input type="number" min="0" class="form-control form-control-sm"
                                        id="codigo_sucursal" name="codigo_sucursal">
                                    <div class="text-danger error-message" id="error-codigo_sucursal"></div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Direccion</label>
                                    <input type="text" class="form-control form-control-sm" id="direccion"
                                        name="direccion">
                                    <div class="text-danger error-message" id="error-direccion"></div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <div class="row">
                        <div class="col-md-12">
                            <button class="btn btn-sm w-100 btn-success" onclick="guardarSucursal()">Guardar</button>
                        </div>
                    </div>
                </div>
                <!--end::Modal body-->
            </div>
        </div>
        <!--end::Modal dialog-->
    </div>
    <!--end::Modal - Add task-->

    <!--begin::Modal - Adjust Balance-->
    <div class="modal fade" id="modal_puntos_ventas" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-1000px">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bold">Puntos de ventas del sucursal <span class="text-info" id="name_sucursal"></span>
                    </h2>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                        <i class="ki-duotone ki-cross fs-1">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                    </div>
                </div>
                {{-- <div class="modal-body scroll-y mx-5 mx-xl-15 my-7"> --}}
                <div class="modal-body scroll-y">
                    <div id="tabla_puntos_ventas">

                    </div>
                </div>
            </div>
            <!--end::Modal content-->
        </div>
        <!--end::Modal dialog-->
    </div>
    <!--end::Modal - New Card-->

    <!--end::Modal - New Card-->
    <div class="modal fade" id="modal_genera_cuis" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-500px">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bold">Formulario Generar Cuis</h2>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                        <i class="ki-duotone ki-cross fs-1">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                    </div>
                </div>
                <div class="modal-body scroll-y">
                    <form id="formulario_genera_cuis">
                        <div class="row">
                            <div class="col-md-12">
                                <label class="fs-6 fw-semibold form-label mb-2">Ambiente</label>
                                <select data-control="select2" data-placeholder="Seleccione"
                                    data-dropdown-parent="#modal_genera_cuis" data-hide-search="true"
                                    class="form-select form-select-solid fw-bold" disabled>
                                    <option></option>
                                    <option value="2" {{ $nit->codigo_ambiente == 2 ? 'selected' : '' }}>Desarrollo
                                    </option>
                                    <option value="1" {{ $nit->codigo_ambiente == 1 ? 'selected' : '' }}>Produccion
                                    </option>
                                </select>
                                <input type="hidden" name="nit_id" id="nit_id" value="{{ $nit->id }}">
                                <input type="hidden" name="codigo_punto_venta_id_cuis" id="codigo_punto_venta_id_cuis">
                                <input type="hidden" name="codigo_sucursal_id_cuis" id="codigo_sucursal_id_cuis">
                            </div>
                        </div>
                        <div class="row mt-5">
                            <div class="col-md-12">
                                <label class="fs-6 fw-semibold form-label mb-2">Modalidad</label>
                                <select data-control="select2" data-placeholder="Seleccione"
                                    data-dropdown-parent="#modal_genera_cuis" data-hide-search="true"
                                    class="form-select form-select-solid fw-bold" name="modalidad_cuis"
                                    id="modalidad_cuis" disabled>
                                    <option></option>
                                    <option value="1" {{ $nit->codigo_modalidad == 1 ? 'selected' : '' }}>Electronica
                                        en
                                        Linea</option>
                                    <option value="2" {{ $nit->codigo_modalidad == 2 ? 'selected' : '' }}>
                                        Computarizada
                                        en Linea</option>
                                </select>
                            </div>
                        </div>
                        <div class="row mt-5">
                            <div class="col-md-6">
                                <button type="button" class="btn btn-dark w-100 btn-sm"
                                    onclick="volverPuntoVenta()">Volver Punto Venta</button>
                            </div>
                            <div class="col-md-6">
                                <button type="button" class="btn btn-success w-100 btn-sm"
                                    onclick="generarCuis()">Generar</button>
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

    <!--begin::Modal - Adjust Balance-->
    <div class="modal fade" id="modal_actividades_economicas" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-1000px">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bold">Actividades economicas</h2>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                        <i class="ki-duotone ki-cross fs-1">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                    </div>
                </div>
                <div class="modal-body scroll-y">
                    <div id="tabla_activiades_economicas">

                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <button class="btn btn-dark w-100 btn-sm" onclick="volverPuntoVentas()">Volver Punto
                                Ventas</button>
                        </div>
                    </div>
                </div>
            </div>
            <!--end::Modal content-->
        </div>
        <!--end::Modal dialog-->
    </div>
    <!--end::Modal - New Card-->

    <!--end::Modal - New Card-->
    <div class="modal fade" id="modal_sincronizar_actividad" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-500px">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bold">Formulario Sincronizacion Actividades Economicas</h2>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                        <i class="ki-duotone ki-cross fs-1">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                    </div>
                </div>
                <div class="modal-body scroll-y">
                    <form id="formulario_sincronizar_actividades_economicas">
                        <div class="row">
                            <div class="col-md-12">
                                <label class="fs-6 fw-semibold form-label mb-2">Ambiente</label>
                                <select data-control="select2" data-placeholder="Seleccione"
                                    data-dropdown-parent="#modal_genera_cuis" data-hide-search="true"
                                    class="form-select form-select-solid fw-bold" name="codigo_ambiente_cuis"
                                    id="codigo_ambiente_cuis" disabled>
                                    <option></option>
                                    <option value="2" {{ $nit->codigo_ambiente == 2 ? 'selected' : '' }}>Desarrollo
                                    </option>
                                    <option value="1" {{ $nit->codigo_ambiente == 1 ? 'selected' : '' }}>Produccion
                                    </option>
                                </select>
                                <input type="hidden" name="punto_venta_id_sincronizar_actividad"
                                    id="punto_venta_id_sincronizar_actividad">
                                <input type="hidden" name="sucuarsal_id_sincronizar_actividad"
                                    id="sucuarsal_id_sincronizar_actividad">
                                <input type="hidden" name="nit_id_sincronizar_actividades_economicas"
                                    id="nit_id_sincronizar_actividades_economicas" value="{{ $nit->id }}">
                            </div>
                        </div>
                        <div class="row mt-5">
                            <div class="col-md-6">
                                <button type="button" class="btn btn-dark w-100 btn-sm"
                                    onclick="cancelarSincronizacion()">Cancelar</button>
                            </div>
                            <div class="col-md-6">
                                <button type="button" class="btn btn-success w-100 btn-sm"
                                    onclick="sincronizarActividades()">Sincronizar</button>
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

    <!--begin::Modal - Adjust Balance-->
    <div class="modal fade" id="modal_lista_producto_servicios" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-1000px">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bold">Lista Productos Servicios</h2>
                    <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                        <i class="ki-duotone ki-cross fs-1">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                    </div>
                </div>
                <div class="modal-body scroll-y">
                    <div id="tabla_lista_producto_servicios">

                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <button class="btn btn-dark w-100 btn-sm"
                                onclick="volverPuntoVentasProductoServicios()">Volver Punto Ventas</button>
                        </div>
                    </div>
                </div>
            </div>
            <!--end::Modal content-->
        </div>
        <!--end::Modal dialog-->
    </div>
    <!--end::Modal - New Card-->


    <!--begin::Modal - Adjust Balance-->
    <div class="modal fade" id="modal_new_punto_venta" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered mw-400px">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bold">Formulario de Punto de Venta</h2>
                </div>
                <div class="modal-body scroll-y">
                    <form id="formulario_punto_venta">
                        <div class="row">
                            <div class="col-md-12">
                                <label class="fs-6 fw-semibold form-label mb-2">Ambiente</label>
                                <select data-control="select2" data-placeholder="Seleccione" data-hide-search="true"
                                    class="form-select form-select-solid fw-bold" name="codigo_ambiente_punto_venta"
                                    id="codigo_ambiente_punto_venta" data-dropdown-parent="#modal_new_punto_venta"
                                    disabled>
                                    <option></option>
                                    <option value="2" {{ $nit->codigo_ambiente == 2 ? 'selected' : '' }}>Desarrollo
                                    </option>
                                    <option value="1" {{ $nit->codigo_ambiente == 1 ? 'selected' : '' }}>Produccion
                                    </option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <label class="fs-6 fw-semibold form-label mb-2">Modalidad</label>
                                <select data-control="select2" data-placeholder="Seleccione" data-hide-search="true"
                                    class="form-select form-select-solid fw-bold" name="codigo_modalidad_punto_venta"
                                    id="codigo_modalidad_punto_venta" data-dropdown-parent="#modal_new_punto_venta"
                                    disabled>
                                    <option></option>
                                    <option value="1" {{ $nit->codigo_modalidad == 1 ? 'selected' : '' }}>Electronica
                                        en
                                        Linea</option>
                                    <option value="2" {{ $nit->codigo_modalidad == 2 ? 'selected' : '' }}>
                                        Computarizada en
                                        Linea</option>
                                </select>
                            </div>
                        </div>
                        <div class="row mt-5">
                            <div class="col-md-12">
                                <label class="fs-6 fw-semibold form-label mb-2 required">Nombre</label>
                                <input type="text" class="form-control fw-bold form-control-solid"
                                    name="nombre_punto_venta" id="nombre_punto_venta" required>
                                <label for="">sucursal_id_punto_venta</label>
                                <input type="text" name="sucursal_id_punto_venta" id="sucursal_id_punto_venta"
                                    required>
                            </div>
                        </div>
                        <div class="row mt-5">
                            <div class="col-md-12">
                                <label class="fs-6 fw-semibold form-label mb-2 required">Descripcion Punto Venta</label>
                                <input type="text" class="form-control fw-bold form-control-solid"
                                    name="descripcion_punto_venta" id="descripcion_punto_venta" required>
                            </div>
                        </div>
                        <div class="row mt-5">
                            <div class="col-md-12">
                                <label class="fs-6 fw-semibold form-label mb-2 required">Tipo Punto Venta</label>
                                <select data-control="select2" data-placeholder="Seleccione" data-hide-search="true"
                                    class="form-select form-select-solid fw-bold" name="codigo_tipo_punto_id_punto_venta"
                                    id="codigo_tipo_punto_id_punto_venta" data-dropdown-parent="#modal_new_punto_venta"
                                    required>
                                    <option></option>
                                    @foreach ($siat_tipo_ventas as $tpv)
                                        <option value="{{ $tpv->codigo_clasificador }}">{{ $tpv->descripcion }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </form>
                    <div class="row mt-5">
                        <div class="col-md-6">
                            <button class="btn btn-sm btn-success w-100" onclick="guardarPuntoVenta()">Guardar</button>
                        </div>
                        <div class="col-md-6">
                            <button class="btn btn-sm btn-dark w-100"
                                onclick="cancelarCreacionPuntoVenta()">Cancelar</button>
                        </div>
                    </div>
                </div>
            </div>
            <!--end::Modal content-->
        </div>
        <!--end::Modal dialog-->
    </div>
    <!--end::Modal - New Card-->

    <!--begin::Content wrapper-->
    <div class="d-flex flex-column flex-column-fluid">
        <div id="kt_app_content" class="app-content flex-column-fluid">
            <!--begin::Content container-->
            <div id="kt_app_content_container" class="app-container container-xxlg">
                <!--begin::Card-->
                <div class="card">
                    <div class="card-header flex-wrap bg-light-info py-4">
                        <h3
                            class="card-title page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                            NIT: {{ $nit->numero }}</h3>
                        <div class="card-toolbar">
                        </div>
                    </div>
                    <div class="card-body py-4">
                        <div class="col-md-12">
                            <div class="mb-5 hover-scroll-x">
                                <div class="d-grid">
                                    <ul class="nav nav-tabs flex-nowrap text-nowrap">
                                        <li class="nav-item w-100">
                                            <a class="nav-link active btn btn-active-light-info btn-color-gray-600 btn-active-color-primary rounded-bottom-0"
                                                data-bs-toggle="tab" href="#kt_tab_pane_1">SUCURSALES</a>
                                        </li>
                                        {{-- <li class="nav-item w-100">
                                            <a class="nav-link btn btn-active-light-info btn-color-gray-600 btn-active-color-primary rounded-bottom-0"
                                                data-bs-toggle="tab" href="#kt_tab_pane_2">PRODUCTO SERVICIOS</a>
                                        </li>
                                        <li class="nav-item w-100">
                                            <a class="nav-link btn btn-active-light-info btn-color-gray-600 btn-active-color-primary rounded-bottom-0"
                                                data-bs-toggle="tab" href="#kt_tab_pane_3">ACTIVIDADES ECONOMICAS</a>
                                        </li> --}}
                                    </ul>
                                </div>
                            </div>

                            <div class="tab-content" id="myTabContent">
                                <div class="tab-pane fade show active" id="kt_tab_pane_1" role="tabpanel">
                                    <div class="row">
                                        <div class="col-md-2">
                                            <a class="btn btn-sm fw-bold btn-primary" onclick="modalNuevoSucursal()"><i
                                                    class="fa fa-plus"></i>Nueva Sucursal</a>
                                        </div>
                                        <div class="col-md-12">
                                            <div id="table_listado_sucursales"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane fade" id="kt_tab_pane_2" role="tabpanel">
                                    <div class="row">
                                        <div class="col-md-2">
                                            {{-- AQUI VA EL BOTON DE SINCRONIZACION --}}
                                        </div>
                                        <div class="col-md-12">
                                            <div id="table_listado_producto_servicio"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane fade" id="kt_tab_pane_3" role="tabpanel">
                                    <div class="row">
                                        <div class="col-md-2">
                                            {{-- AQUI VA EL BOTON DE SINCRONIZACION --}}
                                        </div>
                                        <div class="col-md-12">
                                            <div id="table_listado_actividad_economica"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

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
        const nit = @json($nit);
        $(document).ready(function() {
            ajaxListado();
        });


        function ajaxListado() {
            let datos = {
                nit_id: nit.id
            };
            $.ajax({
                url: "{{ route('nit.ajaxListadoSucursales') }}",
                method: "POST",
                data: datos,
                success: function(resultado) {
                    if (resultado.estado) {
                        $('#table_listado_sucursales').html(resultado.data.listado)
                    } else {

                    }
                    // Ocultar SweetAlert2 cuando la solicitud sea exitosa
                    // Swal.close();
                }
            })
        }

        function modalNuevoSucursal() {
            limpiarErorres();
            $('#id').val(0)
            $('#nombre').val('')
            $('#codigo_sucursal').val('')
            $('#direccion').val('')
            $('#modalSucusal').modal('show')
        }

        function limpiarErorres() {
            $(".invalid-feedback").remove();
            $(".is-invalid").removeClass("is-invalid");
        }

        function guardarSucursal() {
            let datos = $('#formularioSucursal').serializeArray();
            $.ajax({
                url: "{{ route('nit.guardarSucursal') }}",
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
                        $('#modalSucusal').modal('hide')
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: resultado.statusText,
                            text: resultado.data,
                        });
                    }
                },
                error: function(xhr) {
                    limpiarErorres();
                    if (xhr.status === 422) {
                        let errores = xhr.responseJSON.errors;

                        for (let campo in errores) {
                            let mensaje = errores[campo][0];

                            let input = $(`[name="${campo}"]`);
                            input.addClass("is-invalid");
                            input.after(`<div class="invalid-feedback">${mensaje}</div>`);
                        }
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: xhr.statusText,
                            text: xhr.responseText,
                        });
                    }
                }
            });
        }

        function editarSucursal(sucursal) {
            limpiarErorres();

            Object.keys(sucursal).forEach(key => {
                let input = $(`#${key}`);
                if (input.length) {
                    input.val(sucursal[key]);
                }
            });
            $('#modalSucusal').modal('show')
        }

        function eliminarSucursal(sucursal) {
            Swal.fire({
                title: "Quieres eliminar " + sucursal.nombre,
                text: "Ya no podras recuperarlo!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Si, borrar!",
                cancelButtonText: "No, cancelar!",
                reverseButtons: true
            }).then(function(result) {
                if (result.value) {
                    $.ajax({
                        url: "{{ route('nit.eliminarSucursal') }}",
                        method: "POST",
                        data: sucursal,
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

        function modalListaPuntoVenta(sucursal, nombre) {
            let datos = {
                sucursal: sucursal
            }
            $.ajax({
                url: "{{ url('sucursal/ajaxListadoPuntoVenta') }}",
                method: "POST",
                data: datos,
                success: function(data) {
                    if (data.estado) {
                        $('#tabla_puntos_ventas').html(data.data.listado)
                        $('#modal_puntos_ventas').modal('show');
                        $('#name_sucursal').text(nombre)
                        $('#sucursal_id_punto_venta').val(sucursal)
                    } else {}
                },
                error: function(xhr) {
                    limpiarErorres();
                    if (xhr.status === 422) {
                        let errores = xhr.responseJSON.errors;

                        for (let campo in errores) {
                            let mensaje = errores[campo][0];

                            let input = $(`[name="${campo}"]`);
                            input.addClass("is-invalid");
                            input.after(`<div class="invalid-feedback">${mensaje}</div>`);
                        }
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: xhr.statusText,
                            text: xhr.responseText,
                        });
                    }
                }
            })
        }

        function modal_genera_cuis(punto_venta, sucursal) {
            $('#codigo_punto_venta_id_cuis').val(punto_venta)
            $('#codigo_sucursal_id_cuis').val(sucursal)

            $('#modal_puntos_ventas').modal('hide')
            $('#modal_genera_cuis').modal('show');
        }

        function generarCuis() {
            Swal.fire({
                title: "Esta seguro de generar un CUIS par el Punto de Venta?",
                text: "Se verificar antes de crear!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Si, crear!"
            }).then((result) => {
                if (result.isConfirmed) {
                    let datos = $('#formulario_genera_cuis').serializeArray()
                    $.ajax({
                        url: "{{ url('sucursal/crearCuis') }}",
                        method: "POST",
                        data: datos,
                        success: function(data) {
                            console.log(data)
                            // if(data.estado === 'success'){
                            if (data.estado) {
                                Swal.fire({
                                    icon: 'success',
                                    title: "EXITO!",
                                    text: data.text,
                                })
                                // }else if( data.estado === 'warnig'){
                            } else if (data.estado) {
                                Swal.fire({
                                    icon: 'warning',
                                    title: "ALTERTA!",
                                    text: data.text,
                                    timer: 5000
                                })
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: "SE GENERO UN ERROR!",
                                    text: data.data,
                                    timer: 100000
                                })
                            }
                            $('#modal_genera_cuis').modal('hide')
                        },
                        error: function(xhr) {

                            console.log(xhr);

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
                            Swal.fire({
                                icon: 'error',
                                title: xhr.statusText,
                                text: xhr.responseText,
                            });
                            // }
                        }
                    })
                }
            });
        }

        function ajaxListadoActiviadesEconomicas(puntoVenta, sucursal) {

            $.ajax({
                url: "{{ url('sucursal/ajaxListadoActiviadesEconomicas') }}",
                method: "POST",
                data: {
                    punto_venta_id: puntoVenta,
                    sucursal_id: sucursal
                },
                success: function(data) {
                    if (data.estado) {
                        // Swal.fire({
                        //     icon:'success',
                        //     title: "EXITO!",
                        //     text:  "SE REGISTRO CON EXITO",
                        // })
                        // ajaxListadoSucursal();
                        $('#modal_actividades_economicas').modal('show')
                        $('#tabla_activiades_economicas').html(data.data.listado)
                        $('#modal_puntos_ventas').modal('hide')
                    } else {
                        // console.log(data, data.detalle.mensajesList)
                        // Swal.fire({
                        //     icon:'error',
                        //     title: data.detalle.codigoDescripcion,
                        //     text:  JSON.stringify(data.detalle.mensajesList),
                        //     // timer:1500
                        // })
                    }
                },
                error: function(xhr) {

                    console.log(xhr);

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
                    Swal.fire({
                        icon: 'error',
                        title: xhr.statusText,
                        text: xhr.responseText,
                    });
                    // }
                }
            })

        }

        function modal_sincronizar_actividad(punto_venta_id, sucursal_id) {
            $('#punto_venta_id_sincronizar_actividad').val(punto_venta_id)
            $('#sucuarsal_id_sincronizar_actividad').val(sucursal_id)
            $('#modal_sincronizar_actividad').modal('show')
            $('#modal_actividades_economicas').modal('hide')
        }

        function sincronizarActividades() {
            let datos = $('#formulario_sincronizar_actividades_economicas').serializeArray()
            $.ajax({
                url: "{{ url('sucursal/sincronizarActividades') }}",
                method: "POST",
                data: datos,
                success: function(data) {

                    if (data.estado) {
                        Swal.fire({
                            icon: 'success',
                            title: "EXITO!",
                            text: "SE SINCRONIZO CON EXITO",
                        })
                        $('#modal_sincronizar_actividad').modal('hide');
                        $('#modal_actividades_economicas').modal('show');
                        $('#tabla_activiades_economicas').html(data.data.listado)
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: "ERROR!",
                            text: JSON.stringify(data.data.mensaje),
                        })
                    }
                },
                error: function(xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: xhr.statusText,
                        text: xhr.responseText,
                    });
                }
            })
        }

        function ajaxListadoSiatProductosServicios(punto_venta, sucursal) {
            $.ajax({
                url: "{{ url('sucursal/ajaxListadoSiatProductosServicios') }}",
                method: "POST",
                data: {
                    punto_venta: punto_venta,
                    sucursal: sucursal,
                },
                success: function(data) {
                    if (data.estado) {
                        $('#modal_lista_producto_servicios').modal('show')
                        $('#modal_puntos_ventas').modal('hide')
                        $('#tabla_lista_producto_servicios').html(data.data.listado)
                    }
                },
                error: function(xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: xhr.statusText,
                        text: xhr.responseText,
                    });
                }
            })
        }

        function sincronizarSiatProductoServicios(punto_venta, sucursal, nit) {

            $.ajax({
                url: "{{ url('sucursal/sincronizarSiatProductoServicios') }}",
                method: "POST",
                data: {
                    punto_venta: punto_venta,
                    sucursal: sucursal,
                    nit: nit,
                },
                success: function(data) {
                    if (data.estado) {
                        Swal.fire({
                            icon: 'success',
                            title: "Exito!",
                            text: JSON.stringify(data.mensaje),
                        })
                        $('#tabla_lista_producto_servicios').html(data.data.listado)
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: "Error!",
                            text: JSON.stringify(data.text),
                        })
                    }
                },
                error: function(xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: xhr.statusText,
                        text: xhr.responseText,
                    });
                }
            })
        }

        function sincronizarPuntosVentas(sucursal) {

            // Bloquear el botón
            $('#botonSincronizarPuntoVenta').prop('disabled', true);
            // Añadir la clase fa-spin para que el icono gire
            $('#iconoRefreshSincronizarPuntoVenta').addClass('fa-spin');

            $.ajax({
                url: "{{ url('sucursal/sincronizarPuntosVentas') }}",
                method: "POST",
                data: {
                    sucursal: sucursal,
                },
                success: function(data) {
                    // if (data.estado === 'success') {
                    if (data.estado) {
                        Swal.fire({
                            icon: 'success',
                            title: "EXITO!",
                            text: "SE SINCRONIZO CON EXITO",
                        })
                        $('#tabla_puntos_ventas').html(data.data.listado)
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: "Error!",
                            text: JSON.stringify(data.data),
                        })
                    }

                    // Desbloquear el botón después de la operación
                    $('#botonSincronizarPuntoVenta').prop('disabled', false);

                    // Quitar la clase fa-spin para que el icono deje de girar
                    $('#iconoRefreshSincronizarPuntoVenta').removeClass('fa-spin');

                }
            })
        }

        function modalNuevoPuntoVenta() {
            $('#modal_puntos_ventas').modal('hide');
            $('#modal_new_punto_venta').modal('show');
        }

        function guardarPuntoVenta() {

            if ($("#formulario_punto_venta")[0].checkValidity()) {

                let datos = $('#formulario_punto_venta').serializeArray();

                $.ajax({
                    url: "{{ url('sucursal/guardaPuntoVenta') }}",
                    method: "POST",
                    data: datos,
                    success: function(data) {

                        if (data.estado) {
                            // console.log(data)
                            Swal.fire({
                                icon: 'success',
                                title: "EXITO!",
                                text: "SE REGISTRO CON EXITO",
                            })
                            modalListaPuntoVenta(data.data.sucursal.id, data.data.sucursal.nombre);
                            $('#modal_new_punto_venta').modal('hide');
                            $('#modal_puntos_ventas').modal('show');
                            $('#tabla_puntos_ventas').html(data.data.listado)
                            // location.reload();
                        } else {
                            // console.log(data, data.detalle.mensajesList)
                            Swal.fire({
                                icon: 'error',
                                title: 'Ocurrio un error',
                                text: JSON.stringify(data.data),
                                // timer:1500
                            })
                        }
                    }
                })

            } else {
                $("#formulario_punto_venta")[0].reportValidity();
            }
        }

        function volverPuntoVentas() {
            $('#modal_actividades_economicas').modal('hide')
            $('#modal_puntos_ventas').modal('show')
        }

        function volverPuntoVenta() {
            $('#modal_genera_cuis').modal('hide')
            $('#modal_puntos_ventas').modal('show')
        }

        function volverPuntoVentasProductoServicios() {
            $('#modal_lista_producto_servicios').modal('hide')
            $('#modal_puntos_ventas').modal('show')
        }
    </script>
@endsection
