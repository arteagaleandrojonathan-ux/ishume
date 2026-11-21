<?php $esVenta = $vista === 'ventas'; ?>
<dialog id="panel-anulacion" class="panel-anulacion subpanel-ishume" aria-labelledby="titulo-anulacion">
    <form method="post" action="index.php?opcion=<?= $esVenta ? 'anularVentas' : 'cancelarContratoSinVenta' ?>">
        <header class="cabecera-subpanel mb-3">
            <h2 id="titulo-anulacion"><?= $esVenta ? 'Anular venta' : 'Cancelar contrato' ?></h2>
            <p class="mb-0">Registro <strong id="codigo-anulacion"></strong></p>
        </header>
        <input type="hidden" name="<?= $esVenta ? 'idVenta' : 'idContrato' ?>" id="registro-anulacion">
        <?php if (!$esVenta && ($verEventos ?? false)): ?>
            <input type="hidden" name="tipoListado" value="evento">
        <?php endif; ?>

        <?php if ($esVenta): ?>
            <p>El contrato también se cancelará y los pagos quedarán en el historial.</p>
            <label for="motivo-anulacion">Motivo de la anulación</label>
            <textarea class="form-control" id="motivo-anulacion" name="motivo" rows="3" maxlength="255" required autofocus></textarea>
        <?php else: ?>
            <p>El contrato pasará a «Cancelados».</p>
        <?php endif; ?>

        <div class="acciones-anulacion pie-subpanel">
            <button type="button" id="cerrar-anulacion" class="btn btn-sm accion-ishume btn-neutro-ishume accion-volver" <?= $esVenta ? '' : 'autofocus' ?>><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <span>Volver</span></button>
            <button type="submit" class="confirmar-anulacion btn btn-sm accion-ishume btn-outline-danger"><?= $esVenta ? 'Anular venta' : 'Cancelar contrato' ?></button>
        </div>
    </form>
</dialog>

<script>
    const panelAnulacion = document.getElementById('panel-anulacion');
    const motivoAnulacion = document.getElementById('motivo-anulacion');

    document.querySelectorAll('[data-anular-registro]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            panelAnulacion.querySelector('form').reset();
            const codigo = boton.dataset.anularRegistro;
            document.getElementById('registro-anulacion').value = codigo;
            document.getElementById('codigo-anulacion').textContent = codigo;
            panelAnulacion.showModal();
        });
    });

    document.getElementById('cerrar-anulacion').addEventListener('click', function () {
        panelAnulacion.close();
    });

    if (motivoAnulacion) {
        panelAnulacion.querySelector('form').addEventListener('submit', function (evento) {
            if (motivoAnulacion.value.trim() === '') {
                evento.preventDefault();
                motivoAnulacion.value = '';
                motivoAnulacion.reportValidity();
            }
        });
    }
</script>
