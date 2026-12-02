<dialog class="panel-anulacion subpanel-ishume" id="panelAbonoCompra" aria-labelledby="tituloAbonoCompra">
    <form id="formAbonoCompra" action="<?= htmlspecialchars($urlRegistros) ?>" method="post">
        <header class="cabecera-subpanel mb-3">
            <h2 class="mb-1" id="tituloAbonoCompra">Registrar abono</h2>
            <p class="text-body-secondary mb-0"><?= htmlspecialchars($cabeceraCompra['RazonSocial']) ?></p>
        </header>
        <input type="hidden" name="token" value="<?= htmlspecialchars($tokenAbono) ?>">
        <input type="hidden" name="clave" value="<?= htmlspecialchars($claveAbono) ?>">
        <input type="hidden" name="idCompra" value="<?= htmlspecialchars($cabeceraCompra['idCompra']) ?>">

        <p class="alert alert-light py-2">Saldo pendiente <strong><?= $solesCompra($resumenDetalle['saldo']) ?></strong></p>
        <label for="montoAbonoCompra">Monto del abono (S/)</label>
        <input class="form-control mb-3" id="montoAbonoCompra" name="pago[monto]" type="number" inputmode="decimal"
            min="0.01" max="<?= number_format($resumenDetalle['saldo'], 2, '.', '') ?>" step="0.01" required>

        <label for="medioAbonoCompra">Método de pago</label>
        <select class="form-select mb-3" id="medioAbonoCompra" name="pago[metodo]" required>
            <option value="">Selecciona un método</option>
            <?php foreach ($metodosAbono as $metodo => $etiqueta): ?>
                <option value="<?= htmlspecialchars($metodo) ?>"><?= htmlspecialchars($etiqueta) ?></option>
            <?php endforeach; ?>
        </select>

        <fieldset class="border rounded p-3 mb-3" id="datosYapeAbonoCompra" hidden disabled>
            <legend class="float-none w-auto px-2 fs-6 fw-semibold">Datos de Yape</legend>
            <p class="mb-2">WhatsApp del proveedor <strong><?= htmlspecialchars($numeroYapeAbono ?: 'Sin configurar') ?></strong></p>
            <?php if ($qrYapeAbono): ?>
                <img class="img-fluid mx-auto mb-2" src="<?= htmlspecialchars($qrYapeAbono) ?>" width="150" alt="QR de Yape del proveedor">
            <?php else: ?>
                <p class="text-muted small">QR pendiente de configurar.</p>
            <?php endif; ?>
            <label for="codigoYapeAbonoCompra">Código de seguridad de Yape</label>
            <input class="form-control" id="codigoYapeAbonoCompra" name="pago[seguridad]" type="text"
                inputmode="numeric" pattern="[0-9]{3}" maxlength="3" autocomplete="off" required>
        </fieldset>

        <label class="form-check">
            <input class="form-check-input" type="checkbox" name="pago[confirmado]" value="1" required>
            Confirmo que realicé el pago.
        </label>

        <div class="acciones-anulacion pie-subpanel">
            <button class="btn btn-sm accion-ishume btn-neutro-ishume" type="button" id="cerrarAbonoCompra">Volver</button>
            <button class="btn btn-sm accion-ishume btn-ishume" type="submit">Guardar abono</button>
        </div>
    </form>
</dialog>
<script>
    const panelAbono = document.getElementById('panelAbonoCompra');
    const formularioAbono = document.getElementById('formAbonoCompra');
    const medioAbono = document.getElementById('medioAbonoCompra');
    const datosYapeAbono = document.getElementById('datosYapeAbonoCompra');

    document.getElementById('abrirAbonoCompra').addEventListener('click', function () { panelAbono.showModal(); });
    document.getElementById('cerrarAbonoCompra').addEventListener('click', function () { panelAbono.close(); });

    // Mostrar los datos del proveedor y el código solo para Yape.
    medioAbono.addEventListener('change', function () {
        datosYapeAbono.hidden = medioAbono.value !== 'yape';
        datosYapeAbono.disabled = datosYapeAbono.hidden;
    });
    formularioAbono.addEventListener('submit', function () {
        formularioAbono.querySelector('button[type="submit"]').disabled = true;
    });
</script>
