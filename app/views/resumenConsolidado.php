<?php $esc = static fn($valor) => htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8'); ?>

<section class="tarjeta-solicitud" aria-labelledby="tituloResumenConsolidado">
    <div class="cabecera-pedido">
        <h2 id="tituloResumenConsolidado"><?= $lote ? 'Proveedores pendientes' : 'Resumen por proveedor' ?></h2>
        <?php if (!$lote): ?>
            <p class="codigo-pedido" role="status"><?= count($ids) ?> <?= count($ids) === 1 ? 'contrato seleccionado' : 'contratos seleccionados' ?></p>
        <?php endif; ?>
    </div>

    <?php if ($resumen['error'] !== ''): ?>
        <div class="alert alert-warning py-2" role="alert"><?= $esc($resumen['error']) ?></div>
    <?php endif; ?>
    <?php if (!$lote && count($ids) < 2): ?>
        <p>Selecciona al menos dos contratos para registrar una compra consolidada.</p>
    <?php endif; ?>
    <?php if ($resumen['grupos']): ?>
        <p>Descarga el PDF y adjúntalo en WhatsApp. Registra el pago cuando el proveedor confirme su cotización.</p>
        <?php $idsPedidoProveedor = $ids; require __DIR__ . '/formPedidoProveedor.php'; ?>
    <?php endif; ?>

    <?php foreach ($resumen['grupos'] as $idProveedor => $productos): ?>
        <?php
        $proveedor = $proveedores[$idProveedor] ?? 'Sin proveedor';
        $unidades = array_sum(array_column($productos, 'cantidad'));
        $idPedidoProveedor = $idProveedor;
        $errorPedidoProveedor = $resumen['erroresPedido'][$idProveedor] ?? '';
        $datos = $datosPagoProveedor[$idProveedor];
        $enlacePedidoProveedor = $datos['enlace'];
        $pagoProveedor = ($lote || count($ids) >= 2) && $resumen['error'] === '' ? $datos : [];
        ?>
        <section class="grupo-consolidado" data-bloque-proveedor="<?= $esc($idProveedor) ?>" data-nombre="<?= $esc($proveedor) ?>"
            data-revision="<?= $esc($datos['revision']) ?>" data-telefono="<?= $esc($datos['telefono']) ?>" data-qr="<?= $esc($datos['qr']) ?>"
            data-cuadros="<?= (int)$datos['cuadros'] ?>" data-anuarios="<?= (int)$datos['anuarios'] ?>">
            <div class="cabecera-pedido">
                <h3><?= $esc($proveedor) ?></h3>
                <strong><?= $unidades ?> <?= $unidades === 1 ? 'unidad' : 'unidades' ?></strong>
            </div>
            <div class="tabla-solicitudes-scroll">
                <table aria-label="<?= $esc($proveedor) ?>">
                    <thead><tr><th>Modelo</th><th>Unid.</th></tr></thead>
                    <tbody>
                    <?php foreach ($productos as $producto): ?>
                        <tr>
                            <td data-etiqueta="Modelo"><?= $esc($producto['nombre']) ?></td>
                            <td data-etiqueta="Unid."><?= (int)$producto['cantidad'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php require __DIR__ . '/accionesPedidoProveedor.php'; ?>
        </section>
    <?php endforeach; ?>
</section>
