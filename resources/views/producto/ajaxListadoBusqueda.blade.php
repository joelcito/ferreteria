<style>
    .texto-cortado {
        /* white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 200px;
        display: inline-block;
        text-align: center; */

        display: -webkit-box;
        -webkit-line-clamp: 3;         /* Máximo de líneas a mostrar (puedes ajustar) */
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 250px;              /* Ancho máximo que ocupa la celda */
        word-wrap: break-word;         /* Permitir corte de palabras largas */
        white-space: normal;           /* Permitir salto de línea */
    }
</style>
<div style="overflow-x: auto;">
    <!--begin::Table-->
    <table class="table align-middle table-row-dashed fs-7 gy-5" id="kt_table_busqueda_productos">
        <thead>
            <tr class="text-start text-muted fw-bold fs-8 text-uppercase gs-0">
                <th>Sucursal</th>
                <th>Categoria</th>
                <th>Código</th>
                <th>Descripción</th>
                <th>Unidad</th>
                <th>Stock</th>
            </tr>
        </thead>
        <tbody class="text-gray-600 fw-semibold">
            @forelse ( $movimientos as $mov)
                <tr>
                    <td>{{ $mov->sucursal }}</td>
                    <td>{{ $mov->categoria }}</td>
                    <td>{{ $mov->codigo }}</td>
                    <td>{{ $mov->producto }}</td>
                    <td>{{ $mov->unidad }}</td>
                    <td>{{ $mov->cantidad }}</td>
                </tr>
            @empty
                <h4 class="text-danger">No hay datos</h4>
            @endforelse
        </tbody>
    </table>
    <!--end::Table-->
</div>

<script>
    $(document).ready(function() {
        //$.fn.dataTable.ext.errMode = 'throw';
        $.fn.dataTable.ext.errMode = 'none';

        $('#kt_table_busqueda_productos').DataTable({
            lengthMenu: [10, 25, 50, 100], // Opciones de longitud de página
            dom: '<"dt-head row"<"col-md-6"l><"col-md-6"f>><"clear">t<"dt-footer row"<"col-md-5"i><"col-md-7"p>>', // Use dom for basic layout
            language: {
            paginate: {
                first : 'Primero',
                last : 'Último',
                next : 'Siguiente',
                previous: 'Anterior'
            },
            search : 'Buscar:',
            lengthMenu: 'Mostrar _MENU_ registros por página',
            info : 'Mostrando _START_ a _END_ de _TOTAL_ registros',
            emptyTable: 'No hay datos disponibles'
            },
            order:[],
            //  searching: true,
            responsive: true
        });


    });
</script>
