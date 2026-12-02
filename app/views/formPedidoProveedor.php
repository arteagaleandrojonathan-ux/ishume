<form id="formPedidoProveedor" action="index.php?opcion=pdfPedidoProveedor" method="post" hidden>
    <input type="hidden" name="token" value="<?= $esc($_SESSION['token_gestion_catalogo']) ?>">
    <?php if (!empty($lote)): ?>
        <input type="hidden" name="lote" value="<?= $esc($lote) ?>">
    <?php endif; ?>
    <?php if (!empty($solicitudPagoNormal)): ?>
        <input type="hidden" name="compraNormal" value="<?= (int)$solicitudPagoNormal ?>">
    <?php endif; ?>
    <?php foreach ($idsPedidoProveedor as $idPedido): ?>
        <input type="hidden" name="solicitudes[]" value="<?= (int)$idPedido ?>">
    <?php endforeach; ?>
</form>
