<?php
$solesCompra = static fn($monto) => $monto === null ? '—' : 'S/ ' . number_format($monto, 2);

/* Mostrar los productos cancelados en el historial de la compra. */
$pintarCancelados = function (array $items) {
    if (empty($items)) { return; }

    $montoCancelado = 0;
    foreach ($items as $it) { $montoCancelado += (float) $it['SubTotal']; }
    ?>
    <section class="bloque-cancelados">
        <div class="bloque-cancelados-cabecera">
            <h3> Productos cancelados</h3>
            <span><?= count($items) ?> producto(s) · S/ <?= number_format($montoCancelado, 2) ?></span>
        </div>

        <?php foreach ($items as $it): ?>
            <div class="fila-cancelada">
                <span class="icono-cancelado">✕</span>

                <div class="fila-cancelada-info">
                    <strong class="texto-tachado"><?= htmlspecialchars($it['NombreMaterial']) ?></strong>
                    <span><?= htmlspecialchars($it['Color']) ?> · <?= htmlspecialchars($it['NivelEducativo']) ?></span>
                </div>

                <div class="fila-cancelada-cifras">
                    <span><?= (int) $it['Cantidad'] ?> uds × S/ <?= number_format((float) $it['PrecioCompra'], 2) ?></span>
                    <strong class="texto-tachado">S/ <?= number_format((float) $it['SubTotal'], 2) ?></strong>
                </div>
            </div>
        <?php endforeach; ?>
    </section>
    <?php
};
?>
<div class="cabecera-registros-compra">

        <div class="textos-registros-compra">
            <h1>Registros Compra</h1>

        </div>
        <a href="index.php?opcion=compra" class="btn btn-sm accion-ishume btn-neutro-ishume accion-volver"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <span>Volver</span></a>
    </div>

<form method="GET" action="index.php" class="formulario">

    <input type="hidden"
           name="opcion"
           value="registrosCompra">

    <!-- FILTRO FECHA DESDE -->
    <div class="campo-filtro">

        <label for="fechaDesde">
            Desde
        </label>

        <input type="date"
               id="fechaDesde"
               name="fechaDesde"
               value="<?= htmlspecialchars($_GET['fechaDesde'] ?? '') ?>">

    </div>


    <!-- FILTRO FECHA HASTA -->
    <div class="campo-filtro">

        <label for="fechaHasta">
            Hasta
        </label>

        <input type="date"
               id="fechaHasta"
               name="fechaHasta"
               value="<?= htmlspecialchars($_GET['fechaHasta'] ?? '') ?>">

    </div>


    <!-- FILTRO PROVEEDOR -->
    <div class="campo-filtro">

        <label for="filtroProveedor">
            Proveedor
        </label>

        <select id="filtroProveedor"
                name="proveedor"
                class="filtroboton">

            <option value="">
                Todos los proveedores
            </option>

            <?php foreach ($Proveedores as $proveedorBD): ?>

                <option
                    value="<?= $proveedorBD['idProveedor'] ?>"
                    <?= ($_GET['proveedor'] ?? '') === $proveedorBD['idProveedor'] ? 'selected' : '' ?>>

                    <?= htmlspecialchars($proveedorBD['RazonSocial']) ?>

                </option>

            <?php endforeach; ?>

        </select>

    </div>


    <button type="submit" class="boton-buscar btn btn-sm accion-ishume btn-neutro-ishume">
        Filtrar
    </button>

    <?php if (!empty($errorFecha)): ?>
        <div class="mensaje-error-fecha">
            <?= htmlspecialchars($errorFecha) ?>
        </div>
    <?php endif; ?>

</form> 



<div class="contenedor-registros-compra">

    <div class="panel-registros-compra">

        <div class="tabla-registros-compra">
            <table>
                <thead>
                    <tr>
                        
                        <th>Fecha</th>
                        <th>Proveedor</th>
                        <th>Total original</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if(!empty($Compras)): ?>

                        <?php foreach($Compras as $compra):?>
                            <tr>
                                

                                <td>
                                    <?= htmlspecialchars($compra['Fecha'])?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($compra['RazonSocial'])?>
                                </td>

                                <td>
                                    S/ <?= htmlspecialchars($compra['TotalCompra'],2)?>
                                </td>


                                <td>
                                    <?php if ($compra['resumenPago']['saldo'] > 0): ?>
                                        <span class="badge text-bg-warning">Pago pendiente</span>
                                    <?php elseif ($compra['resumenPago']['saldo'] === 0.0 && $compra['resumenPago']['pagado'] > 0): ?>
                                        <span class="estado-compra activa">Pagada</span>
                                    <?php elseif ($compra['Estado']): ?>
                                        <span class="estado-compra activa">Activa</span>
                                    <?php else: ?>
                                        <span class="estado-compra anulado">Anulado</span>
                                    <?php endif; ?>

                                    <?php if ($compra['Estado'] && (int) $compra['Cancelados'] > 0): ?>
                                        <span class="estado-compra parcial"><?= (int) $compra['Cancelados'] ?> cancelado(s)</span>
                                    <?php endif; ?>                                    
                                </td>

                                <td>
                                    <div>
                                        <a href="<?= htmlspecialchars($urlRegistros) ?>&amp;detalle=<?= urlencode($compra['idCompra']) ?>"
                                        class="boton-detalle-compra btn btn-sm accion-ishume btn-neutro-ishume">
                                        Ver detalle
                                        </a>

                                    </div>
                                </td>

                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>  
                        <tr>
                            <td colspan="5" class="sin-registros">
                                No existe compras registradas
                            </td>
                        </tr>  
                    <?php endif; ?>
                                    
                </tbody>

            </table>
        </div>

        <?php if ($avisoAbono && !$DetalleCompra): ?>
            <p class="alert alert-<?= htmlspecialchars($avisoAbono[0]) ?>" role="status"><?= htmlspecialchars($avisoAbono[1]) ?></p>
        <?php endif; ?>

        <?php if (!empty($DetalleCompra)): ?>
            <?php
            $cabeceraCompra = $DetalleCompra[0];
            $vigentesDetalle = array_filter($DetalleCompra, fn($linea) => (int)$linea['EstadoDetalle'] === 1);
            $canceladosDetalle = array_filter($DetalleCompra, fn($linea) => (int)$linea['EstadoDetalle'] !== 1);
            ?>
            <div class="detalle-overlay">
                <section class="detalle-compra-panel subpanel-ishume" aria-labelledby="tituloDetalleCompra">
                    <header class="cabecera-subpanel detalle-compra-cabecera d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <h2 class="mb-1" id="tituloDetalleCompra">Detalle de compra</h2>
                            <span class="small text-body-secondary"><?= htmlspecialchars($cabeceraCompra['idCompra']) ?></span>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <?php if ($resumenDetalle['saldo'] > 0): ?>
                                <button type="button" class="btn btn-sm accion-ishume btn-ishume" id="abrirAbonoCompra" aria-haspopup="dialog">Registrar abono</button>
                            <?php endif; ?>
                            <a href="<?= htmlspecialchars($urlRegistros) ?>" class="btn btn-sm accion-ishume btn-neutro-ishume accion-volver">
                                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <span>Volver</span>
                            </a>
                        </div>
                    </header>

                    <div class="detalle-compra-contenido">
                        <?php if ($avisoAbono): ?>
                            <p class="alert alert-<?= htmlspecialchars($avisoAbono[0]) ?> py-2 mb-3" role="status"><?= htmlspecialchars($avisoAbono[1]) ?></p>
                        <?php endif; ?>

                        <?php if (!(int)$cabeceraCompra['Estado']): ?>
                            <div class="banner-anulada">Esta compra fue anulada por completo.</div>
                        <?php endif; ?>

                        <div class="importes-detalle-compra" aria-label="Importes de la compra">
                            <div><span>Total de la compra</span><strong><?= $solesCompra($resumenDetalle['total']) ?></strong></div>
                            <div><span>Pagado</span><strong><?= $solesCompra($resumenDetalle['pagado']) ?></strong></div>
                            <div class="saldo-detalle-compra"><span>Saldo pendiente</span><strong><?= $solesCompra($resumenDetalle['saldo']) ?></strong></div>
                        </div>

                        <dl class="datos-detalle-compra">
                            <div>
                                <dt>Proveedor</dt>
                                <dd><?= htmlspecialchars($cabeceraCompra['RazonSocial']) ?></dd>
                            </div>
                            <div>
                                <dt>Fecha de compra</dt>
                                <dd><?= date('d/m/Y H:i', strtotime($cabeceraCompra['FechaCompra'])) ?></dd>
                            </div>
                            <?php if (!empty($cabeceraCompra['Observacion'])): ?>
                                <div class="nota-detalle-compra">
                                    <dt>Observaciones</dt>
                                    <dd><?= htmlspecialchars($cabeceraCompra['Observacion']) ?></dd>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($cabeceraCompra['MotivoSinAbono'])): ?>
                                <div class="nota-detalle-compra">
                                    <dt>Motivo sin abono de anuarios</dt>
                                    <dd><?= htmlspecialchars($cabeceraCompra['MotivoSinAbono']) ?></dd>
                                </div>
                            <?php endif; ?>
                        </dl>

                        <section class="mb-3" aria-labelledby="tituloHistorialAbonos">
                            <h3 class="titulo-bloque mb-2" id="tituloHistorialAbonos">Historial de pagos</h3>
                            <?php if ($resumenDetalle['pagado'] > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle mb-0 detalle-tabla-compra">
                                        <thead class="table-light">
                                            <tr><th scope="col">Fecha</th><th scope="col">Concepto</th><th scope="col">Método</th><th scope="col" class="text-end">Importe</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($cabeceraCompra['MontoPagadoInicial'] > 0): ?>
                                                <tr>
                                                    <td><?= date('d/m/Y H:i', strtotime($cabeceraCompra['FechaCompra'])) ?></td>
                                                    <td>Pago inicial</td>
                                                    <td><?= $metodosAbono[$cabeceraCompra['MetodoPago']] ?? 'Sin registrar' ?></td>
                                                    <td class="text-end text-nowrap"><?= $solesCompra((float)$cabeceraCompra['MontoPagadoInicial']) ?></td>
                                                </tr>
                                            <?php endif; ?>
                                            <?php foreach ($abonosCompra as $abono): ?>
                                                <tr>
                                                    <td><?= date('d/m/Y H:i', strtotime($abono['FechaAbono'])) ?></td>
                                                    <td>Abono</td>
                                                    <td><?= $metodosAbono[$abono['MetodoPago']] ?></td>
                                                    <td class="text-end text-nowrap"><?= $solesCompra((float)$abono['Monto']) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="small text-body-secondary mb-0">No hay pagos registrados para esta compra.</p>
                            <?php endif; ?>
                        </section>

                        <?php if ($vigentesDetalle): ?>
                            <section aria-labelledby="tituloProductosCompra">
                                <h3 class="titulo-bloque mb-2" id="tituloProductosCompra">Productos vigentes</h3>
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle mb-0 detalle-tabla-compra">
                                        <thead class="table-light">
                                            <tr>
                                                <th scope="col">Producto</th>
                                                <th scope="col" class="text-end">Cant.</th>
                                                <th scope="col" class="text-end">Costo unit.</th>
                                                <th scope="col" class="text-end">Subtotal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($vigentesDetalle as $linea): ?>
                                                <tr>
                                                    <td class="text-break"><?= htmlspecialchars($linea['NombreMaterial']) ?></td>
                                                    <td class="text-end"><?= (int)$linea['Cantidad'] ?></td>
                                                    <td class="text-end text-nowrap"><?= $solesCompra((float)$linea['PrecioCompra']) ?></td>
                                                    <td class="text-end text-nowrap fw-semibold"><?= $solesCompra((float)$linea['SubTotal']) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </section>
                        <?php endif; ?>

                        <?php if ($canceladosDetalle): ?>
                            <div class="mt-3">
                                <?php $pintarCancelados(array_values($canceladosDetalle)); ?>
                                <div class="resumen-total-compra">
                                    <div>
                                        <span>Importe original</span>
                                        <strong><?= $solesCompra((float)$cabeceraCompra['TotalVigente'] + (float)$cabeceraCompra['TotalAnulado']) ?></strong>
                                    </div>
                                    <div>
                                        <span>Importe anulado</span>
                                        <strong class="importe-anulado"><?= $solesCompra((float)$cabeceraCompra['TotalAnulado']) ?></strong>
                                    </div>
                                    <div class="total-vigente">
                                        <span>Importe vigente</span>
                                        <strong><?= $solesCompra((float)$cabeceraCompra['TotalVigente']) ?></strong>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
            <?php if ($resumenDetalle['saldo'] > 0) require __DIR__ . '/abonoCompra.php'; ?>
        <?php endif; ?>

     </div>

        <div class="paginacion">

            <span class="rango">
                <?= $pagina ?> / <?= $totalPaginas ?>
            </span>

            <?php if ($pagina > 1): ?>

                <a class="flecha"
                href="?opcion=registrosCompra&fechaDesde=<?= urlencode($_GET['fechaDesde'] ?? '') ?>&fechaHasta=<?= urlencode($_GET['fechaHasta'] ?? '') ?>&proveedor=<?= urlencode($_GET['proveedor'] ?? '') ?>&pagina=<?= $pagina - 1 ?>">
                    ‹
                </a>

            <?php else: ?>

                <span class="flecha desactivada">
                     ‹
                </span>

            <?php endif; ?>


            <?php if ($pagina < $totalPaginas): ?>

                <a class="flecha"
                    href="?opcion=registrosCompra&fechaDesde=<?= urlencode($_GET['fechaDesde'] ?? '') ?>&fechaHasta=<?= urlencode($_GET['fechaHasta'] ?? '') ?>&proveedor=<?= urlencode($_GET['proveedor'] ?? '') ?>&pagina=<?= $pagina + 1 ?>">
                    ›
                </a>

            <?php else: ?>

                <span class="flecha desactivada">
                    ›
                </span>
            <?php endif; ?>
        </div>

</div>
