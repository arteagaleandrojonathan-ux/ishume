<div class="fichas-mensajes-proveedores">
<?php foreach ($mensajes as $mensaje): ?>
    <?php $pagoProveedor = $mensaje['pagoProveedor'] ?? []; ?>
    <article class="ficha-mensaje-proveedor"
        <?php if ($pagoProveedor): ?>
            data-bloque-proveedor="<?= $esc($mensaje['idProveedor']) ?>" data-nombre="<?= $esc($mensaje['nombreProveedor']) ?>"
            data-revision="<?= $esc($pagoProveedor['revision']) ?>" data-telefono="<?= $esc($pagoProveedor['telefono']) ?>"
            data-qr="<?= $esc($pagoProveedor['qr']) ?>" data-cuadros="<?= (int)$pagoProveedor['cuadros'] ?>"
            data-anuarios="<?= (int)$pagoProveedor['anuarios'] ?>"
        <?php endif; ?>>
        <div>
            <h4><?= $esc($mensaje['nombreProveedor']) ?></h4>
            <?php if (isset($mensaje['compra'])): ?>
                <p><?= $esc($mensaje['compra']) ?></p>
            <?php endif; ?>
        </div>
        <?php if ($mensaje['estado'] === 'pedido'): ?>
            <?php
            $idPedidoProveedor = $mensaje['idProveedor'];
            $errorPedidoProveedor = $mensaje['errorPedido'];
            $enlacePedidoProveedor = $mensaje['enlacePedido'];
            require __DIR__ . '/accionesPedidoProveedor.php';
            ?>
        <?php elseif ($mensaje['estado'] === 'enviado'): ?>
            <span class="badge text-bg-success">Envío confirmado</span>
        <?php elseif ($mensaje['enlace']): ?>
            <details class="editor-mensaje-proveedor">
                <summary aria-label="Editar mensaje para <?= $esc($mensaje['nombreProveedor']) ?>"
                    title="Editar mensaje"><i class="fa-solid fa-pencil" aria-hidden="true"></i></summary>
                <textarea rows="6" data-texto-whatsapp
                    aria-label="Mensaje para <?= $esc($mensaje['nombreProveedor']) ?>"><?= $esc($mensaje['texto']) ?></textarea>
            </details>
            <a class="btn btn-sm accion-ishume btn-ishume" data-enlace-whatsapp
                href="<?= $esc($mensaje['enlace']) ?>" target="_blank" rel="noopener noreferrer">Enviar por WhatsApp</a>
            <form method="post" action="<?= $url ?>">
                <input type="hidden" name="token" value="<?= $esc($_SESSION['token_gestion_catalogo']) ?>">
                <input type="hidden" name="idSolicitud" value="<?= (int)($mensaje['idSolicitud'] ?? $idSeleccionado) ?>">
                <?php if (!empty($lote)): ?>
                    <input type="hidden" name="lote" value="<?= $esc($lote) ?>">
                <?php endif; ?>
                <input type="hidden" name="idCompra" value="<?= $esc($mensaje['compra']) ?>">
                <button class="btn btn-sm accion-ishume btn-neutro-ishume" name="estado" value="CONFIRMAR_ENVIO">Marcar como enviado</button>
            </form>
        <?php else: ?>
            <button type="button" class="btn btn-sm accion-ishume btn-neutro-ishume" disabled>Enviar por WhatsApp</button>
            <p class="whatsapp-pendiente">WhatsApp sin configurar</p>
        <?php endif; ?>
    </article>
<?php endforeach; ?>
</div>
