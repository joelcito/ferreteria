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
    <div class="modal fade" id="modalGarantia" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header" id="kt_modal_add_user_header">
                    <h3 class="fw-bold">FORMULARIO DE GARANTIAS <span class="text-info" id="nombre_busqueda"></span></h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body scroll-y">
                    <form id="formularioGarantia">
                        <input type="hidden" name="id" id="id">
                        <input type="hidden" name="detalle_id" id="detalle_id">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="fv-row mb-7">
                                    <label class="fs-6 fw-semibold form-label mb-2 required">Producto</label>
                                    <select data-control="select2" data-placeholder="Seleccione" data-dropdown-parent="#modalGarantia"
                                        class="form-select form-select-solid fw-bold" name="producto_id" id="producto_id">
                                        <option></option>
                                    </select>
                                    <div class="text-danger error-message" id="error-producto_id"></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="fv-row mb-7">
                                    <label class="fs-6 fw-semibold form-label mb-2 required">Venta</label>
                                    <select data-control="select2" data-placeholder="Seleccione" data-dropdown-parent="#modalGarantia"
                                        class="form-select form-select-solid fw-bold" name="factura_id" id="factura_id" @readonly(true)>
                                        <option></option>
                                    </select>
                                    <div class="text-danger error-message" id="error-factura_id"></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="fv-row mb-7">
                                    <label class="fs-6 fw-semibold form-label mb-2 required">Tipo</label>
                                    <select data-control="select2" data-placeholder="Seleccione" data-hide-search="true" data-dropdown-parent="#modalGarantia"
                                        class="form-select form-select-solid fw-bold" name="tipo" id="tipo" @readonly(true)>
                                        <option></option>
                                        <option value="GARANTIA">GARANTIA</option>
                                        <option value="SOPORTE TECNICO">SOPORTE TECNICO</option>
                                    </select>
                                    <div class="text-danger error-message" id="error-tipo"></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="fw-semibold fs-6 mb-2 text-white">.</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="false" id="anular_garantia" name="anular_garantia"/>
                                    <label class="form-check-label" for="anular_garantia">
                                        Anular Garantia
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-12 d-none" id="div_descripcion_anulacion_garantia">
                                <label class="required fw-semibold fs-6 mb-2">Motivo de anulacion de garantia</label>
                                <textarea class="form-control form-control-sm" name="descripcion_anulacion_garantia" id="descripcion_anulacion_garantia" cols="30" rows="3"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="fw-semibold fs-6 mb-2">Descripcion</label>
                                <textarea class="form-control form-control-sm" name="descripcion" id="descripcion" cols="30" rows="3"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="fw-semibold fs-6 mb-2">Obj. Adjuntos</label>
                                <textarea class="form-control form-control-sm" name="objetos_adjuntos" id="objetos_adjuntos" cols="30" rows="3"></textarea>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <div class="row">
                        <div class="col-md-12">
                            <button class="btn btn-sm w-100 btn-success" onclick="guardarGarantia()">Guardar</button>
                        </div>
                    </div>
                </div>
                <!--end::Modal body-->
            </div>
        </div>
        <!--end::Modal dialog-->
    </div>
    <!--end::Modal - Add task-->
    <!--Modal de reportes-->
    <div class="modal fade" id="modalReporte" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header" id="kt_modal_add_user_header">
                    <h3 class="fw-bold">REPORTES<span class="text-info"></span></h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="mb-5 hover-scroll-x">
                                <div class="d-grid">
                                    <ul class="nav nav-tabs flex-nowrap text-nowrap">
                                        <li class="nav-item w-100">
                                            <a class="nav-link active btn btn-active-light-info btn-color-gray-600 btn-active-color-primary rounded-bottom-0" data-bs-toggle="tab" href="#kt_tab_pane_1">GENERAL</a>
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <div class="tab-content" id="myTabContent">
                                <div class="tab-pane fade show active" id="kt_tab_pane_1" role="tabpanel">
                                    <form method="POST" action="{{ route('garantia.reporteGeneral') }}" id="formularioReporteGeneral" target="_blank">
                                        @csrf
                                        <input type="hidden" name="ingreso_producto_id" id="ingreso_producto_id">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="fv-row mb-7">
                                                    <label class="fs-6 fw-semibold form-label mb-2 required">Estado Solicitud</label>
                                                    <select data-control="select2" data-placeholder="Seleccione" data-dropdown-parent="#formularioReporteGeneral"
                                                        class="form-select form-select-solid fw-bold" name="estado_solicitud" id="estado_solicitud">
                                                        <option value="TODO" selected>TODO</option>
                                                        <option value="ESPERA">ESPERA</option>
                                                        <option value="ENTREGADO">ENTREGADO</option>
                                                    </select>
                                                    <div class="text-danger error-message" id="error-estado_solicitud"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="fv-row mb-7">
                                                    <label class="fw-semibold fs-6 mb-2">Fecha Inicio</label>
                                                    <input type="date" class="form-control form-control-sm" id="fecha_ini" name="fecha_ini">
                                                    <div class="text-danger error-message" id="error-fecha_ini"></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="fv-row mb-7">
                                                    <label class="fw-semibold fs-6 mb-2">Fecha Fin</label>
                                                    <input type="date" class="form-control form-control-sm" id="fecha_fin" name="fecha_fin">
                                                    <div class="text-danger error-message" id="error-fecha_fin"></div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12">
                                                <button type="submit" class="btn btn-sm w-100 btn-success">Imprimir</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="row">
                        <div class="col-md-12">
                        </div>
                    </div>
                </div>
                <!--end::Modal body-->
            </div>
        </div>
        <!--end::Modal dialog-->
    </div>
    <!--Fin modal de reportes-->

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
                            LISTADO DE GARANTIAS Y SOPORTES TECNICOS</h3>
                        <div class="card-toolbar">
                            <button class="btn btn-sm fw-bold btn-info mx-3" onclick="modalReporte()">Reportes</button>
                            <button class="btn btn-sm fw-bold btn-primary" onclick="modalNuevoGarantia()"><i class="fa fa-plus"></i>Nuevo Registro</button>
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

            //OPCION PRODUCTO VENTA POR PAQUETE
            $('#anular_garantia').on('click', function(){
                if(this.checked){
                    this.value = 'true';
                    $('#div_descripcion_anulacion_garantia').removeClass('d-none');
                }else{
                    this.value = 'false';
                    $('#div_descripcion_anulacion_garantia').addClass('d-none');
                }
            });
            // FIN OPCION PRODUCTO VENTA POR PAQUETE

            //BUSCADOR DE PRODUCTOS
            $('#producto_id').select2({
                placeholder: 'Busca por nombre o numero de serie del Producto',
                minimumInputLength: 3,
                language: {
                    inputTooShort: function () {
                        return 'Ingrese al menos 3 caracteres para buscar';
                    },
                    noResults: function () {
                        return 'No se encontraron resultados';
                    },
                    searching: function () {
                        return 'Buscando...';
                    }
                },
                ajax: {
                    url: "{{ route('garantia.ajaxBuscaProducto') }}", // ruta a tu controlador
                    type: 'POST',
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return {
                            search: params.term, // lo que el usuario escribe
                        };
                    },
                    processResults: function (data) {
                        return {
                            results: data.map(function(item) {
                                return {
                                    id: item.id,
                                    text: item.nombre_completo // ajusta según tus campos
                                };
                            })
                        };
                    },
                    cache: true
                },
            });
        });

        $('#producto_id').on('select2:select', function (e) {
            const data = e.params.data;
            $('#factura_id').empty().trigger('change');
            $('#detalle_id').val('');
            $.ajax({
                url: "{{ route('garantia.ajaxObtenerDatosProducto') }}",
                method: "POST",
                data: {id: data.id},
                success: function (resultado) {
                    
                    if(resultado.factura){
                        const factura = resultado.factura;
                        const detalle = resultado.detalle;
                        $('#detalle_id').val(detalle.id);

                        const facturaText = factura.facturado == 'Si' ? `Factura #${factura.numero_factura}` : `Recibo #${factura.numero_recibo}`;
                        const newOption = new Option(facturaText, factura.id, true, true);
                        $('#factura_id').append(newOption).trigger('change');

                        if(resultado.producto.estado_garantia === 'VIGENTE'){
                            $('#tipo').val('GARANTIA').trigger('change');
                        }else{
                            $('#tipo').val('SOPORTE TECNICO').trigger('change');
                        }
                        
                    }else{
                        Swal.fire({
                            icon: 'error',
                            title: 'Ocurrio un Error',
                            text: 'El producto seleccionado no se encontro.',
                        });
                    }
                },
                error: function (xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'NO se encontro detalles del Producto.',
                    });
                }
            });
        });

        function ajaxListado() {

            let datos = {};
            $.ajax({
                url: "{{ route('garantia.ajaxListado') }}",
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

        function modalNuevoGarantia() {
            limpiarErorres();

            $('#id').val(0)
            $('#detalle_id').val('');
            $('#descripcion').val('');
            $('#objetos_adjuntos').val('');
            $('#anular_garantia').prop('checked',false);
            $('#anular_garantia').val('false');
            $('#descripcion_anulacion_garantia').val('');
            $('#div_descripcion_anulacion_garantia').addClass('d-none');
            $('#tipo').val(null).trigger('change');
            $('#producto_id').val(null).trigger('change');
            $('#factura_id').val(null).trigger('change');
            $('#modalGarantia').modal('show');
        }

        function guardarGarantia() {

            let datos = $('#formularioGarantia').serializeArray();

            $.ajax({
                url: "{{ route('garantia.guardarGarantia') }}",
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
                        ajaxListado();
                        $('#modalGarantia').modal('hide')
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

        function editarGarantia(garantia) {
            limpiarErorres();

            Object.keys(garantia).forEach(key => {
                let input = $(`#${key}`);

                // Saltar los inputs de tipo file
                if (input.attr('type') === 'file') {
                    return; // ignorar este campo
                }

                if (input.is(':checkbox')) {
                    // Marcar si el valor es 1, true o "on"
                    input.prop('checked', garantia[key] == 1 || garantia[key] === true || garantia[key] === "on");
                } else if (input.is('select')) {
                    // Para selects con librerías como Select2
                    input.val(garantia[key]).trigger('change');
                } else if (input.length) {
                    // Para inputs normales (text, number, email, etc.)
                    input.val(garantia[key]);
                }
            });
            $('#modalGarantia').modal('show');
        }

        function eliminarGarantia(garantia) {
            Swal.fire({
                title: "Quieres eliminar la Garantia" + garantia.descripcion,
                text: "Ya no podras recuperarlo!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Si, borrar!",
                cancelButtonText: "No, cancelar!",
                reverseButtons: true
            }).then(function(result) {
                if (result.value) {
                    $.ajax({
                        url: "{{ route('garantia.eliminarGarantia') }}",
                        method: "POST",
                        data: garantia,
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

        //REPORTES
        function modalReporte(){
            $('#fecha_ini').val('');
            $('#fecha_fin').val('');
            $('#estado_solicitud').val('TODO').trigger('change');
            $('#modalReporte').modal('show');
        }
    </script>
@endsection
