<dialog id="panelPagoConsolidado" class="panel-anulacion subpanel-ishume" aria-labelledby="tituloPagoConsolidado">
    <form id="formPagoConsolidado" method="post" action="<?= $url ?>">
        <header class="cabecera-subpanel mb-3">
            <h2 id="tituloPagoConsolidado" class="mb-1">Pago al proveedor</h2>
            <p id="proveedorPagoConsolidado" class="text-muted mb-0"></p>
        </header>
        <div data-contexto-pago></div>
        <input type="hidden" name="estado" value="REGISTRAR_PAGO_PROVEEDOR">
        <input type="hidden" name="proveedor">
        <input type="hidden" name="revision">

        <label for="medioPagoConsolidado">Método de pago</label>
        <select id="medioPagoConsolidado" name="pago[metodo]" class="form-select mb-3" required>
            <option value="">Selecciona un método</option>
            <option value="yape">Yape</option>
            <option value="transferencia">Transferencia bancaria</option>
            <option value="efectivo">Efectivo</option>
        </select>
        <div class="row g-2 mb-3">
            <div class="col-12 col-sm-6">
                <label for="totalCotizadoConsolidado">Total cotizado (S/)</label>
                <input id="totalCotizadoConsolidado" name="pago[total]" class="form-control" type="number" inputmode="decimal"
                    min="0.01" max="99999999.99" step="0.01" required>
            </div>
            <div class="col-12 col-sm-6">
                <label for="montoPagoConsolidado">Pagado ahora (S/)</label>
                <input id="montoPagoConsolidado" name="pago[pagado]" class="form-control" type="number" inputmode="decimal"
                    min="0.01" max="99999999.99" step="0.01" aria-describedby="saldoPagoConsolidado errorPagoConsolidado" required>
            </div>
        </div>
        <p id="saldoPagoConsolidado" class="alert alert-light py-2" role="status" hidden></p>
        <p id="errorPagoConsolidado" class="text-danger" role="status" hidden></p>

        <fieldset id="datosYapeConsolidado" class="border rounded p-3 mb-3" hidden disabled>
            <legend class="float-none w-auto px-2 fs-6 fw-semibold">Datos de Yape</legend>
            <p class="mb-2">Número del proveedor <strong id="numeroYapeConsolidado"></strong></p>
            <img id="qrYapeConsolidado" class="img-fluid mx-auto mb-2" width="150" alt="QR de Yape del proveedor" hidden>
            <p id="espacioQrConsolidado" class="text-muted small mb-3">QR pendiente de configurar.</p>
            <label for="codigoYapeConsolidado">Código de seguridad</label>
            <input id="codigoYapeConsolidado" name="pago[seguridad]" class="form-control" type="text" inputmode="numeric"
                pattern="[0-9]{3}" maxlength="3" placeholder="3 dígitos" autocomplete="off" required>
        </fieldset>
        <label class="form-check">
            <input class="form-check-input" type="checkbox" name="pago[confirmado]" value="1" required>
            Confirmo que realicé este pago.
        </label>
        <div class="acciones-anulacion pie-subpanel">
            <button class="btn btn-sm accion-ishume btn-neutro-ishume" type="button" data-cerrar-pago>Volver</button>
            <button class="btn btn-sm accion-ishume btn-ishume" type="submit">Registrar pago</button>
        </div>
    </form>
</dialog>
