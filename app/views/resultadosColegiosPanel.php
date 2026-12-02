<?php
$escBusqueda = static fn($valor) => htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<?php if (!$colegiosEncontrados): ?>
    <p class="small text-muted mb-0">No encontramos colegios con ese nombre.</p>
<?php endif; ?>

<?php foreach ($colegiosEncontrados as $colegio): ?>
    <section class="inicio-colegio">
        <h2 class="fw-semibold mb-2"><?= $escBusqueda($colegio['NombreColegio']) ?></h2>
        <?php if (!$colegio['contratos']): ?>
            <p class="small text-muted mb-0">Sin contratos registrados.</p>
        <?php else: ?>
            <ul class="list-unstyled mb-0">
                <?php foreach ($colegio['contratos'] as $contrato): ?>
                    <li class="inicio-aula">
                        <div>
                            <strong><?= $escBusqueda(trim((string)$contrato['GradoSeccion']) ?: 'Aula sin registrar') ?></strong>
                            <small class="d-block text-muted"><?= date('d/m/Y', strtotime($contrato['FechaContrato'])) ?></small>
                        </div>
                        <div class="inicio-acciones">
                            <a class="btn btn-sm accion-ishume btn-neutro-ishume"
                                href="index.php?opcion=verContrato&amp;idContrato=<?= urlencode($contrato['idContrato']) ?>">Ver contrato</a>
                            <?php if ($contrato['idVenta']): ?>
                                <a class="btn btn-sm accion-ishume btn-neutro-ishume"
                                    href="index.php?opcion=detalleVenta&amp;idVenta=<?= urlencode($contrato['idVenta']) ?>">Ver venta</a>
                            <?php else: ?>
                                <span class="small text-muted">Sin venta</span>
                            <?php endif; ?>
                            <?php if (count($contrato['compras']) === 1): ?>
                                <a class="btn btn-sm accion-ishume btn-neutro-ishume"
                                    href="index.php?opcion=registrosCompra&amp;detalle=<?= urlencode(array_key_first($contrato['compras'])) ?>">Ver compra</a>
                            <?php elseif ($contrato['compras']): ?>
                                <details class="inicio-compras-aula">
                                    <summary>Ver compras (<?= count($contrato['compras']) ?>)</summary>
                                    <ul class="list-unstyled mb-0">
                                        <?php foreach ($contrato['compras'] as $idCompra => $proveedor): ?>
                                            <li><a href="index.php?opcion=registrosCompra&amp;detalle=<?= urlencode($idCompra) ?>">
                                                <?= $escBusqueda($proveedor) ?> · <?= $escBusqueda($idCompra) ?>
                                            </a></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </details>
                            <?php else: ?>
                                <span class="small text-muted">Sin compra</span>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
