<form id="formularioAccesorios">
    <div style="overflow-x: auto;">
        <!--begin::Table-->
        <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_table_roles">
            <thead>
                <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                    <th>Nombre</th>
                    <th>Cantidad</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody class="text-gray-600 fw-semibold">
                @forelse ($productos as $producto)
                @php
                    $cantidadInventario = $producto->movimientos->where('sucursal_id', $sucursal_id)->sum('ingreso') - $producto->movimientos->where('sucursal_id', $sucursal_id)->sum('salida');
                    // $cantidadInventario = $producto->movimientos->sum('ingreso') - $producto->movimientos->sum('salida');
                @endphp
                    <tr>
                        <td>{{ $producto->nombre }}</td>
                        <td>{{ $cantidadInventario }}</td>
                        <td>
                            <div class="input-group input-group-sm w-150px">
                                <button class="btn btn-light btn-icon" type="button" onclick="decrementar(this)">
                                    <i class="bi bi-dash"></i>
                                </button>

                                <input type="text" class="form-control text-center cantidad" data-productodestino="{{ $prodcuto_id }}" data-productoaccesorio="{{ $producto->id }}" data-nombreproductoaccesorio="{{ $producto->nombre }}" name="accesorioadd_{{ $producto->id }}" id="accesorioadd_{{ $producto->id }}" value="0" min="0" max="{{ $cantidadInventario }}">

                                <button class="btn btn-light btn-icon" type="button" onclick="incrementar(this)">
                                    <i class="bi bi-plus"></i>
                                </button>
                            </div>

                        </td>
                    </tr>
                @empty
                    <h4 class="text-danger">No hay datos</h4>
                @endforelse
            </tbody>
        </table>
        <!--end::Table-->
    </div>
</form>
<div class="row">
    <div class="col-md-12">
        <button class="btn btn-success w-100 btn-sm" onclick="agregarProductosAccesorios()">Agregar Acesorios <i class="fa fa-plus"></i></button>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('#kt_table_roles').DataTable({
            lengthMenu: [10, 25, 50, 100], // Opciones de longitud de página
            dom: '<"dt-head row"<"col-md-6"l><"col-md-6"f>><"clear">t<"dt-footer row"<"col-md-5"i><"col-md-7"p>>', // Use dom for basic layout
            language: {
                paginate: {
                    first: 'Primero',
                    last: 'Último',
                    next: 'Siguiente',
                    previous: 'Anterior'
                },
                search: 'Buscar:',
                lengthMenu: 'Mostrar _MENU_ registros por página',
                info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                emptyTable: 'No hay datos disponibles'
            },
            order: [],
            //  searching: true,
            responsive: true
        });
    });

    function incrementar(btn) {
        // let input = btn.closest('.input-group').querySelector('.cantidad');
        // const max = parseInt(input.getAttribute('max'));
        // input.value = parseInt(input.value || 0) + 1;

        let input = btn.closest('.input-group').querySelector('.cantidad');
        let valor = parseInt(input.value) || 0;
        const max = parseInt(input.getAttribute('max'));

        if (valor < max) {
            input.value = valor + 1;
        }

    }

    function decrementar(btn) {
        let input = btn.closest('.input-group').querySelector('.cantidad');
        let valor = parseInt(input.value || 0);
        if (valor > 0) {
            input.value = valor - 1;
        }
    }

    document.addEventListener('input', function (e) {
        if (e.target.classList.contains('cantidad')) {
            let valor = parseInt(e.target.value) || 0;
            let max = parseInt(e.target.getAttribute('max'));
            let min = parseInt(e.target.getAttribute('min')) || 0;

            if (valor > max) e.target.value = max;
            if (valor < min) e.target.value = min;
        }
    });
</script>
