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
<div class="modal fade" id="modalTablaSeries" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="modal-header" id="kt_modal_add_user_header">
                <h3 class="fw-bold">LISTADO DE SERIES</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body scroll-y">
                <div id="table_listado_series"></div>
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
                            BUSQUEDA DE PRODUCTOS</h3>
                        <div class="card-toolbar">
                        </div>
                    </div>
                    <div class="card-body py-4">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="fv-row mb-7">
                                    <label class="fs-6 fw-semibold form-label mb-2">Sucursal</label>
                                    <select data-control="select2" data-placeholder="Seleccione" class="form-select form-select-solid fw-bold"
                                        name="sucursal_id" id="sucursal_id">
                                        <option></option>
                                        @foreach ($sucursales as $suc)
                                            <option value="{{ $suc->id }}">{{ $suc->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="fv-row mb-7">
                                    <label class="fs-6 fw-semibold form-label mb-2">Producto</label>
                                    <input type="text" class="form-control" id="nombre_producto" name="nombre_producto">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="fv-row mb-7">
                                    <label class="fs-6 fw-semibold form-label mb-2">Categoria</label>
                                    <select data-control="select2" data-placeholder="Seleccione" class="form-select form-select-solid fw-bold"
                                        name="categoria_id" id="categoria_id">
                                        <option></option>
                                        @foreach ($categorias as $cat)
                                            <option value="{{ $cat->id }}">{{ $cat->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="fv-row mb-7">
                                    <label class="fs-6 fw-semibold form-label mb-2">Sub Categoria</label>
                                    <select data-control="select2" data-placeholder="Seleccione" class="form-select form-select-solid fw-bold"
                                        name="sub_categoria_id" id="sub_categoria_id">
                                        <option></option>
                                    </select>
                                </div>
                            </div>
                        </div>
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

            $('#categoria_id').on('change', function() {
                const categoriaId = this.value;
                const selectSubCategoria = document.getElementById('sub_categoria_id');

                // Limpiar opciones anteriores
                selectSubCategoria.innerHTML = '<option></option>';

                // Filtrar las subcategorías que pertenecen a esta categoría
                const subcats = subCategorias.filter(sub => sub.categoria_id == categoriaId);

                if (subcats.length > 0) {

                    subcats.forEach(sub => {
                        const option = document.createElement('option');
                        option.value = sub.id;
                        option.text = sub.nombre;
                        selectSubCategoria.appendChild(option);
                    });
                }

                // Resetear Select2 si estás usándolo
                if ($(selectSubCategoria).hasClass("select2-hidden-accessible")) {
                    $(selectSubCategoria).val(null).trigger('change');
                }

                ajaxListado();
            });

            $('#sub_categoria_id').on('change', function() {
                ajaxListado();
            });
            $('#sucursal_id').on('change', function() {
                ajaxListado();
            });
            $('#nombre_producto').on('input', function() {
                ajaxListado();
            });
        });

        function ajaxListado() {
            let datos = {
                categoria_id: $('#categoria_id').val(),
                sub_categoria_id: $('#sub_categoria_id').val(),
                sucursal_id: $('#sucursal_id').val(),
                nombre_producto: $('#nombre_producto').val()
            };
            $.ajax({
                url: "{{ route('producto.ajaxListadoBusqueda') }}",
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

        function verSeriesBusqueda(lote){
            $.ajax({
                url: "{{ route('producto.verSeriesBusqueda') }}",
                method: "POST",
                data: lote,
                success: function(resultado) {

                    if (resultado.estado) {
                        $('#table_listado_series').html(resultado.data.listado)
                        $('#modalTablaSeries').modal('show')
                    } else {

                    }
                }
            })
        }
    </script>
@endsection
