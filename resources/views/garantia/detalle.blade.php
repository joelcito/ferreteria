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
@php
    use Carbon\Carbon;
    $factura = $garantia->factura ?? null;
    $cliente = $garantia->factura->cliente ?? null;
    $sucursal = $garantia->factura->sucursal ?? null;
    $vendedor = $garantia->factura->usuarioCreador ?? null;
    $detalle = $garantia->detalle ?? null;
    $producto = $garantia->producto;
@endphp

    <!--begin::Modal - Add task-->
    <div class="modal fade" id="modalSolicitud" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header" id="kt_modal_add_user_header">
                    <h3 class="fw-bold">FORMULARIO DE SOLICITUD <span class="text-info" id="nombre_busqueda"></span></h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body scroll-y">
                    <form id="formularioSolicitud">
                        <div class="row">
                        <div class="col-md-12">
                            <div class="fv-row mb-7">
                                <label class="fs-6 fw-semibold form-label mb-2">Busca Producto</label>
                                <select data-control="select2" data-dropdown-parent="#modalSolicitud" data-placeholder="Seleccione" class="form-select form-select-sm fw-bold" name="producto" id="producto">
                                    <option></option>
                                </select>
                                <div class="text-danger error-message" id="error-producto"></div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="fv-row mb-7">
                                <label class="required fw-semibold fs-6 mb-2">Producto</label>
                                <input type="text" class="form-control form-control-sm" id="nombre_prod" name="nombre_prod" @readonly(true)>
                                <input type="hidden" class="form-control form-control-sm" id="producto_id" name="producto_id">
                                <input type="hidden" class="form-control form-control-sm" id="cant_maxima" name="cant_maxima">
                                <input type="hidden" class="form-control form-control-sm" id="carrito" name="carrito">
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
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div style="overflow-x: auto;">
                                <!--begin::Table-->
                                <table class="table align-middle table-row-dashed fs-6 gy-5">
                                    <thead>
                                        <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                            <th>N°</th>
                                            <th>Producto</th>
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
                            <button class="btn btn-sm w-100 btn-success" onclick="guardarSolicitud()">Guardar</button>
                        </div>
                    </div>
                </div>
                <!--end::Modal body-->
            </div>
        </div>
        <!--end::Modal dialog-->
    </div>
    <!--end::Modal - Add task-->

    <!--DETALLE GARANTIA-->
    <div class="d-flex flex-column flex-column-fluid">
        <!--begin::Content-->
        <div id="kt_app_content" class="app-content flex-column-fluid">
            <!--begin::Content container-->
            <div id="kt_app_content_container" class="app-container container-xxlg">
                <!--begin::Card-->
                <div class="card">
                    <div class="card-header flex-wrap bg-light-info py-4">
                        <h3 class="card-title page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                            DETALLE DE SOPORTE
                        </h3>
                    </div>
                    <div class="card-body py-4">
                        @if ($factura)
                            <div class="row">
                                <div class="col-md-5">
                                    <p><strong>Sucursal: </strong>{{ $sucursal->nombre }} - {{ $sucursal->direccion }}</p>
                                    <p><strong>Fecha: </strong>{{ Carbon::parse($garantia->fecha_recepcion)->format('d/m/Y h:i A') }}</p>
                                </div>
                                <div class="col-md-7">
                                    @if (isset($factura->cliente_id))
                                        <p>
                                            <strong>Cliente: </strong>{{ $cliente->nombres.' '.$cliente->ap_paterno.' '.$cliente->ap_materno }}
                                            @if (isset($cliente->cedula) && $cliente->cedula != 0)
                                            <strong> Cedula: </strong>{{ $cliente->cedula }}
                                            @endif
                                            @if (isset($cliente->celular))
                                            <strong> Celular: </strong>{{ $cliente->celular }}
                                            @endif
                                        </p>
                                    @else
                                        <p><strong>Cliente: </strong>SIN DATOS</p>
                                    @endif
                                </div>
                            </div>
                        @endif
                        <div class="row">
                            <table class="table align-middle table-row-dashed fs-6 gy-5">
                                <thead>
                                    <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                        <th>Estado</th>
                                        <th>Producto</th>
                                        <th>Nro. Serie</th>
                                        <th>Venta</th>
                                        {{-- <th>Detalle</th> --}}
                                        <th>Descripcion</th>
                                        <th>Obj. Adjuntos</th>
                                    </tr>
                                </thead>
                                <tbody class="text-gray-600 fw-semibold">
                                    <tr>
                                        <td>
                                            @if ($garantia->estado_garantia == 'RESUELTO / FINALIZADO' || $garantia->estado_garantia == 'SIN RESOLVER / FINALIZADO')
                                                {{ $garantia->estado_garantia }}
                                            @else
                                                @rol(1,2,3) {{-- ADMIN, TECNICO --}}
                                                    <select data-control="select2" data-placeholder="Seleccione" data-hide-search="true"
                                                        class="form-select form-select-solid fw-bold" name="estado_garantia" id="estado_garantia">
                                                        @switch($garantia->estado_garantia)
                                                            @case('RECEPCIONADO')
                                                                <option value="RECEPCIONADO" selected>RECEPCIONADO</option>
                                                                <option value="EN PROCESO">EN PROCESO</option>
                                                                @break
                                                            @case('EN PROCESO')
                                                                <option value="EN PROCESO" selected>EN PROCESO</option>
                                                                <option value="RESUELTO / FINALIZADO">RESUELTO / FINALIZADO</option>
                                                                <option value="SIN RESOLVER / FINALIZADO">SIN RESOLVER / FINALIZADO</option>
                                                                @break
                                                            @default
                                                                <option></option>
                                                        @endswitch
                                                    </select>
                                                @endrol
                                                {{-- @rol(2)
                                                    {{ $garantia->estado_garantia }}
                                                @endrol --}}
                                            @endif
                                        </td>
                                        <td>{{ $producto->nombre ?? '' }}</td>
                                        <td>{{ $producto->numero_serie ?? ''}}</td>
                                        @if ($factura)
                                            <td>{{ $factura->facturado == 'Si' ? 'Factura N '.$factura->numero_factura : 'Recibo N '.$factura->numero_recibo }}</td>
                                            {{-- <td>Cant.: {{ $detalle->cantidad ?? '' }} <br> Total: {{ number_format(($detalle->importe ?? 0), 2) }}</td> --}}
                                        @else
                                            <td>N/A</td>
                                            <td>N/A</td>
                                        @endif
                                        <td>{{ $garantia->descripcion }}</td>
                                        <td>{{ $garantia->objetos_adjuntos }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="row">
                            @if ($garantia->estado_garantia == 'RESUELTO / FINALIZADO' || $garantia->estado_garantia == 'SIN RESOLVER / FINALIZADO')
                                <div class="col-md-12">
                                    <h3>INFORME</h3>
                                </div>
                                <div class="col-md-12">
                                    <p>{{ $garantia->informe }}</p>
                                </div>
                            @else
                                <div class="col-md-12">
                                    <form id="formularioInforme">
                                        <div class="col-md-12">
                                            <label class="fw-semibold fs-6 mb-2">Informe</label>
                                            <textarea class="form-control form-control-sm" name="informe" id="informe" cols="30" rows="3">{{ $garantia->informe ?? '' }}</textarea>
                                        </div>
                                    </form>
                                </div>
                                <div class="col-md-12 mt-3">
                                    <button class="btn btn-sm w-100 btn-success" onclick="guardarInforme()">Guardar</button>
                                </div>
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
    <!--FIN DETALLE GARANTIA-->

    <!--SOLICITUDES-->
    <div class="d-flex flex-column flex-column-fluid mt-3">
        <!--begin::Content-->
        <div id="kt_app_content" class="app-content flex-column-fluid">
            <!--begin::Content container-->
            <div id="kt_app_content_container" class="app-container container-xxlg">
                <!--begin::Card-->
                <div class="card">
                    <div class="card-header flex-wrap bg-light-info py-4">
                        <h3
                            class="card-title page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                            SOLICITUDES DE PIEZAS</h3>
                        <div class="card-toolbar">
                            <button class="btn btn-sm fw-bold btn-primary" onclick="modalNuevoSolicitud()"><i class="fa fa-plus"></i>Nuevo Registro</button>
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
    <!--FIN SOLICITUDES-->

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

        const idGarantia = "{{ $garantia->id }}";
        const estadoGarantiaInicial = "{{ $garantia->estado_garantia }}";
        let carrito = [];

        $(document).ready(function() {
            ajaxListado();

            //ESTADO GARANTIA
            $('#estado_garantia').on('change', function() {
                if(this.value == estadoGarantiaInicial){
                    return;
                }
                let datos = {id: idGarantia, estado: this.value};
                $.ajax({
                    url: "{{ route('garantia.cambiaEstado') }}",
                    method: "POST",
                    data: datos,
                    success: function(resultado) {
                        if (resultado.estado) {
                            window.location.reload();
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
            });
            //FIN ESTADO GARANTIA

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
                    url: "{{ route('garantia.ajaxBuscaProductoSolicitud') }}", // ruta a tu controlador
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
                                    text: item.nombre+' (Stock: '+item.stock+')' // ajusta según tus campos
                                };
                            })
                        };
                    },
                    cache: true
                },
            });

        });

        $('#producto').on('select2:select', function (e) {
            const data = e.params.data;
            $.ajax({
                url: "{{ route('garantia.ajaxObtenerProductoSolicitud') }}",
                method: "POST",
                data: {id: data.id},
                success: function (resultado) {
                    limpiar();
                    $('#producto_id').val(resultado.id);
                    $('#nombre_prod').val(resultado.nombre);
                    $('#cant_maxima').val(resultado.stock);
                    const numeroInput = document.getElementById("cant_prod");
                    numeroInput.max = resultado.stock;// Establecer el valor máximo
                    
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

            let datos = {id: idGarantia};
            $.ajax({
                url: "{{ route('garantia.ajaxDetalle') }}",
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

        function limpiarErorres() {
            $('.error-message').html('');
            $('.is-invalid').removeClass('is-invalid');
        }

        function guardarInforme() {

            let datos = $('#formularioInforme').serializeArray();
            datos.push({ name: 'garantia_id', value: idGarantia });

            $.ajax({
                url: "{{ route('garantia.guardarInforme') }}",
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
                        window.location.reload();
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

        function limpiar() {
            $('#producto_id').val('');
            $('#nombre_prod').val('');
            $('#cant_prod').val('');
            $('#cant_maxima').val('');
            $('#producto').val(null).trigger('change');
        }

        function modalNuevoSolicitud() {
            limpiarErorres();
            limpiarCarrito();

            $('#modalSolicitud').modal('show');
        }

        function guardarSolicitud() {

            let datos = $('#formularioSolicitud').serializeArray();
            datos.push({ name: 'garantia_id', value: idGarantia });

            $.ajax({
                url: "{{ route('garantia.guardarSolicitud') }}",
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
                        limpiarCarrito();
                        $('#modalSolicitud').modal('hide')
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

        function editarSolicitud(solicitud) {
            limpiarErorres();

            Object.keys(solicitud).forEach(key => {
                let input = $(`#${key}`);

                // Saltar los inputs de tipo file
                if (input.attr('type') === 'file') {
                    return; // ignorar este campo
                }

                if (input.is(':checkbox')) {
                    // Marcar si el valor es 1, true o "on"
                    input.prop('checked', solicitud[key] == 1 || solicitud[key] === true || solicitud[key] === "on");
                } else if (input.is('select')) {
                    // Para selects con librerías como Select2
                    input.val(solicitud[key]).trigger('change');
                } else if (input.length) {
                    // Para inputs normales (text, number, email, etc.)
                    input.val(solicitud[key]);
                }
            });
            $('#modalSolicitud').modal('show');
        }

        function eliminarSolicitud(solicitud) {
            Swal.fire({
                title: "Quieres eliminar la Solicitud" + solicitud.descripcion,
                text: "Ya no podras recuperarlo!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Si, borrar!",
                cancelButtonText: "No, cancelar!",
                reverseButtons: true
            }).then(function(result) {
                if (result.value) {
                    $.ajax({
                        url: "{{ route('garantia.eliminarSolicitud') }}",
                        method: "POST",
                        data: solicitud,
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

        function cambiaEstadoSolicitud(solicitud){
            const valor = $(`#estado_solicitud_${solicitud.id}`).val();
            if(valor == solicitud.estado_solicitud){
                return;
            }
            let datos = { ...solicitud, nuevo_estado: valor };
            $.ajax({
                url: "{{ route('garantia.cambiaEstadoSolicitud') }}",
                method: "POST",
                data: datos,
                success: function(resultado) {
                    if (resultado.estado) {
                        ajaxListado();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: resultado.mensaje,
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

        function cambiaEstadoSolicitudUtilizado(solicitud){
            const valor = $(`#estado_utilizado_${solicitud.id}`).val();
            if(valor == solicitud.estado_utilizado){
                return;
            }
            let datos = { id: solicitud.id, nuevo_estado: valor };
            $.ajax({
                url: "{{ route('garantia.cambiaEstadoSolicitudUtilizado') }}",
                method: "POST",
                data: datos,
                success: function(resultado) {
                    if (resultado.estado) {
                        ajaxListado();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: resultado.mensaje,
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
        
        //CARRITO
        function limpiarCarrito(){
            carrito = [];
            $('#producto').val(null).trigger('change');
            //$('#btn_generar_container').hide();
            let tabla = $('#datos_tabla');
            tabla.empty(); // Limpiar la tabla
        }

        function adicionarCarrito() {
            const producto_id = $('#producto_id').val();
            const nombre = $('#nombre_prod').val();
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
    </script>
@endsection
