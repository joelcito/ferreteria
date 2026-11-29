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
    <div class="modal fade" id="modalIngreso" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bold">Formulario de <span id="text_tipoo_modal" class="text-info"></span></h2>
                </div>
                <div class="modal-body scroll-y">
                    <form id="formularioIngresoSalida">
                        @csrf
                        <div class="row">
                            <div class="col-md-4">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Monto</label>
                                    <input type="number" id="monto" name="monto"
                                        class="form-control form-control-solid mb-3 mb-lg-0" min="0.1" step="0.01"
                                        value="0" required>
                                    <input type="hidden" id="tipo" name="tipo" required>
                                    <input type="hidden" value="{{ $cajaAbierta != null ? $cajaAbierta->id : 0 }}"
                                        id="caja_abierto_ingre_cerra" name="caja_abierto_ingre_cerra" required>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Descripcion</label>
                                    <input type="text" id="descripcion" name="descripcion"
                                        class="form-control form-control-solid mb-3 mb-lg-0">
                                </div>
                            </div>
                        </div>
                    </form>
                    <div class="row">
                        <div class="col-md-12">
                            <button class="btn btn-success w-100" onclick="guardarTipoIngresoSalida()">Guardar</button>
                        </div>
                    </div>
                </div>
                <!--end::Modal body-->
            </div>
            <!--end::Modal content-->
        </div>
        <!--end::Modal dialog-->
    </div>
    <!--end::Modal - Add task-->

    <!--begin::Modal - Add task-->
    <div class="modal fade" id="modalEdicionPago" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bold">Formulario de edicion de pago</h2>
                </div>
                <div class="modal-body scroll-y">
                    <form id="formularioEdicionPago">
                        @csrf
                        <div class="row">
                            <div class="col-md-4">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Monto</label>
                                    <input type="number" id="monto_pago" name="monto_pago" class="form-control form-control-solid mb-3 mb-lg-0" min="0.1" step="0.01" required>
                                    <input type="hidden" name="pago_id" id="pago_id">
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Descripcion Edicion</label>
                                    <input type="text" id="descripcion_edicion_pago" name="descripcion_edicion_pago" class="form-control form-control-solid mb-3 mb-lg-0">
                                </div>
                            </div>
                        </div>
                    </form>
                    <div class="row">
                        <div class="col-md-12">
                            <button class="btn btn-success w-100" onclick="guardaEdicionPago()">Guardar</button>
                        </div>
                    </div>
                </div>
                <!--end::Modal body-->
            </div>
            <!--end::Modal content-->
        </div>
        <!--end::Modal dialog-->
    </div>
    <!--end::Modal - Add task-->

    <!--begin::Modal - Add task-->
    <div class="modal fade" id="modalEdicionPagoTabla" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bold">Historial de Modificaciones</h2>
                </div>
                <div class="modal-body scroll-y">

                </div>
                <!--end::Modal body-->
            </div>
            <!--end::Modal content-->
        </div>
        <!--end::Modal dialog-->
    </div>
    <!--end::Modal - Add task-->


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
                            LISTADO DE PAGOS</h3>
                        <div class="card-toolbar">
                            @if ($cajaAbierta)
                                <button type="button" class="btn btn-sm fw-bold btn-success ml-5"
                                    onclick="modalIngresoSalida('INGRESO')">
                                    <i class="fas fa-money-bill"></i><i class="fas fa-arrow-down"></i>Nuevo Ingreso</button>

                                <button type="button" class="btn btn-sm fw-bold btn-danger ml-5"
                                    onclick="modalIngresoSalida('SALIDA')">
                                    <i class="fas fa-money-bill"></i><i class="fas fa-arrow-up"></i>Nuevo Salida</button>
                            @endif
                        </div>
                    </div>
                    <div class="card-body py-4">
                        <form id="formulario_busqueda">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="fv-row mb-7">
                                        <label class="fw-semibold fs-6 mb-2">Sucursal</label>
                                        <select data-control="select2" data-placeholder="Seleccione"
                                            class="form-select form-select-solid fw-bold"
                                            class="form-control form-control-sm" name="sucursal_id" id="sucursal_id">
                                            <option value="">SELECCIONE</option>
                                            @foreach ($sucursales as $sucursal)
                                                <option value="{{ $sucursal->id }}">{{ $sucursal->nombre }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="fv-row mb-7">
                                        <label class="fw-semibold fs-6 mb-2">Fecha Ini</label>
                                        <input type="date" class="form-control form-control-sm" id="fecha_ini"
                                            name="fecha_ini" value="{{ $fechaIni }}">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="fv-row mb-7">
                                        <label class="fw-semibold fs-6 mb-2">Fecha Fin</label>
                                        <input type="date" class="form-control form-control-sm" id="fecha_fin"
                                            name="fecha_fin" value="{{ $fechaFin }}">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="fv-row mb-7">
                                        <label class="fw-semibold fs-6 mb-2">Usuario</label>
                                        <select data-control="select2" data-placeholder="Seleccione"
                                            class="form-select form-select-solid fw-bold"
                                            class="form-control form-control-sm" name="usuario_id" id="usuario_id">
                                            <option value="">SELECCIONE</option>
                                            @foreach ($usuarios as $usuario)
                                                <option value="{{ $usuario->id }}">{{ $usuario->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <button onclick="ajaxListado()" type="button" class="btn btn-sm w-100 btn-success mt-8"><i class="fa fa-search"></i></button>
                                        </div>
                                        <div class="col-md-4">
                                            <button type="button" class="btn btn-success btn-icon w-100 mt-8 btn-sm" title="Generar reporte excel" onclick="generaExcelPago()"><i class="fa fa-file-excel"></i></button>
                                        </div>
                                        <div class="col-md-4">
                                            <button type="button" class="btn btn-danger btn-icon w-100 mt-8 btn-sm" title="Generar reporte pdf" onclick="generaPdfPago()"><i class="fa fa-file-pdf"></i></button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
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
            let datos = $('#formulario_busqueda').serializeArray();
            $.ajax({
                url: "{{ url('pago/ajaxListado') }}",
                method: "POST",
                data: datos,
                success: function(resultado) {
                    if (resultado.estado) {
                        $('#table_listado').html(resultado.data.listado)
                    } else {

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

        function limpiarErorres() {
            $(".invalid-feedback").remove();
            $(".is-invalid").removeClass("is-invalid");
        }

        function modalNuevoRol() {
            limpiarErorres();

            $('#id').val(0)
            $('#nombre').val('')
            $('#modalRol').modal('show')
        }

        function modalIngresoSalida(tipo) {
            $('#tipo').val(tipo)
            $('#text_tipoo_modal').text(tipo)
            $('#modalIngreso').modal('show')
            $('#monto').val(0)
            $('#descripcion').val('')
        }

        function guardarTipoIngresoSalida() {
            if ($("#formularioIngresoSalida")[0].checkValidity()) {
                datos = $("#formularioIngresoSalida").serializeArray()
                $.ajax({
                    url: "{{ url('pago/guardarTipoIngresoSalida') }}",
                    data: datos,
                    type: 'POST',
                    dataType: 'json',
                    success: function(data) {
                        if (data.estado) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Se registro con exito',
                                showConfirmButton: false, // No mostrar botón de confirmación
                                timer: 2000, // 5 segundos
                                timerProgressBar: true
                            });
                            $('#modalIngreso').modal('hide')
                            ajaxListado();
                        }
                    }
                });
            } else {
                $("#formularioIngresoSalida")[0].reportValidity()
            }
        }

        function editarPago(pago){
            $("#pago_id").val(pago.id)
            $("#monto_pago").val(pago.monto)
            $("#descripcion_edicion_pago").val(pago.descripcion)
            $('#modalEdicionPago').modal('show')
        }

        function guardaEdicionPago(){
            if ($("#formularioEdicionPago")[0].checkValidity()) {
                datos = $("#formularioEdicionPago").serializeArray()
                $.ajax({
                    url: "{{ url('pago/guardaEdicionPago') }}",
                    data: datos,
                    type: 'POST',
                    dataType: 'json',
                    success: function(data) {
                        if (data.estado) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Se registro con exito',
                                showConfirmButton: false, // No mostrar botón de confirmación
                                timer: 2000, // 5 segundos
                                timerProgressBar: true
                            });
                            $('#modalEdicionPago').modal('hide')
                            ajaxListado();
                        }
                    }
                });
            } else {
                $("#formularioEdicionPago")[0].reportValidity()
            }
        }

        function verModificaciones(pagos){

            let ediciones = JSON.parse(pagos.edicion);

            let html = `
                    <div style="overflow-x:auto;">
                        <table class="table align-middle table-row-dashed fs-6 gy-3">
                            <thead>
                                <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                    <th>#</th>
                                    <th>Fecha</th>
                                    <th>Descripción</th>
                                    <th>Monto Anterior</th>
                                    <th>Monto Nuevo</th>
                                    <th>Usuario</th>
                                </tr>
                            </thead>
                            <tbody>
                `;

                if(ediciones.length > 0){

                    ediciones.forEach((item, index) => {

                        html += `
                            <tr>
                                <td>${index + 1}</td>
                                <td>${item.fecha}</td>
                                <td>${item.descripcion ?? '-'}</td>
                                <td>${item.monto_anterior}</td>
                                <td>${item.monto_nuevo}</td>
                                <td>${item.usuario_modificador_nombre}</td>
                            </tr>
                        `;
                    });

                }else{

                    html += `
                        <tr>
                            <td colspan="6" class="text-center">
                                Sin historial
                            </td>
                        </tr>
                    `;
                }

                html += `
                            </tbody>
                        </table>
                    </div>
                `;

                $('#modalEdicionPagoTabla .modal-body').html(html);

                $('#modalEdicionPagoTabla').modal('show');

        }

        function eliminarPago(pago){

            Swal.fire({
                title: "Esta seguro de eliminar el monto de " + pago.monto + " ?",
                text: "Debe ingresar un motivo",
                icon: "warning",
                input: "textarea",
                inputPlaceholder: "Ingrese el motivo de eliminación...",
                inputAttributes: {
                    'aria-label': 'Motivo'
                },
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Si, eliminar!",
                cancelButtonText: "Cancelar",

                inputValidator: (value) => {
                    if (!value) {
                        return "Debe ingresar una descripción";
                    }
                }

            }).then((result) => {

                if (result.isConfirmed) {

                    let descripcion = result.value;

                    $.ajax({
                        url: "{{ url('pago/eliminarPago') }}",
                        method: "POST",
                        data: {
                            pago: pago.id,
                            descripcion: descripcion
                        },

                        success: function(data) {

                            if (data.estado) {

                                Swal.fire({
                                    icon: 'success',
                                    title: "EXITO!",
                                    text: data.text,
                                });

                                ajaxListado();

                            } else {

                                Swal.fire({
                                    icon: 'error',
                                    title: "ERROR!",
                                    text: data.text,
                                });
                            }

                        },

                        error: function(xhr) {

                            Swal.fire({
                                icon: 'error',
                                title: xhr.statusText,
                                text: xhr.responseText,
                            });
                        }
                    });
                }
            });
        }

        function generaExcelPago(){

             let datos = $('#formulario_busqueda').serializeArray();

            // // Mostrar SweetAlert2 antes de enviar la solicitud
            // Swal.fire({
            //     title: 'Generando PDF...',
            //     text: 'Por favor espera mientras generamos el archivo.',
            //     allowOutsideClick: false, // Evitar que se cierre al hacer clic fuera
            //     didOpen: () => {
            //         Swal.showLoading(); // Mostrar el spinner de carga
            //     }
            // });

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
                url: "{{ url('pago/generaExcelPago') }}",
                method: "POST",
                data: datos,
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
                    link.download = 'reporte_pagos.xlsx'; // Nombre del archivo Excel
                    document.body.appendChild(link); // Required for Firefox
                    link.click();
                    document.body.removeChild(link);
                },
                error: function(xhr, status, error) {
                    // Mostrar error si algo falla
                    Swal.fire({
                        title: 'Error',
                        text: 'No se pudo generar el PDF. Inténtalo de nuevo.',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                    console.error("Error al generar el PDF: ", error);
                }
            });

        }

        function generaPdfPago(){
            let datos = $('#formulario_busqueda').serializeArray();

            // Mostrar SweetAlert2 antes de enviar la solicitud
            Swal.fire({
                title: 'Generando PDF...',
                text: 'Por favor espera mientras generamos el archivo.',
                allowOutsideClick: false, // Evitar que se cierre al hacer clic fuera
                didOpen: () => {
                    Swal.showLoading(); // Mostrar el spinner de carga
                }
            });

            $.ajax({
                url: "{{ url('pago/generaPdfPago') }}",
                method: "POST",
                data: datos,
                xhrFields: {
                    responseType: 'blob' // Esto le dice a jQuery que espere un archivo binario (PDF)
                },
                success: function(data, status, xhr) {
                    // Ocultar SweetAlert2 cuando la solicitud sea exitosa
                    Swal.close();

                    // Crear un enlace temporal para iniciar la descarga
                    var blob = new Blob([data], {
                        type: 'application/pdf'
                    });
                    var link = document.createElement('a');
                    link.href = window.URL.createObjectURL(blob);
                    link.download = "reporte_facturas.pdf"; // Nombre del archivo
                    link.click();
                },
                error: function(xhr, status, error) {
                    // Mostrar error si algo falla
                    Swal.fire({
                        title: 'Error',
                        text: 'No se pudo generar el PDF. Inténtalo de nuevo.',
                        icon: 'error',
                        confirmButtonText: 'OK'
                    });
                    console.error("Error al generar el PDF: ", error);
                }
            });
        }

    </script>
@endsection
