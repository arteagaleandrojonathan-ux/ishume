<?php if ($errorPedidoProveedor !== ''): ?>
    <p class="whatsapp-pendiente"><?= $esc($errorPedidoProveedor) ?></p>
<?php else: ?>
    <div class="acciones-pedido-proveedor">
        <button class="btn btn-sm accion-ishume btn-neutro-ishume" type="submit" form="formPedidoProveedor"
            name="proveedor" value="<?= $esc($idPedidoProveedor) ?>">Descargar PDF</button>
        <?php if ($enlacePedidoProveedor !== ''): ?>
            <a class="btn btn-sm accion-ishume btn-ishume" href="<?= $esc($enlacePedidoProveedor) ?>"
                target="_blank" rel="noopener noreferrer" <?= !empty($pagoProveedor) ? 'data-abrir-whatsapp-consolidado' : '' ?>>Abrir WhatsApp</a>
        <?php else: ?>
            <small class="whatsapp-pendiente">WhatsApp sin configurar</small>
        <?php endif; ?>
        <?php if (!empty($pagoProveedor)): ?>
            <button class="btn btn-sm accion-ishume btn-neutro-ishume" type="button" data-pagar-proveedor
                <?= $pagoProveedor['abierto'] && $enlacePedidoProveedor !== '' ? '' : 'disabled' ?>>Pagar</button>
        <?php endif; ?>
    </div>
    <?php if (!empty($pagoProveedor)): ?>
        <small data-estado-whatsapp class="text-muted" role="status"><?= $pagoProveedor['abierto'] && $enlacePedidoProveedor !== ''
            ? 'WhatsApp abierto. Registra el pago cuando tengas la cotización.' : 'Abre WhatsApp para habilitar el pago.' ?></small>
    <?php endif; ?>
<?php endif; ?>
