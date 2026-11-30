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
<!--begin::Content wrapper-->
<div class="d-flex flex-column flex-column-fluid">
    <div id="kt_app_content" class="app-content flex-column-fluid">
        <!--begin::Content container-->
        <div id="kt_app_content_container" class="app-container container-xxlg">
            <!--begin::Card-->
            <div class="card">
                <div class="card-header flex-wrap bg-light-info py-4">
                    <div id="kt_app_toolbar_container" class="app-container container-xxlg d-flex flex-stack">
                        <!--begin::Page title-->
                        <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                            <!--begin::Title-->
                            <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">REPORTES</h1>
                            <!--end::Title-->
                        </div>
                        <!--end::Page title-->

                        <!--begin::Actions-->
                        <div class="d-flex gap-2 gap-lg-3">
                            {{-- <a class="btn btn-sm fw-bold btn-primary" onclick="modalNuevoRol()"><i class="fa fa-plus"></i>Nuevo Rol</a> --}}
                        </div>
                        <!--end::Actions-->
                    </div>
                </div>

                <div class="card-body py-4">
                    <div class="row g-4 mb-5">
                        <form class="col-lg" action="{{ route('reporte.inventarioValorizado') }}">
                            <label class="form-label" for="inventario_sucursal">Inventario valorizado</label>
                            <div class="input-group">
                                <select class="form-select" name="sucursal_id" id="inventario_sucursal">
                                    <option value="">Todas las sucursales</option>
                                    @foreach ($sucursales as $sucursal)
                                        <option value="{{ $sucursal->id }}">{{ $sucursal->nombre }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-success">Excel</button>
                            </div>
                        </form>
                        @rol(1)
                            <form class="col-lg" action="{{ route('reporte.utilidades') }}">
                                <div class="form-label">Utilidades por fecha</div>
                                <div class="input-group">
                                    <input type="date" class="form-control" name="desde" aria-label="Desde" value="{{ now()->startOfMonth()->toDateString() }}" required>
                                    <input type="date" class="form-control" name="hasta" aria-label="Hasta" value="{{ now()->toDateString() }}" required>
                                    <select class="form-select" name="sucursal_id" aria-label="Sucursal">
                                        <option value="">Todas las sucursales</option>
                                        @foreach ($sucursales as $sucursal)
                                            <option value="{{ $sucursal->id }}">{{ $sucursal->nombre }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-success">Excel</button>
                                </div>
                            </form>
                        @endrol
                    </div>
                    <div class="col-md-12">
                        <div class="mb-5 hover-scroll-x">
                            <div class="d-grid">
                                <ul class="nav nav-tabs flex-nowrap text-nowrap">
                                    @rol(1,3)
                                    <li class="nav-item w-100">
                                        <a class="nav-link btn btn-active-light-info btn-color-gray-600 btn-active-color-primary rounded-bottom-0" data-bs-toggle="tab" href="#kt_tab_pane_1">INVENTARIO</a>
                                    </li>
                                    @endrol
                                    @rol(1,3,6)
                                    <li class="nav-item w-100">
                                        <a class="nav-link active btn btn-active-light-info btn-color-gray-600 btn-active-color-primary rounded-bottom-0" data-bs-toggle="tab" href="#kt_tab_pane_2">KARDEX</a>
                                    </li>
                                    @endrol
                                    @rol(1,3)
                                    <li class="nav-item w-100">
                                        <a class="nav-link btn btn-active-light-info btn-color-gray-600 btn-active-color-primary rounded-bottom-0" data-bs-toggle="tab" href="#kt_tab_pane_3">SUVIDA MASIVA</a>
                                    </li>
                                    @endrol
                                    @rol(1,3)
                                    <li class="nav-item w-100">
                                        <a class="nav-link btn btn-active-light-info btn-color-gray-600 btn-active-color-primary rounded-bottom-0" data-bs-toggle="tab" href="#kt_tab_pane_4">CUENTAS POR COBRAR</a>
                                    </li>
                                    @endrol
                                </ul>
                            </div>
                        </div>

                        <div class="tab-content" id="myTabContent">
                            <div class="tab-pane fade" id="kt_tab_pane_1" role="tabpanel">
                                <form method="POST" action="{{ route('reporte.generarInventario') }}" id="formularioReporte" target="_blank">
                                    @csrf
                                    <div class="row">
                                        <div class="col-md-3">
                                            <div class="fv-row mb-7">
                                                <label class="fs-6 fw-semibold form-label mb-2 required">Producto</label>
                                                <select data-control="select2" data-placeholder="Seleccione" data-dropdown-parent="#formularioReporte"
                                                    class="form-select form-select-solid fw-bold" name="producto_id" id="producto_id">
                                                    <option></option>
                                                    <option value="TODOS">TODOS LOS PRODUCTOS</option>
                                                    @foreach ($productos as $prod)
                                                    <option value="{{ $prod->id }}">{{ $prod->nombre }}</option>
                                                    @endforeach
                                                </select>
                                                <div class="text-danger error-message" id="error-producto_id"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="fv-row mb-7">
                                                <label class="fs-6 fw-semibold form-label mb-2 required">Sucursal</label>
                                                <select data-control="select2" data-placeholder="Seleccione" data-dropdown-parent="#formularioReporte"
                                                    class="form-select form-select-solid fw-bold" name="sucursal_id" id="sucursal_id">
                                                    <option></option>
                                                    @foreach ($sucursales as $su)
                                                    <option value="{{ $su->id }}">{{ $su->nombre }}</option>
                                                    @endforeach
                                                </select>
                                                <div class="text-danger error-message" id="error-sucursal_id"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="fv-row mb-7">
                                                <label class="required fw-semibold fs-6 mb-2">Fecha Inicio</label>
                                                <input type="date" class="form-control form-control-sm" id="fecha_ini" name="fecha_ini" max="{{ date('Y-m-d') }}">
                                                <div class="text-danger error-message" id="error-fecha_ini"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="fv-row mb-7">
                                                <label class="required fw-semibold fs-6 mb-2">Fecha Fin</label>
                                                <input type="date" class="form-control form-control-sm" id="fecha_fin" name="fecha_fin" max="{{ date('Y-m-d') }}">
                                                <div class="text-danger error-message" id="error-fecha_fin"></div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-3">
                                            {{-- <button class="btn btn-sm w-100 btn-success" onclick="generarReporteIngreso()">Imprimir</button> --}}
                                            <button type="submit" class="btn btn-sm w-100 btn-success">Imprimir</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                            <div class="tab-pane fade show active" id="kt_tab_pane_2" role="tabpanel">
                                <form method="GET" action="{{ route('reporte.listado') }}#kardex" id="formularioKardex">
                                    <div id="kardex" class="row g-3 align-items-end mb-4">
                                        <div class="col-md-4">
                                            <label for="k_producto_id">Producto</label>
                                            <select data-control="select2" data-placeholder="Seleccione un producto" class="form-select"
                                                id="k_producto_id" name="k_producto_id" required>
                                                <option value=""></option>
                                                @foreach ($productos as $prod)
                                                    <option value="{{ $prod->id }}" @selected(request('k_producto_id') == $prod->id)>
                                                        {{ $prod->codigo ?? $prod->numero_serie }} · {{ $prod->nombre }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <label class="col-md-4">Sucursal
                                            <select name="k_sucursal_id" class="form-select">
                                                <option value="">Todas</option>
                                                @foreach ($sucursales as $sucursal)
                                                    <option value="{{ $sucursal->id }}" @selected(request('k_sucursal_id') == $sucursal->id)>{{ $sucursal->nombre }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                        <label class="col-md-2">Desde
                                            <input type="date" name="k_desde" class="form-control" value="{{ request('k_desde') }}">
                                        </label>
                                        <label class="col-md-2">Hasta
                                            <input type="date" name="k_hasta" class="form-control" value="{{ request('k_hasta') }}">
                                        </label>
                                        <div class="col-12 d-flex flex-wrap gap-4">
                                            <label class="form-check">
                                                <input type="checkbox" class="form-check-input" name="k_agrupado" value="1" @checked(request()->boolean('k_agrupado'))>
                                                <span class="form-check-label">Agrupado por día y sucursal</span>
                                            </label>
                                            <label class="form-check">
                                                <input type="checkbox" class="form-check-input" name="k_saldo_anterior" value="1" @checked(request()->boolean('k_saldo_anterior'))>
                                                <span class="form-check-label">Mostrar saldo anterior</span>
                                            </label>
                                        </div>
                                        <div class="col-12 d-flex gap-2">
                                            <button type="submit" class="btn btn-primary">Consultar movimientos</button>
                                            <button type="submit" name="_token" value="{{ csrf_token() }}" formmethod="POST"
                                                formaction="{{ route('reporte.generarKardex') }}" formtarget="_blank"
                                                class="btn btn-light-primary">Imprimir PDF</button>
                                        </div>
                                    </div>
                                </form>
                                @if ($errors->hasAny(['k_producto_id', 'k_sucursal_id', 'k_desde', 'k_hasta', 'k_agrupado', 'k_saldo_anterior']))
                                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                                @endif
                                @if ($kardex)
                                    @include('reporte.pdfReporteKardex', $kardex + ['enPantalla' => true])
                                @endif
                            </div>
                            <div class="tab-pane fade" id="kt_tab_pane_3" role="tabpanel">
                                <form id="formulario_reporte_producto_masivo">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="fv-row mb-7">
                                                <label class="fs-6 fw-semibold form-label mb-2 required">Fecha de subida</label>
                                                <input type="date" name="reporte_producto_masivo_fecha" id="reporte_producto_masivo_fecha" class="form-control form-control-sm" value="{{ date('Y-m-d') }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <button type="button" class="btn btn-success w-100 btn-sm mt-8" onclick="generarExcelProductoSubidoMasivo()">Generar</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                            <div class="tab-pane fade" id="kt_tab_pane_4" role="tabpanel">
                                <form method="POST" action="{{ route('reporte.generarCuentaPorCobrar') }}" id="formularioReporteCuentaCobrar" target="_blank">
                                    @csrf
                                    <div class="row">
                                        <div class="col-md-3">
                                            <div class="fv-row mb-7">
                                                <label class="fs-6 fw-semibold form-label mb-2 required">Cliente</label>
                                                <select data-control="select2" data-placeholder="Seleccione" data-dropdown-parent="#formularioReporteCuentaCobrar"
                                                    class="form-select form-select-solid fw-bold" name="cuenta_cliente_id" id="cuenta_cliente_id">
                                                    <option></option>
                                                    <option value="TODOS">TODOS LOS CLIENTES</option>
                                                    @foreach ($clientes as $cli)
                                                    <option value="{{ $cli->id }}">{{ $cli->nombres.' '.$cli->ap_paterno.' '.$cli->ap_materno.' - '.$cli->cedula }}</option>
                                                    @endforeach
                                                </select>
                                                <div class="text-danger error-message" id="error-cuenta_cliente_id"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="fv-row mb-7">
                                                <label class="fs-6 fw-semibold form-label mb-2 required">Sucursal</label>
                                                <select data-control="select2" data-placeholder="Seleccione" data-dropdown-parent="#formularioReporteCuentaCobrar"
                                                    class="form-select form-select-solid fw-bold" name="cuenta_sucursal_id" id="cuenta_sucursal_id">
                                                    <option></option>
                                                    @foreach ($sucursales as $su)
                                                    <option value="{{ $su->id }}">{{ $su->nombre }}</option>
                                                    @endforeach
                                                </select>
                                                <div class="text-danger error-message" id="error-cuenta_sucursal_id"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="fv-row mb-7">
                                                <label class="required fw-semibold fs-6 mb-2">Fecha Inicio</label>
                                                <input type="date" class="form-control form-control-sm" id="fecha_ini" name="fecha_ini" max="{{ date('Y-m-d') }}">
                                                <div class="text-danger error-message" id="error-fecha_ini"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="fv-row mb-7">
                                                <label class="required fw-semibold fs-6 mb-2">Fecha Fin</label>
                                                <input type="date" class="form-control form-control-sm" id="fecha_fin" name="fecha_fin" max="{{ date('Y-m-d') }}">
                                                <div class="text-danger error-message" id="error-fecha_fin"></div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-3">
                                            <button type="submit" class="btn btn-sm w-100 btn-success">Imprimir</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                            <div class="tab-pane fade" id="kt_tab_pane_5" role="tabpanel">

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

        $(document).ready(function() {
        });

        function limpiarErorres(){
            $(".invalid-feedback").remove();
            $(".is-invalid").removeClass("is-invalid");
        }

        function generarExcelProductoSubidoMasivo(){
            let datos = $('#formulario_reporte_producto_masivo').serializeArray();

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
                url: "{{ url('reporte/generarExcelProductoSubidoMasivo') }}",
                method: "POST",
                data: datos,
                xhrFields: {
                    responseType: 'blob'
                },
                success: function(data, status, xhr) {
                    Swal.close();

                    // Assume `data` contains the binary response from the server
                    var blob = new Blob([data], {
                        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                    });

                    var link          = document.createElement('a');
                        link.href     = window.URL.createObjectURL(blob);
                        link.download = 'reporte_productos_masivos.xlsx';           // Nombre del archivo Excel
                    document.body.appendChild(link);  // Required for Firefox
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
   </script>
@endsection
