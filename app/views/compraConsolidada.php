<?php $esc = static fn($valor) => htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8'); ?>

<section class="solicitudes-catalogo">
    <header class="encabezado-solicitudes">
        <h1><?= $lote ? 'Compra consolidada ' . $esc($lote) : 'Falta pedir' ?></h1>
    </header>

    <nav class="nav nav-pills flex-wrap gap-2 mb-3 pestanas-solicitudes" aria-label="Tipo de compra">
        <a class="nav-link" href="index.php?opcion=productosPorComprar&amp;estado=pendientes">Compra normal</a>
        <a class="nav-link active" href="<?= $url ?>" aria-current="page">Compra consolidada</a>
    </nav>

    <?php if ($errorCompra): ?>
        <div class="alert alert-danger py-2" role="alert"><?= $esc($errorCompra) ?></div>
    <?php endif; ?>
    <?php if ($avisoCompra): ?>
        <div class="alert alert-success py-2" role="status"><?= $esc($avisoCompra) ?></div>
    <?php endif; ?>

    <?php if ($lote): ?>
        <?php if ($resumen['grupos'] || $resumen['error']): ?>
            <?php require __DIR__ . '/resumenConsolidado.php'; ?>
        <?php endif; ?>
        <?php if ($mensajes): ?>
            <section class="tarjeta-solicitud mt-3">
                <h2>Mensajes a proveedores</h2>
                <p>Abre el mensaje de cada proveedor y marca su envío al volver.</p>
                <?php require __DIR__ . '/avisosProveedores.php'; ?>
            </section>
        <?php endif; ?>
        <?php if ($pagados): ?>
            <section class="tarjeta-solicitud mt-3">
                <h2>Compras registradas</h2>
                <div class="fichas-mensajes-proveedores">
                    <?php foreach ($pagados as $pago): ?>
                        <article class="ficha-mensaje-proveedor">
                            <div>
                                <h4><?= $esc($pago['nombreProveedor']) ?></h4>
                                <p>Pago inicial S/ <?= number_format($pago['pagado'] / 100, 2) ?> de S/ <?= number_format($pago['total'] / 100, 2) ?></p>
                            </div>
                            <a class="btn btn-sm accion-ishume btn-neutro-ishume"
                                href="index.php?opcion=registrosCompra&amp;detalle=<?= urlencode($pago['compra']) ?>"><?= $esc($pago['compra']) ?></a>
                        </article>
                    <?php endforeach; ?>
                </div>
                <?php if (!$resumen['grupos'] && !$mensajes): ?>
                    <a class="btn btn-sm accion-ishume btn-neutro-ishume mt-3" href="index.php?opcion=productosPorComprar&amp;estado=realizados">Ver pedidos realizados</a>
                <?php endif; ?>
            </section>
        <?php elseif (!$mensajes && !$resumen['grupos'] && !$resumen['error']): ?>
            <p>No se encontró esta compra consolidada.</p>
        <?php endif; ?>
    <?php else: ?>
        <div class="mesa-solicitudes">
            <aside id="selectorConsolidado" class="tarjeta-solicitud">
                <h2>Contratos listos</h2>
                <p>Selecciona los contratos que quieres pedir juntos.</p>
                <div class="lista-pedidos opciones-consolidado">
                    <?php foreach ($disponibles as $pedido): ?>
                        <?php $solicitud = (int)$pedido['idSolicitud']; ?>
                        <label class="opcion-consolidado">
                            <input type="checkbox" value="<?= $solicitud ?>" <?= in_array($solicitud, $ids, true) ? 'checked' : '' ?>>
                            <span>
                                <strong><?= $esc($pedido['Colegio'] ?: 'Institución') ?></strong>
                                <small><?= $esc($pedido['idContrato']) ?> · <?= $esc($pedido['Representante']) ?></small>
                                <small><?= $pedido['EsAdicional'] ? 'Pedido adicional' : 'Pedido original' ?><?= $pedido['adicionales'] ? ' · +' . (int)$pedido['adicionales'] . ' adicionales' : '' ?></small>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if (!$disponibles): ?>
                    <p>No hay contratos disponibles. Cada venta debe tener al menos el 50 % pagado.</p>
                <?php endif; ?>
            </aside>

            <div id="resumenConsolidado" class="detalle-solicitudes" data-url="<?= $url ?>">
                <?php require __DIR__ . '/resumenConsolidado.php'; ?>
            </div>
        </div>
    <?php endif; ?>
    <?php require __DIR__ . '/pagoConsolidado.php'; ?>
</section>
