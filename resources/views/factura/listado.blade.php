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

    <!--begin::Modal PAGO DEUDAS-->
    <div class="modal fade" id="modalFacturacion" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">
                <div class="modal-header" id="kt_modal_add_user_header">
                    <h3 class="fw-bold">DATOS DE LA FACTURA</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body scroll-y">
                    <div id="datosFacturacion"></div>
                </div>
                <!--end::Modal body-->
            </div>
        </div>
        <!--end::Modal dialog-->
    </div>
    <!--end::Modal PAGO DEUDAS-->

    <!--begin::Modal - Add task-->
    <div class="modal fade" id="modmodalContingenciaFueraLinea" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header" id="kt_modal_add_user_header">
                    <h2 class="fw-bold">FORMULARIO DE CONTINGENCIA</h2>
                </div>
                <div class="modal-body scroll-y">
                    <form id="formularioRecepcionFacuraContingenciaFueraLineaEentoSignificativo">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">FECHA</label>
                                    <input type="date" class="form-control" id="fecha_contingencia"
                                        name="fecha_contingencia" required value="{{ date('Y-m-d') }}">
                                </div>
                            </div>
                            <div class="col-md-1">
                                <div class="fv-row mb-7">
                                    <button class="btn btn-success w-100 mt-4 btn-sm btn-icon"
                                        onclick="buscarEventosSignificativos()" type="button"><i
                                            class="fa fa-search"></i></button>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">EVENTO SIGNIFICATIVO</label>
                                    <select name="evento_significativo_contingencia_select"
                                        id="evento_significativo_contingencia_select" class="form-control"
                                        onchange="muestraTableFacturaPaquete()">

                                    </select>
                                </div>
                            </div>
                        </div>
                    </form>
                    <hr>
                    <div id="tablas_facturas_offline" style="display: none">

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
    <div class="modal fade" id="modalAnular" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header" id="kt_modal_add_user_header">
                    <h2 class="fw-bold">FORMULARIO DE ANULACION</h2>
                </div>
                <div class="modal-body scroll-y">
                    <form id="formularioAnulaciion">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Motivo de anulacion</label>
                                    <select name="codigoMotivoAnulacion" id="codigoMotivoAnulacion" class="form-control"
                                        required>
                                        <option value="">Seleccione</option>
                                        @foreach ($siat_motivo_anulaciones as $ma)
                                            <option value="{{ $ma->codigo_clasificador }}">{{ $ma->descripcion }}</option>
                                        @endforeach
                                    </select>
                                    <input type="hidden" id="factura_id" name="factura_id">
                                </div>
                            </div>
                        </div>
                    </form>
                    <div class="row">
                        <div class="col-md-12">
                            <button class="btn btn-success w-100" onclick="anularFactura()" id="boton_anular_factura"> <i
                                    class="fa fa-spinner fa-spin" style="display:none;"></i> Anular Factura</button>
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

    <!--begin::Modal PAGO DEUDAS-->
    <div class="modal fade" id="modalFormularioCambioProducto" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">
                <div class="modal-header" id="kt_modal_add_user_header">
                    <h3 class="fw-bold">FORMULARIO DE CAMBIO</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body scroll-y">
                    <div id="fomularioCambio"></div>
                </div>
                <!--end::Modal body-->
            </div>
        </div>
        <!--end::Modal dialog-->
    </div>
    <!--end::Modal PAGO DEUDAS-->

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
                            LISTADO DE VENTAS</h3>
                        <div class="card-toolbar">
                            <a class="btn btn-sm fw-bold btn-primary" href="{{ url('factura/formulario') }}"><i
                                    class="fa fa-plus"></i>Nueva Venta Compra Venta</a>
                        </div>
                    </div>
                    <div class="card-body py-4">
                        <form id="formulario-busqueda-factura">
                            <div class="row">
                                <div class="col-md-2">
                                    <label class="fw-semibold fs-6 mb-2">Sucursal</label>
                                    <select class="form-select form-select-sm" name="buscar_sucursal_id" id="buscar_sucursal_id">
                                        <option value="">Seleccione la sucursal</option>
                                        @foreach ($sucursales as $sucursal)
                                            <option value="{{ $sucursal->id }}">{{ $sucursal->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="fw-semibold fs-6 mb-2">Vendedor</label>
                                    <select class="form-select form-select-sm" name="buscar_vendedor_id" id="buscar_vendedor_id">
                                        <option value="">Seleccione un Vendedor</option>
                                        @foreach ($vendedores as $vendedor)
                                            <option value="{{ $vendedor->id }}">{{ $vendedor->nombres." ".$vendedor->ap_paterno." ".$vendedor->ap_materno }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="fw-semibold fs-6 mb-2">Fecha Inicio</label>
                                    <input type="date" class="form-control form-control-sm" name="buscar_fecha_inicio"
                                        id="buscar_fecha_inicio">
                                </div>
                                <div class="col-md-2">
                                    <label class="fw-semibold fs-6 mb-2">Fecha Fin</label>
                                    <input type="date" class="form-control form-control-sm" name="buscar_fecha_fin"
                                        id="buscar_fecha_fin">
                                </div>
                                <div class="col-md-2">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <button type="button" id="botom_genera_buscar"
                                                class="btn btn-success btn-sm w-100 mt-8 btn-icon"
                                                onclick="ajaxListado()"><i class="fa fa-search"></i></button>
                                        </div>
                                        <div class="col-md-4">
                                            <button type="button" id="botom_genera_pdf"
                                                class="btn btn-danger btn-sm w-100 btn-icon mt-8" title="Expotar en PDF"
                                                onclick="reportePDF()"><i class="fa fa-file-pdf"></i></button>
                                        </div>
                                        <div class="col-md-4">
                                            <button type="button" id="botom_genera_excel"
                                                class="btn btn-success btn-sm w-100 btn-icon mt-8"
                                                title="Expotar en Excel" onclick="exportarExcel()"><i
                                                    class="fa fa-file-excel"></i></button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                        <div id="tabla_facturas">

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

            // $("#facturacion_datos_tipo_metodo_pago, #facturacion_datos_tipo_moneda, #tipo_documento").select2();

        });

        function ajaxListado() {

            // Mostrar SweetAlert2 antes de enviar la solicitud
            Swal.fire({
                title: 'Generando Listado...',
                text: 'Por favor espera mientras generamos el listado.',
                allowOutsideClick: false, // Evitar que se cierre al hacer clic fuera
                didOpen: () => {
                    Swal.showLoading(); // Mostrar el spinner de carga
                }
            });

            let datos = $('#formulario-busqueda-factura').serializeArray();
            $.ajax({
                url: "{{ url('factura/ajaxListadoFacturas') }}",
                method: "POST",
                data: datos,
                success: function(data) {
                    if (data.estado) {
                        $('#tabla_facturas').html(data.data.listado)
                    } else {

                    }

                    // Ocultar SweetAlert2 cuando la solicitud sea exitosa
                    Swal.close();

                },
                error: function(xhr) {
                    console.log(xhr.responseText);
                    Swal.close();
                    Swal.fire('Error', xhr.responseText, 'error', 5000);
                    // Ocultar SweetAlert2 cuando la solicitud sea exitosa
                }
            })
        }

        function modalAnularFactura(factura) {
            $('#factura_id').val(factura)
            $('#modalAnular').modal('show')
        }

        function anularFactura() {
            if ($("#formularioAnulaciion")[0].checkValidity()) {
                // Obtén el botón y el icono de carga
                var boton = $("#boton_anular_factura");
                var iconoCarga = boton.find("i");
                // Deshabilita el botón y muestra el icono de carga
                boton.attr("disabled", true);
                iconoCarga.show();
                let datos = $('#formularioAnulaciion').serializeArray()
                $.ajax({
                    url: "{{ url('factura/anularFactura') }}",
                    method: "POST",
                    data: datos,
                    success: function(data) {

                        if (data.estado) {
                            Swal.fire({
                                icon: 'success',
                                title: "EXITO!",
                                text: "SE ANULO CON EXITO",
                            })
                            ajaxListado();
                            $('#modalAnular').modal('hide')
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: data.mensaje.descripcion.codigoDescripcion,
                                text: JSON.stringify(data.mensaje.descripcion.mensajesList),
                                // timer:1500
                            })
                            $('#modalAnular').modal('hide')
                        }

                        // Habilita el botón y oculta el icono de carga después de completar
                        boton.attr("disabled", false);
                        iconoCarga.hide();
                    }
                })

            } else {
                $("#formularioAnulaciion")[0].reportValidity();
            }
        }

        function modalRecepcionFacuraContingenciaFueraLinea() {
            $('#evento_significativo_contingencia_select').val('')
            $('#tablas_facturas_offline').hide('toggle');
            $('#modmodalContingenciaFueraLinea').modal('show')
        }

        function buscarEventosSignificativos() {
            if ($("#formularioRecepcionFacuraContingenciaFueraLineaEentoSignificativo")[0].checkValidity()) {
                let datos_formulario = $("#formularioRecepcionFacuraContingenciaFueraLineaEentoSignificativo")
                    .serializeArray();
                $.ajax({
                    url: "{{ url('eventoSignificativo/buscarEventosSignificativos') }}",
                    method: "POST",
                    data: datos_formulario,
                    success: function(data) {
                        $('#evento_significativo_contingencia_select').empty();
                        if (data.estado) {
                            $('#bloque_no_hay_eventos').hide('toggle');

                            var newOption = $('<option>').text("SELECCIONE").val(null);
                            $('#evento_significativo_contingencia_select').append(newOption);

                            $(data.data.eventos).each(function(index, element) {
                                var optionText = element.fecha_ini + " | " + element
                                    .fecha_fin + " | " + element.descripcion;
                                var optionValue = element.id;
                                var newOption = $('<option>').text(optionText).val(optionValue);
                                $('#evento_significativo_contingencia_select').append(newOption);
                            });
                        } else {
                            $('#mensaje_contingencia').text(data.mensaje)
                            $('#bloque_no_hay_eventos').show('toggle');
                        }
                    }
                })
            } else {
                $("#formularioRecepcionFacuraContingenciaFueraLineaEentoSignificativo")[0].reportValidity();
            }
        }

        function muestraTableFacturaPaquete() {
            let valor = $('#evento_significativo_contingencia_select').val();
            $.ajax({
                url: "{{ url('eventoSignificativo/muestraTableFacturaPaquete') }}",
                method: "POST",
                data: {
                    fecha: $('#fecha_contingencia').val(),
                    valor: $('#evento_significativo_contingencia_select').val()
                },
                dataType: 'json',
                success: function(data) {
                    if (data.estado) {
                        $('#tablas_facturas_offline').html(data.data.listado);
                        $('#tablas_facturas_offline').show('toggle');
                    } else {}
                }
            })
        }

        function mandarFacturasPaquete() {

            $('#boton_enviar_paquete').prop('disabled', true);

            let arraye = $('#formularioEnvioPaquete').serializeArray();
            // Agregar un nuevo elemento al array
            arraye.push({
                name: 'evento_significativo_id',
                value: $('#evento_significativo_contingencia_select').val()
            });
            $.ajax({
                url: "{{ url('eventoSignificativo/mandarFacturasPaquete') }}",
                method: "POST",
                data: arraye,
                dataType: 'json',
                success: function(data) {
                    if (data.estado) {
                        ajaxListado();
                        $('#modmodalContingenciaFueraLinea').modal('hide')
                        Swal.fire({
                            icon: 'success',
                            title: JSON.stringify(data.mensaje),
                            showConfirmButton: false, // No mostrar botón de confirmación
                            // timer            : 2000,        // 5 segundos
                            timerProgressBar: true
                        });
                        $('#boton_enviar_paquete').prop('disabled', false);
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: JSON.stringify(data.data),
                            showConfirmButton: false, // No mostrar botón de confirmación
                            // timer            : 2000,        // 5 segundos
                            timerProgressBar: true
                        });
                    }

                    $('#boton_enviar_paquete').prop('disabled', false);
                }
            })
        }

        function desanularFacturaAnulado(factura) {
            Swal.fire({
                title: "Estas seguro de Revertir la Factura anulada?",
                text: "Esta accion no se podra revertir!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Si, estoy seguro!"
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ url('factura/desanularFacturaAnulado') }}",
                        method: "POST",
                        data: {
                            factura: factura
                        },
                        dataType: 'json',
                        success: function(data) {
                            if (data.estado === "success") {
                                ajaxListado();
                                $('#modmodalContingenciaFueraLinea').modal('hide')
                                Swal.fire({
                                    icon: 'success',
                                    title: "EXITO",
                                    text: JSON.stringify(data.msg),
                                    showConfirmButton: false, // No mostrar botón de confirmación
                                    // timer            : 2000,        // 5 segundos
                                    timerProgressBar: true
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    text: JSON.stringify(data.msg),
                                    title: "ERROR",
                                    showConfirmButton: false, // No mostrar botón de confirmación
                                    // timer            : 2000,        // 5 segundos
                                    timerProgressBar: true
                                });
                            }
                        }
                    })
                }
            });
        }

        function reportePDF() {

            let datos = $('#formulario-busqueda-factura').serializeArray();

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
                url: "{{ url('factura/reportePDF') }}",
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

        function exportarExcel() {
            let datos = $('#formulario-busqueda-factura').serializeArray();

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
                url: "{{ url('factura/reporteExcel') }}",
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
                    link.download = 'reporte_facturas.xlsx'; // Nombre del archivo Excel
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

        function desanularFacturaAnulado(factura) {
            Swal.fire({
                title: "Estas seguro de Revertir la Factura anulada?",
                text: "Esta accion no se podra revertir!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Si, estoy seguro!"
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{ url('factura/desanularFacturaAnulado') }}",
                        method: "POST",
                        data: {
                            factura: factura
                        },
                        dataType: 'json',
                        success: function(data) {
                            if (data.estado) {
                                ajaxListado();
                                Swal.fire({
                                    icon: 'success',
                                    title: "EXITO",
                                    text: JSON.stringify(data.msg),
                                    showConfirmButton: false, // No mostrar botón de confirmación
                                    // timer            : 2000,        // 5 segundos
                                    timerProgressBar: true
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    text: JSON.stringify(data.msg),
                                    title: "ERROR",
                                    showConfirmButton: false, // No mostrar botón de confirmación
                                    // timer            : 2000,        // 5 segundos
                                    timerProgressBar: true
                                });
                            }
                        }
                    })
                }
            });
        }

        //FORMULARIO DEUDAS
        function limpiarErorres() {
            $('.error-message').html('');
            $('.is-invalid').removeClass('is-invalid');
        }

        function imprimeREcibo(recibo) {
            href = "{{ url('factura/imprimeTicked') }}/" + recibo;
            // window.location.href = href;
            window.open(href, '_blank');
        }

        function verificaNit() {
            if ($('#tipo_documento').val() === "5") {
                let nit = $('#nit_factura').val();
                $.ajax({
                    url: "{{ url('factura/verificarNit') }}",
                    data: {
                        nit: nit
                    },
                    type: 'POST',
                    dataType: 'json',
                    success: function(data) {
                        if (data.estado) {
                            if (data.data.estadoSiat) {
                                $('#execpcion').prop('checked', false);
                                $('#nitsiexiste').show('toggle')
                                $('#nitnoexiste').hide('toggle')
                            } else {
                                $('#nitnoexiste').show('toggle')
                                $('#nitsiexiste').hide('toggle')
                                $('#execpcion').prop('checked', true);
                            }
                        } else {
                            // $('#errorValidar').show('toggle')
                            // Swal.fire('Error al Validar', JSON.stringify(data.mensaje) ,'error');
                        }
                    }
                });

                $('#complemento').val(null)
                $('#bloque_complemento').hide('toggle')

            } else if ($('#tipo_documento').val() === "1") {

                $('#bloque_complemento').show('toggle')
                $('#nitnoexiste').hide('toggle')
                $('#nitsiexiste').hide('toggle')
                $('#errorValidar').hide('toggle')
                $('#execpcion').prop('checked', false);

            } else {
                $('#nitnoexiste').hide('toggle')
                $('#nitsiexiste').hide('toggle')
                $('#errorValidar').hide('toggle')
                $('#execpcion').prop('checked', false);

                $('#bloque_complemento').hide('toggle')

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

        function anularRecibo(numero, venta){

            Swal.fire({
                title: "¿Está seguro de anular la venta " + numero + "?",
                text: "No podrá revertir esta acción",
                icon: "warning",
                input: "text",
                inputPlaceholder: "Escriba el motivo de anulación...",
                inputAttributes: {
                    maxlength: 255
                },
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Sí, anular",
                preConfirm: (motivo) => {
                    if (!motivo) {
                        Swal.showValidationMessage("Debe ingresar el motivo de anulación");
                    }
                    return motivo;
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    let motivo = result.value;
                    $.ajax({
                        url: "{{ url('factura/anularRecibo') }}",
                        method: "POST",
                        data: {
                            venta: venta,
                            motivo: motivo
                        },
                        success: function(data) {
                            if (data.estado) {
                                Swal.fire({
                                    icon: 'success',
                                    title: "Éxito",
                                    text: "Se anuló correctamente la venta",
                                });
                                ajaxListado();
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('Error AJAX:', error);
                            console.error(xhr.responseText);
                            Swal.fire(
                                'Error de conexión',
                                'Ocurrió un problema al comunicarse con el servidor.',
                                'error'
                            );
                        }
                    });
                }
            });
        }

        function modalCambioProducto(factura){
            $.ajax({
                url: "{{ url('factura/modalCambioProducto') }}",
                method: "POST",
                data: {factura:factura},
                success: function(data) {
                    if (data.estado) {
                        $('#fomularioCambio').html(data.data.formulario)

                        $('#modalFormularioCambioProducto').modal('show')
                    } else {

                    }
                },
                error: function(xhr) {
                    console.log(xhr.responseText);
                    Swal.close();
                    Swal.fire('Error', xhr.responseText, 'error', 5000);
                    // Ocultar SweetAlert2 cuando la solicitud sea exitosa
                }
            })
        }

        function recuperarProductoSerie(detalleId) {

            $.ajax({
                url: "{{ url('factura/recuperarProductoSerie') }}",
                method: "POST",
                data: {
                    detalleId: detalleId
                },

                success: function(data) {

                    if (!data.estado) {
                        Swal.fire(
                            'Atención',
                            'No se pudieron recuperar los productos.',
                            'warning'
                        );
                        return;
                    }

                    let productos = data.data.productos;

                    let opciones = productos.map(function(producto) {
                        return {
                            id: producto.id,
                            text: producto.numero_serie + ' | ' +
                                producto.nombre + ' | Bs ' +
                                parseFloat(producto.precio_venta).toFixed(2)
                        };
                    });

                    // Obtener modal Bootstrap
                    const modalElement = document.getElementById(
                        'modalFormularioCambioProducto'
                    );

                    const modalInstance = bootstrap.Modal.getInstance(modalElement);

                    // Desactivar foco mientras usamos SweetAlert2
                    if (modalInstance && modalInstance._focustrap) {
                        modalInstance._focustrap.deactivate();
                    }

                    function restaurarFoco() {
                        if (modalInstance && modalInstance._focustrap) {
                            modalInstance._focustrap.activate();
                        }
                    }

                    // PRIMER SWEETALERT: SELECCIONAR PRODUCTO
                    function mostrarSelector(productoSeleccionado = null) {

                        Swal.fire({
                            title: 'Cambio de producto',
                            width: '650px',

                            html: `
                                <div class="text-start">

                                    <label class="fw-bold mb-2">
                                        Seleccione el producto de reemplazo
                                    </label>

                                    <select
                                        id="productoCambioSelect"
                                        class="form-select w-100">
                                    </select>

                                    <div class="text-muted fs-7 mt-2">
                                        Busque por número de serie o nombre.
                                    </div>

                                </div>
                            `,

                            showCancelButton: true,
                            confirmButtonText: 'Guardar cambio',
                            cancelButtonText: 'Cancelar',
                            confirmButtonColor: '#009ef7',

                            didOpen: () => {

                                $('#productoCambioSelect').select2({
                                    data: opciones,
                                    dropdownParent: $('.swal2-container'),
                                    width: '100%',
                                    placeholder: 'Buscar número de serie...',
                                    allowClear: true
                                });

                                // Recuperar producto previamente seleccionado
                                $('#productoCambioSelect')
                                    .val(productoSeleccionado)
                                    .trigger('change');

                                $('#productoCambioSelect').on(
                                    'select2:open',
                                    function() {
                                        setTimeout(function() {
                                            $('.select2-container--open .select2-search__field')
                                                .trigger('focus');
                                        }, 0);
                                    }
                                );
                            },

                            willClose: () => {

                                let select = $('#productoCambioSelect');

                                if (select.hasClass('select2-hidden-accessible')) {
                                    select.select2('destroy');
                                }
                            },

                            preConfirm: () => {

                                let productoId = $('#productoCambioSelect').val();

                                if (!productoId) {
                                    Swal.showValidationMessage(
                                        'Debe seleccionar un producto para realizar el cambio.'
                                    );
                                    return false;
                                }

                                return {
                                    detalle_id: detalleId,
                                    producto_id: productoId
                                };
                            }

                        }).then((resultado) => {

                            // SI CANCELA EL PRIMER SWEETALERT
                            if (!resultado.isConfirmed) {
                                restaurarFoco();
                                return;
                            }

                            // Guardamos los datos ANTES de abrir el segundo SweetAlert
                            let detalleOriginalId = resultado.value.detalle_id;
                            let productoNuevoId = resultado.value.producto_id;

                            // SEGUNDO SWEETALERT: CONFIRMAR CAMBIO
                            Swal.fire({
                                title: '¿Está seguro de realizar el cambio?',
                                text: 'Esta acción no se podrá revertir.',
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonColor: '#3085d6',
                                cancelButtonColor: '#d33',
                                confirmButtonText: 'Sí, estoy seguro',
                                cancelButtonText: 'Volver a buscar'

                            }).then((confirmacion) => {

                                if (confirmacion.isConfirmed) {

                                    console.log('Detalle original:', detalleOriginalId);
                                    console.log('Producto nuevo:', productoNuevoId);

                                    restaurarFoco();

                                    // AQUÍ VA TU AJAX PARA GUARDAR EL CAMBIO
                                    $.ajax({
                                        url: "{{ url('factura/cambiarProductoSerieVenta') }}",
                                        method: "POST",
                                        data: {
                                            detalle_id: detalleOriginalId,
                                            producto_id: productoNuevoId
                                        },
                                        success: function(respuesta) {
                                            if(respuesta.estado){
                                                // 1. Cerrar el modal Bootstrap
                                                $('#modalFormularioCambioProducto').modal('hide');
                                                // 2. Limpiar el contenido del formulario
                                                $('#fomularioCambio').html('');
                                                // 3. Actualizar el listado de ventas
                                                ajaxListado();

                                                Swal.fire({
                                                    icon: 'success',
                                                    text: "SE CAMBIO CON EXITO",
                                                    title: "ERROR",
                                                    showConfirmButton: false,
                                                    timerProgressBar: true
                                                });

                                            }else{
                                                Swal.fire({
                                                    icon: 'error',
                                                    text: "ERROR AL REALIZAR LE CAMBIO",
                                                    title: "ERROR",
                                                    showConfirmButton: false,
                                                    timerProgressBar: true
                                                });
                                            }
                                        }
                                    });

                                } else if (
                                    confirmacion.dismiss === Swal.DismissReason.cancel
                                ) {

                                    // VOLVER AL PRIMER SWEETALERT
                                    // SIN CONSULTAR NUEVAMENTE EL SERVIDOR
                                    // Y CONSERVANDO EL PRODUCTO SELECCIONADO
                                    mostrarSelector(productoNuevoId);

                                } else {

                                    restaurarFoco();

                                }

                            });

                        });
                    }

                    // Abrir el primer SweetAlert
                    mostrarSelector();

                },

                error: function(xhr) {

                    console.error(xhr.responseText);

                    Swal.fire(
                        'Error',
                        'No se pudieron recuperar los productos.',
                        'error'
                    );
                }
            });
        }

    </script>
@endsection
