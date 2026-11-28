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
                <?= $esc($etiqueta) ?> <span class="badge rounded-pill text-bg-light" data-contador-solicitudes="<?= $esc($clave) ?>"><?= count($gruposSolicitudes[$clave]) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($pestana === 'pendientes'): ?>
        <nav class="nav nav-pills flex-wrap gap-2 mb-3 pestanas-solicitudes" aria-label="Tipo de compra">
            <a class="nav-link active" href="<?= $url ?>&amp;estado=pendientes" aria-current="page">Compra normal</a>
            <a class="nav-link" href="index.php?opcion=compraConsolidada">Compra consolidada</a>
        </nav>
    <?php endif; ?>

    <?php if ($errorCompra): ?>
        <div class="alert alert-danger py-2" role="alert"><?= $esc($errorCompra) ?></div>
    <?php endif; ?>
    <?php if ($avisoCompra): ?>
        <div class="alert alert-success py-2" role="status">
            <i class="fa-solid fa-circle-check me-1" aria-hidden="true"></i><?= $esc($avisoCompra) ?>
        </div>
    <?php endif; ?>

    <div class="mesa-solicitudes" data-pestana="<?= $esc($pestana) ?>">
        <!-- Selección de la solicitud del cliente. -->
        <aside class="tarjeta-solicitud">
            <h2>Bandeja</h2>
            <p data-bandeja-vacia <?= $solicitudes ? 'hidden' : '' ?>>No hay pedidos en esta pestaña.</p>
            <nav class="lista-pedidos" aria-label="Solicitudes">
                <?php foreach ($solicitudes as $id => $solicitud): ?>
                    <a href="<?= $url ?>&amp;estado=<?= $esc($pestana) ?>&amp;solicitud=<?= (int)$id ?>"
                        data-solicitud="<?= (int)$id ?>" <?= $idSeleccionado === (int)$id ? 'aria-current="page"' : '' ?>>
                        <strong><?= $esc($solicitud['Colegio'] ?? 'Institución') ?></strong>
                        <span><?= $esc(trim($solicitud['Nombre'] . ' ' . ($solicitud['Apellidos'] ?? ''))) ?></span>
                        <small class="meta-bandeja">
                            <span><?= $esc($codigo($id)) ?></span>
                            <?php if ($solicitud['EsAdicional']): ?><span>Pedido adicional</span><?php endif; ?>
                        </small>
                    </a>
                <?php endforeach; ?>
            </nav>
        </aside>

        <!-- Pedido original y preparación de la compra. -->
        <div class="detalle-solicitudes" data-solicitud="<?= $seleccionada ? (int)$idSeleccionado : '' ?>">
        <?php if ($seleccionada): ?>
            <?php
            $idsCompra = array_filter(array_column($comprasPorSolicitud[$idSeleccionado] ?? [], 'idCompra'));
            $esSolicitudNueva = $pestana === 'solicitudes';
            $esperaVenta = $pestana === 'pendientes' && !$idsCompra && !$ventaPagada && !$loteSeleccionado;
            $puedePagar = $pestana === 'pendientes' && !$idsCompra && $ventaPagada;
            $mostrarCostos = $puedePagar || $idsCompra || $loteSeleccionado;
            $puedeCancelar = $esSolicitudNueva || ($esperaVenta && !$seleccionada['idContrato']);
            $totalPedido = 0;
            $faltanProveedores = false;
            $faltanCostos = false;
            $faltanNombres = false;
            ?>
            <section class="tarjeta-solicitud">
                <header class="cabecera-pedido">
                    <h2><?= $esc($seleccionada['Colegio'] ?? 'Institución') ?></h2>
                    <span class="codigo-pedido" aria-label="Código de solicitud"><?= $esc($codigo($idSeleccionado)) ?></span>
                    <?php if ($seleccionada['EsAdicional']): ?><span class="badge text-bg-light">Pedido adicional</span><?php endif; ?>
                </header>
                <p class="datos-pedido">
                    <span><strong>Representante:</strong> <?= $esc(trim($seleccionada['Nombre'] . ' ' . ($seleccionada['Apellidos'] ?? ''))) ?></span>
                    <?php if ($seleccionada['TipoSolicitud'] === 'COLEGIO'): ?>
                        <span><strong>Grado y sección:</strong> <?= $esc($seleccionada['GradoSeccion'] ?: '—') ?></span>
                    <?php endif; ?>
                </p>
                <?php if (!empty($seleccionada['Observacion'])): ?>
                    <p class="mb-3"><strong class="d-block">Detalles del cliente</strong><?= nl2br($esc($seleccionada['Observacion'])) ?></p>
                <?php endif; ?>
                <?php if ($seleccionada['TieneRelacion']): ?>
                    <form method="post" action="index.php?opcion=pdfRelacionAlumnos" target="_blank" class="mb-3">
                        <input type="hidden" name="token" value="<?= $esc($_SESSION['token_gestion_catalogo']) ?>">
                        <input type="hidden" name="idSolicitud" value="<?= $idSeleccionado ?>">
                        <button class="btn btn-sm btn-outline-secondary" type="submit">Ver relación de alumnos (PDF)</button>
                    </form>
                <?php endif; ?>

                <form id="formComprarSolicitud" method="post" action="<?= $url ?>">
                    <input type="hidden" name="token" value="<?= $esc($_SESSION['token_gestion_catalogo']) ?>">
                    <input type="hidden" name="idSolicitud" value="<?= $idSeleccionado ?>">

                    <div class="preparacion-solicitud<?= $puedePagar ? ' con-pago' : '' ?>">
                        <div class="detalle-pedido-solicitud">
                            <div class="tabla-solicitudes-scroll">
                                <table aria-label="Productos solicitados">
                                    <thead>
                                        <tr>
                                            <th>Producto</th>
                                            <?php if ($mostrarCostos): ?><th>Proveedor</th><?php endif; ?>
                                            <th>Unid.</th>
                                            <?php if ($mostrarCostos): ?>
                                                <th class="importe-solicitud">Costo unit.</th>
                                                <th class="importe-solicitud">Subtotal</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($seleccionada['productos'] as $producto): ?>
                                            <?php
                                            $precio = $producto['Precio'] ?? 0;
                                            $subtotal = $producto['SubtotalCompra'] ?? (float)$precio * (int)$producto['Cantidad'];
                                            $faltaCotizacion = !empty($producto['PendienteCotizacion']);
                                            $totalPedido += $subtotal;
                                            $idProveedor = $producto['idProveedor'] ?? '';
                                            $nombreProveedor = $nombresProveedores[$idProveedor] ?? '';
                                            $proveedorPendiente = $nombreProveedor === '' && !$idsCompra;
                                            $nombreCatalogo = $producto['NombreProveedorProducto'] ?? '';
                                            $faltanProveedores = $faltanProveedores || $proveedorPendiente;
                                            $faltanCostos = $faltanCostos || $precio <= 0;
                                            $faltanNombres = $faltanNombres || !$nombreCatalogo;
                                            ?>
                                            <tr data-proveedor="<?= $esc($nombreProveedor !== '' ? $idProveedor : '') ?>"
                                                data-subtotal="<?= (int)round($subtotal * 100) ?>"
                                                data-anuario="<?= (int)(($producto['idCategoria'] ?? '') === 'CAT-001') ?>">
                                                <td>
                                                    <strong><?= $esc($producto['NombreProducto']) ?></strong>
                                                    <small><?= $esc($producto['idModelo']) ?></small>
                                                </td>
                                                <?php if ($mostrarCostos): ?>
                                                <td data-etiqueta="Proveedor">
                                                    <?php if ($proveedorPendiente): ?>
                                                        <?php if ($puedePagar): ?>
                                                            <a class="badge text-bg-warning" target="_blank" rel="noopener"
                                                                href="index.php?opcion=configuracion&amp;modo=actualizar&amp;modelo=<?= urlencode($producto['idModelo']) ?>">Asignar proveedor</a>
                                                        <?php else: ?>
                                                            <span class="badge text-bg-warning">Sin asignar</span>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span data-nombre-proveedor><?= $esc($nombreProveedor ?: $idProveedor) ?></span>
                                                        <?php if ($nombreCatalogo): ?>
                                                            <small><?= $esc($nombreCatalogo) ?></small>
                                                        <?php elseif ($puedePagar): ?>
                                                            <a class="badge text-bg-warning" target="_blank" rel="noopener"
                                                                href="index.php?opcion=configuracion&amp;modo=actualizar&amp;modelo=<?= urlencode($producto['idModelo']) ?>">Completar nombre de catálogo</a>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </td>
                                                <?php endif; ?>
                                                <td data-etiqueta="Unid."><?= (int)$producto['Cantidad'] ?></td>
                                                <?php if ($mostrarCostos): ?>
                                                <td class="importe-solicitud" data-etiqueta="Costo unit."><?= $faltaCotizacion ? 'Por cotizar' : $soles($precio) ?></td>
                                                <td class="importe-solicitud" data-etiqueta="Subtotal"><?= $faltaCotizacion ? '—' : $soles($subtotal) ?></td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if ($mostrarCostos): ?>
                                <p class="total-solicitud"><?= $loteSeleccionado && $pestana === 'pendientes' ? 'Total registrado' : 'Total del pedido' ?> <strong><?= $soles($totalPedido) ?></strong></p>
                            <?php endif; ?>
                        </div>

                        <?php if ($puedePagar): ?>
                            <section class="pago-pedido-solicitud">
                                <h3>Pago por proveedor</h3>
                                <?php if ($faltanProveedores): ?>
                                    <div class="alert alert-warning py-2">Asigna el proveedor de los modelos marcados antes de registrar la compra.</div>
                                <?php endif; ?>
                                <?php if ($faltanCostos): ?>
                                    <div class="alert alert-warning py-2">Configura los costos de compra de los productos con importe S/ 0.00 antes de pagar.</div>
                                <?php endif; ?>
                                <?php if ($faltanNombres): ?>
                                    <div class="alert alert-warning py-2">Completa los nombres del catálogo del proveedor antes de pagar.</div>
                                <?php endif; ?>
                                <?php if (!$seleccionada['productos']): ?>
                                    <p>La venta no tiene productos para pedir.</p>
                                <?php elseif (!$faltanProveedores && !$faltanCostos && !$faltanNombres): ?>
                                    <div id="pagosSolicitud"></div>
                                    <button class="btn btn-sm accion-ishume btn-ishume" id="registrarSolicitud" name="estado" value="REGISTRAR_PAGOS" disabled>Registrar pagos</button>
                                <?php endif; ?>
                            </section>
                        <?php endif; ?>
                    </div>

                    <?php if ($puedeCancelar): ?>
                        <div class="acciones-revision-solicitud">
                            <?php if ($esSolicitudNueva): ?>
                                <button class="btn btn-sm accion-ishume btn-ishume" name="estado" value="REGISTRAR_PEDIDO">Registrar pedido</button>
                            <?php endif; ?>
                            <button class="btn btn-sm accion-ishume btn-outline-danger" name="estado" value="DESCARTADA" formnovalidate>Cancelar pedido</button>
                        </div>
                    <?php endif; ?>
                </form>

                <?php if ($esperaVenta): ?>
                    <div class="alert alert-light py-2 mt-3">
                        <p>La compra al proveedor se habilita cuando el cliente haya pagado al menos el 50 % de la venta.</p>
                        <?php if (!$seleccionada['idContrato']): ?>
                            <a class="btn btn-sm accion-ishume btn-ishume"
                                href="index.php?opcion=nuevoContrato&amp;solicitud=<?= $idSeleccionado ?>">Completar contrato</a>
                        <?php elseif (!$seleccionada['idVenta']): ?>
                            <a class="btn btn-sm accion-ishume btn-ishume"
                                href="index.php?opcion=nuevaVenta&amp;idContrato=<?= urlencode($seleccionada['idContrato']) ?>">Registrar venta</a>
                        <?php else: ?>
                            <a class="btn btn-sm accion-ishume btn-neutro-ishume"
                                href="index.php?opcion=detalleVenta&amp;idVenta=<?= urlencode($seleccionada['idVenta']) ?>">Ver venta</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($idsCompra): ?>
                    <div class="alert alert-success py-2" role="status">Compras registradas
                        <?php foreach ($idsCompra as $compra): ?>
                            <a class="alert-link" href="index.php?opcion=registrosCompra&amp;detalle=<?= urlencode($compra) ?>"><?= $esc($compra) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($pestana === 'realizados'): ?>
                    <?php if ($seleccionada['idContrato']): ?>
                        <a class="btn btn-sm accion-ishume btn-neutro-ishume mb-2"
                            href="index.php?opcion=verContrato&amp;idContrato=<?= urlencode($seleccionada['idContrato']) ?>">Ver contrato</a>
                    <?php else: ?>
                        <a class="btn btn-sm accion-ishume btn-ishume mb-2"
                            href="index.php?opcion=nuevoContrato&amp;solicitud=<?= $idSeleccionado ?>">Registrar contrato</a>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($loteSeleccionado): ?>
                    <a class="btn btn-sm accion-ishume btn-neutro-ishume"
                        href="index.php?opcion=compraConsolidada&amp;lote=<?= urlencode($loteSeleccionado) ?>">Ver compra consolidada</a>
                <?php endif; ?>

                <?php if ($mensajes || $ventaPagada): ?>
                    <section id="mensajesProveedores" class="mensajes-proveedores" aria-labelledby="titulo-mensajes-proveedores">
                        <h3 id="titulo-mensajes-proveedores"><?= $ventaPagada ? 'Relaciones para proveedores' : 'Enviar mensaje al proveedor' ?></h3>
                        <?php if (!$mensajes): ?>
                            <p>Asigna un proveedor a los modelos de la venta.</p>
                        <?php else: ?>
                            <p><?= $ventaPagada ? 'Descarga la relación y adjúntala al chat del proveedor para confirmar disponibilidad.' : 'Confirma cada envío al volver de WhatsApp.' ?></p>
                            <?php if ($ventaPagada): ?>
                                <?php $idsPedidoProveedor = [$idSeleccionado]; require __DIR__ . '/formPedidoProveedor.php'; ?>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php require __DIR__ . '/avisosProveedores.php'; ?>
                    </section>
                <?php endif; ?>
            </section>
        <?php endif; ?>
        </div>
    </div>

</section>

<?php require __DIR__ . '/pagoSolicitud.php'; ?>
