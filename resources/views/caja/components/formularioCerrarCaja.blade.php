<div class="modal-content">
    <div class="modal-header bg-light-info" id="kt_modal_add_user_header">
        <h3 class="fw-bold">FORMULARIO DE CIERRE DE CAJA</h3>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <div class="modal-body scroll-y">
        <form id="formularioCerrarCaja">
            <input type="hidden" name="id" id="id">
            <div class="row">
                <div class="col-md-12">
                    <div class="fv-row mb-7">
                        <label class="required fw-semibold fs-6 mb-2">usuario</label>
                        <input type="text" class="form-control form-control-sm" id="nombre_cierre" name="nombre_cierre" value="{{ $usuario->name }}" readonly>
                        <input type="hidden" id="usuario_id_cierre" name="usuario_id_cierre" value="{{ $usuario->id }}">
                        <input type="hidden" id="caja_id_cierre" name="caja_id_cierre" value="{{ $cajaAbierta != null ?$cajaAbierta->id : 0  }}">
                    </div>
                </div>
            </div>
            <div id="estado-resumen-cierre" role="status"></div>
            <div id="resumen-cierre" class="d-none">
                <table class="table table-sm table-row-bordered">
                    <thead><tr><th>Medio de pago</th><th class="text-end">Ingresos</th><th class="text-end">Salidas</th></tr></thead>
                    <tbody>
                        <tr data-medio-cierre="EFECTIVO"><th scope="row">Efectivo</th><td class="text-end"></td><td class="text-end"></td></tr>
                        <tr data-medio-cierre="QR"><th scope="row">QR</th><td class="text-end"></td><td class="text-end"></td></tr>
                        <tr data-medio-cierre="TRANSFERENCIA"><th scope="row">Transferencia</th><td class="text-end"></td><td class="text-end"></td></tr>
                        <tr data-medio-cierre="TARJETA"><th scope="row">Tarjeta</th><td class="text-end"></td><td class="text-end"></td></tr>
                    </tbody>
                </table>
                <div class="alert alert-light-primary d-flex flex-wrap justify-content-between gap-2">
                    <span>Fondo de apertura <strong id="fondo-cierre"></strong></span>
                    <span>Efectivo esperado <strong id="efectivo-esperado-cierre"></strong></span>
                </div>
            </div>
            <h4 class="mt-4">Conteo de efectivo por corte</h4>
            <div class="row g-2 mt-3">
                @foreach (\App\Models\Caja::CORTES as $corte)
                    <label class="col-4">Bs {{ number_format($corte / 100, 2) }}
                        <input type="number" class="form-control form-control-sm corte-arqueo" data-corte="{{ $corte }}"
                            name="cortes[{{ $corte }}]" min="0" step="1" value="0">
                    </label>
                @endforeach
            </div>
            <div class="row mt-3">
                <div class="col-md-4">
                    <div class="fv-row mb-7">
                        <label class="required fw-semibold fs-6 mb-2">Efectivo contado</label>
                        <input type="number" class="form-control form-control-sm" id="monto_cierre" min="0" step="0.01" value="0" readonly>
                        <div id="diferencia-cierre" class="form-text" aria-live="polite"></div>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="fv-row mb-7">
                        <label class="required fw-semibold fs-6 mb-2">Descripcion Cerrar</label>
                        <input type="text" class="form-control form-control-sm" id="descripcion_cierre" name="descripcion_cierre" required>
                    </div>
                </div>
            </div>
        </form>
    </div>
    <div class="modal-footer">
        <div class="row">
            <div class="col-md-12">
                <button class="btn btn-sm w-100 btn-success" id="boton_cerrar_caja" onclick="guardarCerrarCaja()">Guardar</button>
            </div>
        </div>
    </div>
    <!--end::Modal body-->
</div>
