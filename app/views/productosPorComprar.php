<?php
$esc = static fn($valor) => htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
$soles = static fn($monto) => 'S/ ' . number_format((float)$monto, 2);
$codigo = static fn($id) => 'COT-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT);
$url = 'index.php?opcion=productosPorComprar';
?>
<section class="solicitudes-catalogo">
    <header class="encabezado-solicitudes">
        <h1>Solicitudes de catálogo</h1>
        <a class="btn btn-sm accion-ishume btn-neutro-ishume" href="index.php?opcion=compra">Compra manual</a>
    </header>

    <nav class="nav nav-pills flex-wrap gap-2 mb-3 pestanas-solicitudes" aria-label="Estado del pedido">
        <?php foreach ($etiquetasPestanas as $clave => $etiqueta): ?>
            <a class="nav-link<?= $clave === $pestana ? ' active' : '' ?>"
                href="<?= $url ?>&amp;estado=<?= $esc($clave) ?>" <?= $clave === $pestana ? 'aria-current="page"' : '' ?>>
                <?= $esc($etiqueta) ?> <span class="badge rounded-pill text-bg-light"><?= count($gruposSolicitudes[$clave]) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($errorCompra): ?>
        <div class="alert alert-danger py-2" role="alert"><?= $esc($errorCompra) ?></div>
    <?php endif; ?>
    <?php if ($avisoCompra): ?>
        <div class="alert alert-success py-2" role="status">
            <i class="fa-solid fa-circle-check me-1" aria-hidden="true"></i><?= $esc($avisoCompra) ?>
        </div>
    <?php endif; ?>

    <div class="mesa-solicitudes">
        <!-- Selección de la solicitud del cliente. -->
        <aside class="tarjeta-solicitud">
            <h2>Bandeja</h2>
            <?php if (!$solicitudes): ?><p>No hay pedidos en esta pestaña.</p><?php endif; ?>
            <nav class="lista-pedidos" aria-label="Solicitudes">
                <?php foreach ($solicitudes as $id => $solicitud): ?>
                    <a href="<?= $url ?>&amp;estado=<?= $esc($pestana) ?>&amp;solicitud=<?= (int)$id ?>" <?= $idSeleccionado === (int)$id ? 'aria-current="page"' : '' ?>>
                        <strong><?= $esc($solicitud['Colegio']) ?></strong>
                        <span><?= $esc($solicitud['Nombre']) ?></span>
                        <small class="meta-bandeja">
                            <span><?= $esc($codigo($id)) ?></span>
                        </small>
                    </a>
                <?php endforeach; ?>
            </nav>
        </aside>

        <!-- Pedido original y preparación de la compra. -->
        <?php if ($seleccionada): ?>
            <?php
            $idsCompra = $comprasPorSolicitud[$idSeleccionado] ?? [];
            $editable = !$idsCompra && $seleccionada['Estado'] !== 'DESCARTADA';
            $totalPedido = 0;
            $faltanProveedores = false;
            ?>
            <section class="tarjeta-solicitud">
                <header class="cabecera-pedido">
                    <h2><?= $esc($seleccionada['Colegio']) ?></h2>
                    <span class="codigo-pedido" aria-label="Código de solicitud"><?= $esc($codigo($idSeleccionado)) ?></span>
                </header>
                <p class="datos-pedido">
                    <span><strong>Nombre:</strong> <?= $esc($seleccionada['Nombre']) ?></span>
                    <span><strong>Grado y sección:</strong> <?= $esc($seleccionada['GradoSeccion'] ?: '—') ?></span>
                </p>

                <form id="formComprarSolicitud" method="post" action="<?= $url ?>">
                    <input type="hidden" name="token" value="<?= $esc($_SESSION['token_gestion_catalogo']) ?>">
                    <input type="hidden" name="idSolicitud" value="<?= $idSeleccionado ?>">

                    <div class="preparacion-solicitud<?= $editable ? ' con-pago' : '' ?>">
                        <div class="detalle-pedido-solicitud">
                            <div class="tabla-solicitudes-scroll">
                                <table aria-label="Productos solicitados">
                                    <thead>
                                        <tr>
                                            <th>Producto</th><th>Proveedor</th><th>Unid.</th>
                                            <th class="importe-solicitud">Costo unit.</th>
                                            <th class="importe-solicitud">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($seleccionada['productos'] as $producto): ?>
                                            <?php
                                            $subtotal = (float)$producto['Precio'] * (int)$producto['Cantidad'];
                                            $totalPedido += $subtotal;
                                            $idProveedor = $producto['idProveedor'] ?? '';
                                            $nombreProveedor = $nombresProveedores[$idProveedor] ?? '';
                                            $proveedorPendiente = $nombreProveedor === '' && !$idsCompra;
                                            $faltanProveedores = $faltanProveedores || $proveedorPendiente;
                                            ?>
                                            <tr data-proveedor="<?= $esc($nombreProveedor !== '' ? $idProveedor : '') ?>"
                                                data-subtotal="<?= (int)round($subtotal * 100) ?>"
                                                data-anuario="<?= (int)($producto['idCategoria'] === 'CAT-001') ?>">
                                                <td>
                                                    <strong><?= $esc($producto['NombreProducto']) ?></strong>
                                                    <small><?= $esc($producto['idModelo']) ?></small>
                                                </td>
                                                <td data-nombre-proveedor data-etiqueta="Proveedor">
                                                    <?php if ($proveedorPendiente): ?>
                                                        <span class="badge text-bg-warning">Sin asignar</span>
                                                    <?php else: ?>
                                                        <?= $esc($nombreProveedor ?: $idProveedor) ?>
                                                    <?php endif; ?>
                                                </td>
                                                <td data-etiqueta="Unid."><?= (int)$producto['Cantidad'] ?></td>
                                                <td class="importe-solicitud" data-etiqueta="Costo unit."><?= $soles($producto['Precio']) ?></td>
                                                <td class="importe-solicitud" data-etiqueta="Subtotal"><?= $soles($subtotal) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <p class="total-solicitud">Total del pedido <strong><?= $soles($totalPedido) ?></strong></p>
                        </div>

                        <?php if ($editable): ?>
                            <section class="pago-pedido-solicitud">
                                <h3>Pago por proveedor</h3>
                                <?php if ($faltanProveedores): ?>
                                    <div class="alert alert-warning py-2">Asigna en la base de datos el proveedor de los modelos marcados como «Sin asignar» para registrar la compra.</div>
                                <?php else: ?>
                                    <p><?= $totalPedido > 0 ? 'Confirma el pago de cada proveedor antes de registrar.' : 'El pedido se registrará sin pago.' ?></p>
                                    <div id="pagosSolicitud"></div>
                                    <button class="btn btn-sm accion-ishume btn-ishume" id="registrarSolicitud" name="estado" value="REGISTRAR" disabled>Registrar compras</button>
                                <?php endif; ?>
                            </section>
                        <?php endif; ?>
                    </div>

                    <?php if ($editable): ?>
                        <div class="acciones-revision-solicitud">
                            <button class="btn btn-sm accion-ishume btn-outline-danger" name="estado" value="DESCARTADA" formnovalidate>Cancelar pedido</button>
                        </div>
                    <?php endif; ?>
                </form>

                <?php if ($idsCompra): ?>
                    <div class="alert alert-success py-2" role="status">Compras registradas
                        <?php foreach ($idsCompra as $compra): ?>
                            <a class="alert-link" href="index.php?opcion=registrosCompra&amp;detalle=<?= urlencode($compra) ?>"><?= $esc($compra) ?></a>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($seleccionada['idContrato']): ?>
                        <a class="btn btn-sm accion-ishume btn-neutro-ishume mb-2"
                            href="index.php?opcion=verContrato&amp;idContrato=<?= urlencode($seleccionada['idContrato']) ?>">Ver contrato</a>
                    <?php else: ?>
                        <a class="btn btn-sm accion-ishume btn-ishume mb-2"
                            href="index.php?opcion=nuevoContrato&amp;solicitud=<?= $idSeleccionado ?>">Registrar contrato</a>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($mensajes): ?>
                    <section class="mensajes-proveedores" aria-labelledby="titulo-mensajes-proveedores">
                        <h3 id="titulo-mensajes-proveedores">Mensajes a proveedores</h3>
                        <div class="fichas-mensajes-proveedores">
                        <?php foreach ($mensajes as $mensaje): ?>
                            <article class="ficha-mensaje-proveedor">
                                <div>
                                    <h4><?= $esc($mensaje['nombreProveedor']) ?></h4>
                                    <p><?= $esc($mensaje['compra']) ?></p>
                                </div>
                                <details class="editor-mensaje-proveedor">
                                    <summary aria-label="Editar mensaje para <?= $esc($mensaje['nombreProveedor']) ?>"
                                        title="Editar mensaje"><i class="fa-solid fa-pencil" aria-hidden="true"></i></summary>
                                    <textarea rows="6" data-texto-whatsapp
                                        aria-label="Mensaje para <?= $esc($mensaje['nombreProveedor']) ?>"><?= $esc($mensaje['texto']) ?></textarea>
                                </details>
                                <?php if ($mensaje['enlace']): ?>
                                    <a class="btn btn-sm accion-ishume btn-ishume" data-enlace-whatsapp
                                        href="<?= $esc($mensaje['enlace']) ?>" target="_blank" rel="noopener noreferrer">Enviar por WhatsApp</a>
                                <?php else: ?>
                                    <p class="whatsapp-pendiente">WhatsApp sin configurar</p>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>

</section>

<template id="plantillaPagoSolicitud">
    <fieldset class="grupo-pago-solicitud">
        <legend></legend>
        <p data-resumen></p>
        <input type="hidden" data-campo="total">
        <input type="hidden" data-campo="totalAnuarios">
        <div data-anuarios hidden>
            <label>Abono de anuarios (S/)<input data-campo="abono" type="number" min="0" step="0.01" value="0"></label>
            <label data-motivo>Motivo del saldo sin abono<input data-campo="motivo" type="text" maxlength="255"></label>
        </div>
        <p><strong data-pagado></strong></p>
        <div data-confirmacion hidden>
            <label>Medio de pago
                <select data-campo="metodo"><option value="">Elegir medio</option><option value="yape">Yape</option><option value="transferencia">Transferencia bancaria</option></select>
            </label>
            <div data-yape-alexis hidden>
                <img src="img/qr-yape-compra.png" width="125" height="125" alt="QR de Yape de Alexis">
                <p>Yape de Alexis · 953 203 115</p>
            </div>
            <label data-seguridad hidden>Código de seguridad Yape
                <input data-campo="seguridad" inputmode="numeric" pattern="[0-9]{3}" maxlength="3" autocomplete="off">
            </label>
            <label class="confirmar-pago-solicitud"><input data-campo="confirmado" type="checkbox" value="1"> Confirmo que realicé el pago a este proveedor.</label>
        </div>
    </fieldset>
</template>
