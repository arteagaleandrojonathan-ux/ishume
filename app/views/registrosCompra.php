<?php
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
                                    <?php if ($compra['Estado'] && $compra['MontoPagadoInicial'] !== null && (float)$compra['MontoPagadoInicial'] < (float)$compra['TotalCompra']): ?>
                                        <span class="badge text-bg-warning">Pago pendiente</span>
                                    <?php elseif ($compra['Estado'] && (float)$compra['MontoPagadoInicial'] > 0): ?>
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
                                        <a href="?opcion=registrosCompra&detalle=<?= urlencode($compra['idCompra']) ?>"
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

        <?php if (!empty($DetalleCompra)): ?>
            <div class="detalle-overlay">
                <div class="detalle-compra-panel subpanel-ishume">
                    <header class="cabecera-subpanel d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <h2 class="mb-0">Detalle de compra</h2>
                        <a href="index.php?opcion=registrosCompra" class="btn btn-sm accion-ishume btn-neutro-ishume accion-volver">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <span>Volver</span>
                        </a>
                    </header>
                            <div class="informacion-compra">

                                <div class="dato-compra">
                                    <span>ID Compra</span>
                                    <strong><?= htmlspecialchars($DetalleCompra[0]['idCompra']) ?></strong>
                                </div>
                                <div class="dato-compra">
                                    <span>Proveedor</span>
                                    <strong><?= htmlspecialchars($DetalleCompra[0]['RazonSocial']) ?></strong>
                                </div>
                                <div class="dato-compra">
                                    <span>Fecha</span>
                                    <strong><?= date('d/m/y', strtotime($DetalleCompra[0]['FechaCompra'])) ?></strong>
                                </div>
                                <div class="dato-compra">
                                    <span>Hora</span>
                                    <strong><?= date('H:i:s', strtotime($DetalleCompra[0]['FechaCompra'])) ?></strong>
                                </div>
                                <div class="dato-compra">
                                    <span>Método de pago</span>
                                    <strong>
                                        <?php if (($DetalleCompra[0]['MetodoPago'] ?? '') === 'yape'): ?>
                                            Yape
                                        <?php elseif (($DetalleCompra[0]['MetodoPago'] ?? '') === 'transferencia'): ?>
                                            Transferencia bancaria
                                        <?php elseif (($DetalleCompra[0]['MetodoPago'] ?? '') === 'efectivo'): ?>
                                            Efectivo
                                        <?php elseif (isset($DetalleCompra[0]['MontoPagadoInicial']) && (float)$DetalleCompra[0]['MontoPagadoInicial'] === 0.0): ?>
                                            Sin pago inicial
                                        <?php else: ?>
                                            Sin registrar
                                        <?php endif; ?>
                                    </strong>
                                </div>
                                <?php if (isset($DetalleCompra[0]['MontoPagadoInicial'])): ?>
                                    <div class="dato-compra">
                                        <span>Pagado al registrar</span>
                                        <strong>S/ <?= number_format((float)$DetalleCompra[0]['MontoPagadoInicial'], 2) ?></strong>
                                    </div>
                                    <div class="dato-compra">
                                        <span>Saldo pendiente</span>
                                        <strong>S/ <?= number_format(max(0, (float)$DetalleCompra[0]['TotalCompra'] - (float)$DetalleCompra[0]['MontoPagadoInicial']), 2) ?></strong>
                                    </div>
                                    <?php if (!empty($DetalleCompra[0]['MotivoSinAbono'])): ?>
                                        <div class="dato-compra">
                                            <span>Motivo sin abono de anuarios</span>
                                            <p><?= htmlspecialchars($DetalleCompra[0]['MotivoSinAbono']) ?></p>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <div class="dato-compra">
                                    <span>Observaciones</span>
                                    <p> <?= !empty($DetalleCompra[0]['Observacion'])
                                    ? htmlspecialchars($DetalleCompra[0]['Observacion'])
                                    : 'Sin observación' ?> </p>
                                </div>
                            </div>

                                <?php
                                    $vigentesDetalle = array_filter($DetalleCompra, function ($l) { return (int) $l['EstadoDetalle'] === 1; });
                                    $canceladosDetalle = array_filter($DetalleCompra, function ($l) { return (int) $l['EstadoDetalle'] !== 1; });
                                ?>
                                <!--  Importe original -->
                                  <?php
                                    $totalOriginal = 0;

                                    foreach ($DetalleCompra as $detalle) {
                                        $totalOriginal += (float) $detalle['SubTotal'];
                                    }

                                    // Importe anulado
                                    $totalAnulado = 0;

                                    foreach ($canceladosDetalle as $detalle) {
                                        $totalAnulado += (float) $detalle['SubTotal'];
                                    }

                                    // Importe vigente
                                    $totalVigente = 0;

                                    foreach ($vigentesDetalle as $detalle) {
                                        $totalVigente += (float) $detalle['SubTotal'];
                                    }
                                  ?>

                                <?php if (!(int) $DetalleCompra[0]['Estado']): ?>
                                    <div class="banner-anulada">
                                        ✕ Esta compra fue anulada por completo.
                                    </div>
                                <?php endif; ?>

                                <?php $pintarCancelados(array_values($canceladosDetalle)); ?>

                                <div class="productos-detalle-compra">
                                    
                                    <?php if (!empty($vigentesDetalle)): ?>
                                        <h3 class="titulo-bloque">Productos vigentes</h3>
                                    <?php endif; ?>

                         

                                    <?php foreach($vigentesDetalle as $detalle): ?>
                                        <div class="producto-detalle">

                                            <div class="producto-detalle-nombre">
                                                <span>Producto</span>
                                                <strong> <?=  htmlspecialchars($detalle['NombreMaterial']) ?> </strong>                                                
                                            </div>

                                            <div class="producto-detalle-datos">
                                                <div>
                                                    <span>Cantidad</span>
                                                    <strong> <?=  htmlspecialchars($detalle['Cantidad']) ?> </strong>
                                                </div>
                                                    
                                                <div>
                                                    <span>Precio de compra</span>
                                                    <strong> S/ <?=  number_format((float)$detalle['PrecioCompra'], 2) ?>  </strong>
                                                </div>

                                                <div>
                                                    <span>SubTotal</span>
                                                    <strong>S/ <?=  number_format((float)$detalle['SubTotal'], 2) ?>  </strong>
                                                </div>

                                            </div>
                                        </div>
                                    <?php endforeach; ?> 
                                </div>    
                                    

                                <div class="resumen-total-compra">
                                    <div>
                                        <span>Importe Original</span>
                                        <strong>
                                            S/ <?= number_format((float)$totalOriginal, 2) ?>
                                        </strong>
                                    </div>
                                    <div>
                                        <span>Importe anulados</span>
                                        <strong class="importe-anulado">
                                            S/ <?= number_format($totalAnulado, 2) ?>
                                        </strong>
                                    </div>
                                    <div class ="total-vigente">
                                        <span>Importe vigente</span>
                                        <strong>
                                            S/ <?= number_format((float)$totalVigente, 2) ?>
                                        </strong>
                                    </div>
                                    
                                </div>

                </div>
            </div>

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
