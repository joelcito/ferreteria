@extends('layouts.app')
@section('css')
    <link href="{{ asset('assets/plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet" type="text/css" />
    <style>
        .tamanio_boton{
            font-size: 6px;
        }
    </style>
@endsection
@section('metadatos')
    <meta name="csrf-token" content="{{ csrf_token() }}" />
@endsection
@section('content')

<!--begin::Modal - Add task-->
<div class="modal fade" id="modalTransferencia" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header" id="kt_modal_add_user_header">
                <h3 class="fw-bold">FORMULARIO DE TRANSFERENCIA <span class="text-info" id="nombre_busqueda"></span></h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body scroll-y">
                <form id="formularioTransferencia" autocomplete="off">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="fv-row mb-7">
                                <label class="fs-6 fw-semibold form-label mb-2 required">De Sucursal</label>
                                <select data-control="select2" data-placeholder="Seleccione" data-dropdown-parent="#modalTransferencia"
                                    class="form-select form-select-solid fw-bold" name="de_sucursal_id" id="de_sucursal_id">
                                    <option></option>
                                    @foreach ($sucursales as $sucursal)
                                        <option value="{{ $sucursal->id }}">{{ $sucursal->nombre }}</option>
                                    @endforeach
                                </select>
                                <div class="text-danger error-message" id="error-de_sucursal_id"></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="fv-row mb-7">
                                <label class="fs-6 fw-semibold form-label mb-2 required">A Sucursal</label>
                                <select data-control="select2" data-placeholder="Seleccione" data-dropdown-parent="#modalTransferencia"
                                    class="form-select form-select-solid fw-bold" name="a_sucursal_id" id="a_sucursal_id">
                                    <option></option>
                                </select>
                                <div class="text-danger error-message" id="error-a_sucursal_id"></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="fv-row mb-7">
                                <label class="fs-6 fw-semibold form-label mb-2">Con recepcion?</label>
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" name="con_recepcion" id="con_recepcion" value="1" checked />
                                    <label class="form-check-label fw-semibold" for="con_recepcion" id="label_con_recepcion">Si</label>
                                </div>

                                <div class="text-danger error-message"
                                    id="error-con_recepcion"></div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="fv-row mb-7">
                                <label class="fs-6 fw-semibold form-label mb-2">Busca Producto</label>
                                <select data-control="select2" data-dropdown-parent="#modalTransferencia" data-placeholder="Seleccione" class="form-select form-select-sm fw-bold" name="producto" id="producto">
                                    <option></option>
                                </select>
                                <div class="text-danger error-message" id="error-producto"></div>
                            </div>
                        </div>
                        <input type="hidden" class="form-control form-control-sm" id="carrito" name="carrito">
                    </div>
                    {{-- <div class="row">
                        <div class="col-md-3">
                            <div class="fv-row mb-7">
                                <label class="required fw-semibold fs-6 mb-2">Producto</label>
                                <input type="text" class="form-control form-control-sm" id="nombre_prod" name="nombre_prod" @readonly(true)>
                                <input type="hidden" class="form-control form-control-sm" id="numero_serie_prod" name="numero_serie_prod" @readonly(true)>
                                <input type="hidden" class="form-control form-control-sm" id="producto_id" name="producto_id">
                                <input type="hidden" class="form-control form-control-sm" id="cant_maxima" name="cant_maxima">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="fv-row mb-7">
                                <label class="required fw-semibold fs-6 mb-2">Cantidad</label>
                                <input type="number" class="form-control form-control-sm" id="cant_prod" name="cant_prod" min="1">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <label class="fw-semibold fs-6 mb-2 text-white">.</label>
                            <button type="button" class="btn btn-primary btn-sm w-100 btn-icon" title="Adicionar" onclick="adicionarCarrito()"><i class="fa fa-cart-plus"></i></button>
                        </div>
                    </div> --}}
                    <div class="row">
                        <div class="col-md-12">
                            <div style="overflow-x: auto;">
                                <!--begin::Table-->
                                <table class="table align-middle table-row-dashed fs-6 gy-5">
                                    <thead>
                                        <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                            <th>N°</th>
                                            <th>Producto</th>
                                            <th>Numero Serie</th>
                                            <th>Cantidad</th>
                                            <th>Accion</th>
                                        </tr>
                                    </thead>
                                    <tbody class="text-gray-600 fw-semibold" id="datos_tabla">

                                    </tbody>
                                </table>
                                <!--end::Table-->
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <div class="row">
                    <div class="col-md-12">
                        <button class="btn btn-sm w-100 btn-success" onclick="guardarTransferencia()">Guardar</button>
                    </div>
                </div>
            </div>
            <!--end::Modal body-->
        </div>
    </div>
    <!--end::Modal dialog-->
</div>
<!--end::Modal - Add task-->

<!--Modal recargar masivo -->
<div class="modal fade" id="modalTransferenciaMasivo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header" id="kt_modal_add_user_header">
                <h3 class="fw-bold">REGISTRO DE PRODUCTO MASIVO: <span class="text-info"
                        id="nombre_producto_transferencia"></span></h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body scroll-y">
                <form id="formulario_importar_transferencia_excel">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="fv-row mb-7">
                                <label class="fs-6 fw-semibold form-label mb-2 required">De Sucursal</label>
                                <select data-control="select2" data-placeholder="Seleccione" data-dropdown-parent="#modalTransferenciaMasivo"
                                    class="form-select form-select-solid fw-bold" name="excel_sucursal_id" id="excel_sucursal_id">
                                    <option></option>
                                    @foreach ($sucursales as $sucursal)
                                        <option value="{{ $sucursal->id }}">{{ $sucursal->nombre }}</option>
                                    @endforeach
                                </select>
                                <div class="text-danger error-message" id="error-excel_sucursal_id"></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="fv-row mb-7">
                                <label class="fs-6 fw-semibold form-label mb-2 required">A Sucursal</label>
                                <select data-control="select2" data-placeholder="Seleccione" data-dropdown-parent="#modalTransferenciaMasivo"
                                    class="form-select form-select-solid fw-bold" name="excel_a_sucursal_id" id="excel_a_sucursal_id">
                                    <option></option>
                                </select>
                                <div class="text-danger error-message" id="error-excel_a_sucursal_id"></div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="fv-row mb-7">
                                <label class="fs-6 fw-semibold form-label mb-2">Con recepcion?</label>
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" name="excel_con_recepcion" id="excel_con_recepcion" value="1" checked />
                                    <label class="form-check-label fw-semibold" for="excel_con_recepcion" id="excel_label_con_recepcion">Si</label>
                                </div>

                                <div class="text-danger error-message"
                                    id="error-excel_con_recepcion"></div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-1">
                            <button type="button" onclick="descargarFormatoExcel()"
                                class="btn btn-success btn-icon btn-sm btn-circle" title="Descargar formato">
                                <i class="fa fa-download"></i>
                            </button>
                        </div>
                        <div class="col-md-11">
                            <input type="file" class="form-control form-control-sm" name="excel_transferencia"
                                id="excel_transferencia">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <div class="row">
                    <div class="col-md-12">
                        <button class="btn btn-sm w-100 btn-success"
                            onclick="importarTransferenciasExcel()">Guardar</button>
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
                    <h3 class="card-title page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                            LISTADO DE TRASPASOS</h3>
                    <div class="card-toolbar">
                        <div class="row">
                            <div class="col-md-6">
                                <a class="btn btn-sm fw-bold btn-success ml-5" onclick="modalTransferenciaMasivo()"><i
                                        class="fa fa-upload"></i>Transferencia Masivo</a>
                            </div>
                            <div class="col-md-6">
                                <a class="btn btn-sm fw-bold btn-primary" onclick="modalNuevoTransferencia()"><i class="fa fa-plus"></i>Nuevo Traspaso</a>
                            </div>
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

        const sucursales = @json($sucursales);
        $(document).ready(function() {
            ajaxListado();

            $('#de_sucursal_id').on('change', function () {
                const sucursalId = this.value;
                const selectASucursal = document.getElementById('a_sucursal_id');

                // Limpiar opciones anteriores
                selectASucursal.innerHTML = '<option></option>';

                // Filtrar las sucursales
                const sucursalesFiltradas = sucursales.filter(su => su.id != sucursalId);

                if (sucursalesFiltradas.length > 0) {
                    sucursalesFiltradas.forEach(su => {
                        const option = document.createElement('option');
                        option.value = su.id;
                        option.text = su.nombre;
                        selectASucursal.appendChild(option);
                    });
                }

                // Resetear Select2 si estás usándolo
                if ($(selectASucursal).hasClass("select2-hidden-accessible")) {
                    $(selectASucursal).val(null).trigger('change');
                }
            });

            $('#excel_sucursal_id').on('change', function () {
                const sucursalId = this.value;
                const selectASucursal = document.getElementById('excel_a_sucursal_id');

                // Limpiar opciones anteriores
                selectASucursal.innerHTML = '<option></option>';

                // Filtrar las sucursales
                const sucursalesFiltradas = sucursales.filter(su => su.id != sucursalId);

                if (sucursalesFiltradas.length > 0) {
                    sucursalesFiltradas.forEach(su => {
                        const option = document.createElement('option');
                        option.value = su.id;
                        option.text = su.nombre;
                        selectASucursal.appendChild(option);
                    });
                }

                // Resetear Select2 si estás usándolo
                if ($(selectASucursal).hasClass("select2-hidden-accessible")) {
                    $(selectASucursal).val(null).trigger('change');
                }
            });

            //BUSCADOR DE PRODUCTOS
            $('#producto').select2({
                placeholder: 'Busca por codigo o nombre del Producto',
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
                    url: "{{ route('transferencia.ajaxBuscaProducto') }}", // ruta a tu controlador
                    type: 'POST',
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return {
                            search: params.term, // lo que el usuario escribe
                            sucursal_id: $('#de_sucursal_id').val()
                        };
                    },
                    processResults: function (data) {
                        return {
                            results: data.map(function(item) {
                                return {
                                    id: item.id,
                                    text: item.nombre+(item.numero_serie ? ' - '+item.numero_serie : '' )+' (Stock: '+item.stock+')' // ajusta según tus campos
                                };
                            })
                        };
                    },
                    cache: true
                },
            });

            $('#con_recepcion').on('change', function () {
                if ($(this).is(':checked')) {
                    $('#label_con_recepcion').text('Sí');
                } else {
                    $('#label_con_recepcion').text('No');
                }
            });

            $('#excel_con_recepcion').on('change', function () {
                if ($(this).is(':checked')) {
                    $('#excel_label_con_recepcion').text('Sí');
                } else {
                    $('#excel_label_con_recepcion').text('No');
                }
            });
        });

        function ajaxListado(){

            let datos = {};
            $.ajax({
                url: "{{ route('transferencia.ajaxListado') }}",
                method: "POST",
                data: datos,
                success: function (resultado) {

                    if(resultado.estado){
                        $('#table_listado').html(resultado.data.listado)
                    }else{

                    }
                    // Ocultar SweetAlert2 cuando la solicitud sea exitosa
                    // Swal.close();
                }
            })
        }

        function limpiarErorres(){
            $('.error-message').html('');
            $('.is-invalid').removeClass('is-invalid');
        }

        function limpiar() {
            /* $('#producto_id').val('');
            $('#nombre_prod').val('');
            $('#numero_serie_prod').val('');
            $('#cant_prod').val('');
            $('#cant_maxima').val(''); */
            $('#producto').val(null).trigger('change');
        }

        function modalNuevoTransferencia(){
            limpiarErorres();

            limpiar();
            limpiarCarrito();

            $('#de_sucursal_id').val(null).trigger('change');
            $('#a_sucursal_id').val(null).trigger('change');
            $('#modalTransferencia').modal('show');
        }

        function guardarTransferencia(){
            let datos = $('#formularioTransferencia').serializeArray();
            $.ajax({
                url: "{{ route('transferencia.guardarTransferencia') }}",
                method: "POST",
                data: datos,
                success: function (resultado) {
                    if(resultado.estado){
                        Swal.fire({
                            title: "EL REGISTRO FUE EXITOSO.",
                            icon: "success",
                            timer: 2000, // Se cierra en 2 segundos
                            showConfirmButton: false
                        });
                        ajaxListado();
                        $('#modalTransferencia').modal('hide');
                    }else{

                    }
                },
                error: function (xhr) {
                    limpiarErorres();

                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        $.each(errors, function(key, messages) {
                            let input = $('[name="' + key + '"]');
                            let errorDiv = $('#error-' + key);

                            if(key == 'carrito'){
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: 'Debe de adicionar por lo menos un producto para guardar la transferencia',
                                });
                            }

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

        $('#producto').on('select2:select', function (e) {
            const data = e.params.data;
            $.ajax({
                url: "{{ route('transferencia.ajaxObtenerProducto') }}",
                method: "POST",
                data: {id: data.id, sucursal_id: $('#de_sucursal_id').val()},
                success: function (resultado) {
                    /* limpiar();
                    $('#producto_id').val(resultado.id);
                    $('#nombre_prod').val(resultado.nombre);
                    $('#numero_serie_prod').val(resultado.numero_serie);
                    $('#cant_maxima').val(resultado.stock);
                    const numeroInput = document.getElementById("cant_prod");
                    numeroInput.max = resultado.stock; */

                    agregarOActualizarProducto(resultado);
                    $('#producto').val(null).trigger('change');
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

        let carrito = [];

        function limpiarCarrito(){
            carrito = [];
            $('#producto').val(null).trigger('change');
            //$('#btn_generar_container').hide();
            let tabla = $('#datos_tabla');
            tabla.empty(); // Limpiar la tabla
        }

        function agregarOActualizarProducto(prod) {

            let producto_id = prod.id;
            let nombre = prod.nombre;
            let numero_serie = prod.numero_serie;
            let stock = parseFloat(prod.stock);

            // Buscar en carrito
            let item = carrito.find(i => i.producto_id == producto_id);

            if (item) {
                // Ya existe → aumentar
                if (item.cantidad + 1 > stock) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Stock insuficiente',
                        text: `No puede superar la cantidad disponible (${stock}).`
                    });
                    return;
                }
                item.cantidad += 1;

            } else {
                // No existe → agregar cantidad 1
                if (stock < 1) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Sin stock',
                        text: 'No existe stock suficiente para agregar este producto.'
                    });
                    return;
                }

                carrito.push({
                    producto_id: producto_id,
                    nombre: nombre,
                    numero_serie: numero_serie ?? '',
                    cantidad: 1
                });
            }

            $('#carrito').val(JSON.stringify(carrito));
            renderizarTabla();
        }

        function adicionarCarrito() {
            const producto_id = $('#producto_id').val();
            const nombre = $('#nombre_prod').val();
            const numero_serie = $('#numero_serie_prod').val();
            const cantidad = parseFloat($('#cant_prod').val());
            const cantMax = parseFloat($('#cant_maxima').val());

            // Validación simple
            if (!producto_id || isNaN(cantidad)) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Faltan datos o los valores son incorrectos.',
                });
                return;
            }

            if ( cantidad > cantMax ){
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No puede agregar una cantidad superior a la del stock.\nLa cantidad Maxima actual del producto es: '+cantMax,
                });
                return;
            }
            if ( cantidad <= 0 ){
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No puede agregar una cantidad inferior a 1.'
                });
                return;
            }

            // Agregamos el ítem al carrito
            carrito.push({
                producto_id,
                nombre,
                numero_serie,
                cantidad,
            });
            $('#carrito').val(JSON.stringify(carrito));
            renderizarTabla();
            limpiar();
        }

        function renderizarTabla() {
            let tabla = $('#datos_tabla');
            tabla.empty(); // Limpiar la tabla

            carrito.forEach((item, index) => {
                let fila = `
                    <tr>
                        <td>${index + 1}</td>
                        <td>${item.nombre}</td>
                        <td>${item.numero_serie}</td>
                        <td>${item.cantidad}</td>
                        <td>
                            <button type="button" class="btn btn-sm btn-danger" onclick="eliminarDelCarrito(${index})">
                                <i class="fa fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
                tabla.append(fila);
            });
        }

        function eliminarDelCarrito(index) {
            carrito.splice(index, 1); // Eliminar elemento por índice
            $('#carrito').val(JSON.stringify(carrito));
            renderizarTabla(); // Volver a renderizar la tabla
        }

        //RECEPCIONES
        function recepcionarTransferencia(transferencia){

            $.ajax({
                url: "{{ route('transferencia.guardarRecepcion') }}",
                method: "POST",
                data: transferencia,
                success: function (resultado) {
                    if(resultado.estado){
                        Swal.fire({
                            title: "EL REGISTRO FUE EXITOSO.",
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
        }

        //EXCEL
        function modalTransferenciaMasivo() {
            limpiarErorres();

            $('#excel_sucursal_id').val(null).trigger('change');
            $('#excel_a_sucursal_id').val(null).trigger('change');
            $('#excel_transferencia').val('');
            $('#modalTransferenciaMasivo').modal('show');
        }

        function descargarFormatoExcel() {
            if(!$('#excel_sucursal_id').val()) return;

            // Mostrar SweetAlert2 antes de enviar la solicitud
            Swal.fire({
                title: 'Generando Excel...',
                text: 'Por favor espera mientras generamos el archivo.',
                allowOutsideClick: false, // Evitar que se cierre al hacer clic fuera
                didOpen: () => {
                    Swal.showLoading(); // Mostrar el spinner de carga
                }
            });

            let datos = { sucursal_id: $('#excel_sucursal_id').val() }

            $.ajax({
                url: "{{ route('transferencia.descargarFormatoTransferenciaExcel') }}",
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
                    link.download = 'TransferenciaProductos.xlsx'; // Nombre del archivo Excel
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

        function importarTransferenciasExcel() {

            $('#boton_importar_datos_excel').prop('disabled', true);

            if ($("#formulario_importar_transferencia_excel")[0].checkValidity()) {
                let datos = new FormData($("#formulario_importar_transferencia_excel")[0]);
                $.ajax({
                    url: "{{ route('transferencia.importarTransferenciaExcel') }}",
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
                            $('#modalTransferenciaMasivo').modal('hide');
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

                            $('#modalTransferenciaMasivo').modal('hide');

                        } else if (data.estado === 'error') {

                            // Supongamos que `datosErroneos` es tu array con las observaciones
                            const datosErroneos = data.errores;

                            // Crea un string HTML a partir del array
                            const erroresHtml = datosErroneos.map(error =>
                                `<li>${error.texto} en el fila [ ${error.fila} ]</li>`).join('');

                            Swal.fire({
                                icon: 'error',
                                title: "ERROR!",
                                text: data.text,
                                html: `
                                    <ul>${erroresHtml}</ul>
                                `,
                            })
                            $('#modalTransferenciaMasivo').modal('hide');
                        }

                        ajaxListado();

                        $('#boton_importar_datos_excel').prop('disabled', false);
                    },
                    error: function(data){

                        Swal.fire({
                            icon: 'error',
                            title: "ERROR!",
                            text: "Ocurrio un error",
                        });

                    }
                })

            } else {
                $("#formulario_importar_transferencia_excel")[0].reportValidity();
            }
        }
   </script>
@endsection
