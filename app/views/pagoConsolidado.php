<dialog id="panelPagoConsolidado" class="panel-anulacion subpanel-ishume" aria-labelledby="tituloPagoConsolidado">
    <form id="formPagoConsolidado" method="post" action="index.php?opcion=compraConsolidada">
        <header class="cabecera-subpanel mb-3">
            <h2 id="tituloPagoConsolidado" class="mb-1">Pago al proveedor</h2>
            <p id="proveedorPagoConsolidado" class="text-muted mb-0"></p>
        </header>
        <div data-contexto-pago></div>
        <input type="hidden" name="estado" value="REGISTRAR_PAGO_PROVEEDOR">
        <input type="hidden" name="proveedor">
        <input type="hidden" name="revision">

        <!-- Primero se ingresan los totales que cotizó el proveedor. -->
        <fieldset class="mb-3" id="cotizacionAnuarios" hidden disabled>
            <div class="fila-importe-proveedor">
                <label for="totalCotizadoAnuarios">Total cotizado de anuarios (S/)</label>
                <input id="totalCotizadoAnuarios" name="pago[anuarios]" class="form-control" type="number" inputmode="decimal"
                    min="0.01" max="99999999.99" step="0.01" required>
            </div>
        </fieldset>
        <fieldset class="mb-3" id="cotizacionCuadros" hidden disabled>
            <div class="fila-importe-proveedor">
                <label for="totalCotizadoCuadros">Total cotizado de cuadros (S/)</label>
                <input id="totalCotizadoCuadros" name="pago[cuadros]" class="form-control" type="number" inputmode="decimal"
                    min="0.01" max="99999999.99" step="0.01" required>
            </div>
        </fieldset>
        <p id="errorCotizacionConsolidada" class="text-danger small mb-3" role="status" hidden></p>

        <!-- El formulario de pago se habilita cuando la cotización está completa. -->
        <fieldset id="registroPagoConsolidado" class="border-top pt-3" hidden disabled>
            <label for="medioPagoConsolidado">Método de pago</label>
            <select id="medioPagoConsolidado" name="pago[metodo]" class="form-select mb-3" required>
                <option value="">Selecciona un método</option>
                <option value="yape">Yape</option>
                <option value="transferencia">Transferencia bancaria</option>
                <option value="efectivo">Efectivo</option>
            </select>

            <fieldset class="mb-3" id="pagoAnuariosConsolidado" hidden disabled>
                <div class="fila-importe-proveedor">
                    <label for="abonoCotizadoAnuarios">Abono de anuarios (S/)</label>
                    <input id="abonoCotizadoAnuarios" name="pago[abono]" class="form-control" type="number" inputmode="decimal"
                        min="0" max="99999999.99" step="0.01" aria-describedby="errorPagoConsolidado" required>
                </div>
                <p id="errorPagoConsolidado" class="text-danger small mt-2 mb-0" role="status" hidden></p>
                <div id="motivoAnuariosSinAbono" class="mt-2" hidden>
                    <label for="motivoCotizadoAnuarios">Motivo para dejar los anuarios sin abono</label>
                    <input id="motivoCotizadoAnuarios" name="pago[motivo]" class="form-control" maxlength="255" disabled>
                </div>
            </fieldset>
            <fieldset class="mb-3" id="pagoCuadrosConsolidado" hidden disabled>
                <div class="fila-importe-proveedor">
                    <label for="importePagoCuadrosConsolidado">Pago de cuadros (S/)</label>
                    <input id="importePagoCuadrosConsolidado" class="form-control bg-light" type="text"
                        aria-describedby="ayudaPagoCuadrosConsolidado" readonly>
                </div>
                <small id="ayudaPagoCuadrosConsolidado" class="d-block text-muted mt-1">Los cuadros se pagan completos.</small>
            </fieldset>

            <div class="alert alert-light py-2" id="saldoPagoConsolidado" role="status">
                <div class="d-flex justify-content-between gap-2"><span>Total cotizado</span><strong data-total-cotizado>S/ 0.00</strong></div>
                <div class="d-flex justify-content-between gap-2"><span>A pagar ahora</span><strong data-pago-cotizado>S/ 0.00</strong></div>
                <div id="filaSaldoConsolidado" hidden>
                    <div class="d-flex justify-content-between gap-2"><span>Saldo pendiente</span><strong data-saldo-cotizado>S/ 0.00</strong></div>
                </div>
            </div>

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
        </fieldset>
        <div class="acciones-anulacion pie-subpanel">
            <button class="btn btn-sm accion-ishume btn-neutro-ishume" type="button" data-cerrar-pago>Volver</button>
            <button class="btn btn-sm accion-ishume btn-ishume" type="submit" hidden disabled>Registrar pago</button>
        </div>
    </form>
</dialog>
