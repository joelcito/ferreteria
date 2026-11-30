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

    <!--begin::Modal - Add task-->
    <div class="modal fade" id="modalEdicionCaja" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-light-info" id="kt_modal_add_user_header">
                    <h3 class="fw-bold">FORMULARIO DE EDICION DE CAJA</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body scroll-y">
                    <form id="formularioEdicionCaja">
                        <input type="hidden" id="caja_editar_id" name="caja_editar_id">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">usuario Apertura</label>
                                    <select name="usuario_apertura_id" id="usuario_apertura_id" class="form-select form-select-sm">
                                        @foreach ($usuarios as $usuario)
                                            <option value="{{$usuario->id}}">{{ $usuario->nombres." ".$usuario->ap_paterno." ".$usuario->ap_materno }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Descripcion apertura</label>
                                    <input type="text" class="form-control form-control-sm" id="descripcion_apertura" name="descripcion_apertura">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Monto Apertura</label>
                                    <input type="number" class="form-control form-control-sm" id="monto_apertura_edicion" name="monto_apertura_edicion" disabled>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">usuario Cierre</label>
                                    <select name="usuario_cierre_id_edicion" id="usuario_cierre_id_edicion" class="form-select form-select-sm">
                                        @foreach ($usuarios as $usuario)
                                            <option value="{{$usuario->id}}">{{ $usuario->nombres." ".$usuario->ap_paterno." ".$usuario->ap_materno }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Descripcion Cierre</label>
                                    <input type="text" class="form-control form-control-sm" id="descripcion_cierre_edicion" name="descripcion_cierre_edicion">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Monto Cierre</label>
                                    <input type="number" class="form-control form-control-sm" id="monto_cierre_edicion" name="monto_cierre_edicion" disabled>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-3">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Venta Total</label>
                                    <input type="number" class="form-control form-control-sm" id="venta_total" name="venta_total" min="1" disabled>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Venta Efectivo</label>
                                    <input type="text" class="form-control form-control-sm" id="venta_efectivo" name="venta_efectivo" disabled>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Venta Transferecina</label>
                                    <input type="text" class="form-control form-control-sm" id="venta_transferencia" name="venta_transferencia" disabled>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Venta Qr</label>
                                    <input type="text" class="form-control form-control-sm" id="venta_qr" name="venta_qr" disabled>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Total Salida</label>
                                    <input type="number" class="form-control form-control-sm" id="total_salida" name="total_salida" disabled >
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">Estado</label>
                                    <select class="form-select form-select-sm" id="estado_caja" name="estado_caja">
                                        <option value="Abierta">Abierta</option>
                                        <option value="Cerrado">Cerrado</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <div class="row">
                        <div class="col-md-12">
                            <button class="btn btn-sm w-100 btn-success" id="boton_abrir_caja" onclick="guardarEdicionCaja()">Guardar</button>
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
        <div id="kt_app_content" class="app-content flex-column-fluid">
            <!--begin::Content container-->
            <div id="kt_app_content_container" class="app-container container-xxlg">
                <!--begin::Card-->
                <div class="card">
                    <div class="card-header flex-wrap bg-light-info py-4">
                        <h3
                            class="card-title page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                            LISTADO DE CAJAS</h3>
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
                                <div class="col-md-3">
                                    <div class="fv-row mb-7">
                                        <label class="fw-semibold fs-6 mb-2">Fecha Ini</label>
                                        <input type="date" class="form-control form-control-sm" id="fecha_ini"
                                            name="fecha_ini" value="{{ $fechaIni }}">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="fv-row mb-7">
                                        <label class="fw-semibold fs-6 mb-2">Fecha Fin</label>
                                        <input type="date" class="form-control form-control-sm" id="fecha_fin"
                                            name="fecha_fin" value="{{ $fechaFin }}">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <button onclick="ajaxListado()" type="button" class="btn btn-sm w-100 btn-success mt-8"><i class="fa fa-search"></i></button>
                                        </div>
                                        <div class="col-md-4">
                                            <button type="button" class="btn btn-success btn-icon w-100 mt-8 btn-sm" title="Generar reporte excel" onclick="generaExcelCaja()"><i class="fa fa-file-excel"></i></button>
                                        </div>
                                        <div class="col-md-4">
                                            <button type="button" class="btn btn-danger btn-icon w-100 mt-8 btn-sm" title="Generar reporte pdf" onclick="generaPdfCaja()"><i class="fa fa-file-pdf"></i></button>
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
        let efectivoEsperado = null;
        const formatoCierre = new Intl.NumberFormat('es-BO', {minimumFractionDigits: 2, maximumFractionDigits: 2});

        function actualizarArqueo() {
            const total = [...document.querySelectorAll('.corte-arqueo')]
                .reduce((suma, campo) => suma + Number(campo.dataset.corte) * Number(campo.value), 0);
            $('#monto_cierre').val((total / 100).toFixed(2));
            const diferencia = efectivoEsperado === null ? '' : 'Diferencia: Bs ' + formatoCierre.format((total - efectivoEsperado) / 100);
            $('#diferencia-cierre').text(diferencia);
        }
        $(document).on('input', '.corte-arqueo', actualizarArqueo);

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
                url: "{{ url('caja/ajaxListado') }}",
                method: "POST",
                data: datos,
                success: function(resultado) {

                    if (resultado.estado) {
                        $('#table_listado').html(resultado.data.listado)
                    } else {

                    }
                }
            })
        }

        function modalAperturaCaja() {
            // $('#nombre').val('')
            $('#monto_apertura').val(0)
            $('#descripcion').val('')
            $('#modalAperturaCaja').modal('show')
        }

        function guardarAperturaCaja() {
            if($('#formularioAperturaCaja')[0].checkValidity()){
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
                    }
                });
            }else{
                $('#formularioAperturaCaja')[0].reportValidity()
            }
        }

        function modalCerrarCaja() {
            const caja = $('#caja_id_cierre').val();
            const guardar = $('#boton_cerrar_caja').prop('disabled', true);
            const estado = $('#estado-resumen-cierre').text('Cargando movimientos del turno…');
            $('#resumen-cierre').addClass('d-none');
            efectivoEsperado = null;
            actualizarArqueo();
            $('#modalCerrarCaja').modal('show');

            $.get(@json(url('caja/resumen-cierre')) + '/' + caja)
                .done(resumen => {
                    for (const [medio, montos] of Object.entries(resumen.medios)) {
                        const fila = $('[data-medio-cierre="' + medio + '"]');
                        fila.find('td').eq(0).text('Bs ' + formatoCierre.format(montos.ingreso));
                        fila.find('td').eq(1).text('Bs ' + formatoCierre.format(montos.egreso));
                    }
                    efectivoEsperado = Math.round(Number(resumen.efectivo_esperado) * 100);
                    $('#fondo-cierre').text('Bs ' + formatoCierre.format(resumen.fondo));
                    $('#efectivo-esperado-cierre').text('Bs ' + formatoCierre.format(resumen.efectivo_esperado));
                    actualizarArqueo();
                    $('#resumen-cierre').removeClass('d-none');
                    estado.empty();
                    guardar.prop('disabled', false);
                })
                .fail(xhr => estado.text(xhr.responseJSON?.message || 'No se pudo consultar el turno. Cierra el formulario y vuelve a abrirlo.'));
        }

        function guardarCerrarCaja() {
            if($('#formularioCerrarCaja')[0].checkValidity()){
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
                    }
                });
            }else{
                $('#formularioCerrarCaja')[0].reportValidity()
            }
        }

        function generaExcelCaja(){
            let datos = $('#formulario_busqueda').serializeArray();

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
                url: "{{ url('caja/generaExcelCaja') }}",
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
                    link.download = 'reporte_cajas.xlsx'; // Nombre del archivo Excel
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

        function generaPdfCaja(){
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
                url: "{{ url('caja/generaPdfCaja') }}",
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
                    link.download = "reporte_cajas.pdf"; // Nombre del archivo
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

        function editarCaja(caja){

            $('#usuario_apertura_id').val(caja.usuario_id);
            $('#descripcion_apertura').val(caja.descripcion);
            $('#monto_apertura_edicion').val(caja.monto_apertura);
            $('#usuario_cierre_id_edicion').val(caja.usuario_modificador_id);
            $('#descripcion_cierre_edicion').val(caja.descripcion_cierre);
            $('#monto_cierre_edicion').val(caja.monto_cierre);
            $('#venta_total').val(caja.total_venta);
            $('#venta_efectivo').val(caja.venta_contado);
            $('#venta_transferencia').val(caja.total_transferencia);
            $('#venta_qr').val(caja.total_qr);
            $('#total_salida').val(caja.total_salida);
            $('#estado_caja').val(caja.estado);
            $('#caja_editar_id').val(caja.id);

            $('#modalEdicionCaja').modal('show')
        }

        function guardarEdicionCaja(){
            if($('#formularioEdicionCaja')[0].checkValidity()){
                $('#boton_cerrar_caja').attr('disabled', true);
                let datos = $('#formularioEdicionCaja').serializeArray();
                $.ajax({
                    url: "{{ url('caja/formularioEdicionCaja') }}",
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
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: resultado.data,
                            });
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
            }else{
                $('#formularioEdicionCaja')[0].reportValidity()
            }
        }
    </script>
@endsection
