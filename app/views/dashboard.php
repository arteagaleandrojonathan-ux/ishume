<?php
$esc = static fn($valor) => htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
$soles = static fn($valor) => 'S/ ' . number_format($valor, 2);
$maximo = 3 * max(1, ceil(max(max(array_column($movimientos, 'ventas')), max(array_column($movimientos, 'compras'))) / 3));
$totalUnidades = array_sum($unidades);
$porcentajeCuadros = $totalUnidades ? round($unidades['cuadros'] / $totalUnidades * 100) : 0;
$coberturaParcial = $lineasConCosto < $totalLineas;
?>

<section class="inicio-dashboard">
    <header class="inicio-encabezado">
        <h1>Resumen comercial</h1>
        <span><?= $esc($periodo['mes']) ?> <?= $mesActual->format('Y') ?></span>
    </header>

    <div class="inicio-indicadores">
        <section class="inicio-tarjeta inicio-indicador">
            <h2>Ventas del mes</h2>
            <strong><?= $soles($periodo['ventas']) ?></strong>
            <p><?= $totalUnidades ?> unidades vendidas</p>
        </section>
        <section class="inicio-tarjeta inicio-indicador">
            <h2>Compras del mes</h2>
            <strong><?= $soles($periodo['compras']) ?></strong>
            <p>Importe de compras registradas</p>
        </section>
        <section class="inicio-tarjeta inicio-indicador">
            <h2>Margen bruto<?= $margen !== null && $coberturaParcial ? ' parcial' : '' ?></h2>
            <strong class="<?= $margen === null ? '' : ($margen < 0 ? 'inicio-perdida' : 'inicio-ganancia') ?>">
                <?= $margen === null ? '—' : $soles($margen) ?>
            </strong>
            <?php if (!$totalLineas): ?>
                <p>Sin ventas de productos en el mes.</p>
            <?php elseif ($margen === null): ?>
                <p>Faltan costos vinculados a las ventas.</p>
            <?php else: ?>
                <p><?= $margen > 0 ? 'Margen positivo' : ($margen < 0 ? 'Margen negativo' : 'Punto de equilibrio') ?>
                    <?php if ($ingresoConCosto > 0): ?> · <?= number_format(100 * $margen / $ingresoConCosto, 1) ?> %<?php endif; ?>
                    · <?= $lineasConCosto ?> de <?= $totalLineas ?> líneas con costo</p>
            <?php endif; ?>
        </section>
    </div>

    <div class="inicio-resumen">
        <section class="inicio-tarjeta">
            <h2>Compras y ventas</h2>
            <p class="inicio-descripcion">Últimos seis meses · importes en soles</p>
            <ul class="inicio-leyenda">
                <li><span class="color-cuadros"></span> Ventas</li>
                <li><span class="color-anuarios"></span> Compras</li>
            </ul>
            <figure class="inicio-tendencia">
                <svg viewBox="0 0 560 238" role="img" aria-labelledby="titulo-tendencia">
                    <title id="titulo-tendencia">Importes mensuales de compras y ventas</title>
                    <?php foreach ([0, 1 / 3, 2 / 3, 1] as $fraccion): ?>
                        <?php $y = 191 - $fraccion * 163; ?>
                        <line class="inicio-guia" x1="108" x2="532" y1="<?= $y ?>" y2="<?= $y ?>" />
                        <text x="98" y="<?= $y + 4 ?>" text-anchor="end"><?= $soles($maximo * $fraccion) ?></text>
                    <?php endforeach; ?>
                    <?php foreach (['ventas' => 'cuadros', 'compras' => 'anuarios'] as $serie => $clase): ?>
                        <?php $puntos = []; ?>
                        <?php foreach ($movimientos as $i => $fila): ?>
                            <?php $puntos[] = (108 + $i * 84) . ',' . (191 - $fila[$serie] / $maximo * 163); ?>
                        <?php endforeach; ?>
                        <polyline class="linea-<?= $clase ?>" points="<?= implode(' ', $puntos) ?>" />
                        <?php foreach ($movimientos as $i => $fila): ?>
                            <circle class="punto-<?= $clase ?>" cx="<?= 108 + $i * 84 ?>"
                                cy="<?= 191 - $fila[$serie] / $maximo * 163 ?>" r="4">
                                <title><?= $esc($fila['mes']) ?> · <?= ucfirst($serie) ?> · <?= $soles($fila[$serie]) ?></title>
                            </circle>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                    <?php foreach ($movimientos as $i => $fila): ?>
                        <text x="<?= 108 + $i * 84 ?>" y="220" text-anchor="middle"><?= $esc($fila['mes']) ?></text>
                    <?php endforeach; ?>
                </svg>
                <details>
                    <summary>Ver cifras por mes</summary>
                    <table>
                        <thead><tr><th scope="col">Mes</th><th scope="col">Ventas</th><th scope="col">Compras</th></tr></thead>
                        <tbody>
                        <?php foreach ($movimientos as $fila): ?>
                            <tr>
                                <th scope="row"><?= $esc($fila['mes']) ?></th>
                                <td><?= $soles($fila['ventas']) ?></td>
                                <td><?= $soles($fila['compras']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </details>
            </figure>
            <p class="inicio-descripcion">Ventas vigentes por mes del contrato. El margen descuenta el costo de los productos vendidos con compra vinculada.</p>
        </section>

        <section class="inicio-tarjeta inicio-pedidos">
            <h2>Pedidos por comprar <span class="inicio-contador"><?= $totalPendientes ?></span></h2>
            <?php if (!$pedidos): ?>
                <p class="inicio-descripcion">No hay pedidos pendientes de compra.</p>
            <?php else: ?>
                <ul>
                    <?php foreach ($pedidos as $pedido): ?>
                        <li>
                            <a href="index.php?opcion=productosPorComprar&amp;estado=pendientes&amp;solicitud=<?= (int)$pedido['idSolicitud'] ?>">
                                <strong><?= $esc($pedido['Colegio']) ?></strong>
                                <span><?= $esc($pedido['Nombre']) ?> · <?= (int)$pedido['Unidades'] ?> unid.</span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a class="inicio-enlace btn btn-sm accion-ishume btn-neutro-ishume" href="index.php?opcion=productosPorComprar&amp;estado=pendientes">Ver bandeja</a>
            <?php endif; ?>
        </section>

        <section class="inicio-tarjeta">
            <h2>Ventas por categoría</h2>
            <?php if ($totalUnidades): ?>
                <div class="inicio-circulo" style="--porcentaje-cuadros: <?= $porcentajeCuadros ?>%">
                    <div><strong><?= $totalUnidades ?></strong><span>Unidades</span></div>
                </div>
                <ul class="inicio-leyenda inicio-participacion">
                    <li><span class="color-cuadros"></span> Cuadros <strong><?= $unidades['cuadros'] ?> · <?= $porcentajeCuadros ?> %</strong></li>
                    <li><span class="color-anuarios"></span> Anuarios <strong><?= $unidades['anuarios'] ?> · <?= 100 - $porcentajeCuadros ?> %</strong></li>
                </ul>
            <?php else: ?>
                <p class="inicio-descripcion">Sin unidades vendidas en el mes.</p>
            <?php endif; ?>
        </section>

        <section class="inicio-tarjeta">
            <h2>Modelos más vendidos</h2>
            <?php if ($ranking): ?>
                <?php $mayor = reset($ranking)['unidades']; ?>
                <ol class="inicio-ranking">
                    <?php foreach ($ranking as $id => $fila): ?>
                        <li>
                            <div><span><?= $esc($fila['nombre']) ?> <small><?= $esc($id) ?></small></span><strong><?= $fila['unidades'] ?> unid.</strong></div>
                            <div class="inicio-barra" aria-hidden="true"><span class="color-cuadros" style="width: <?= $fila['unidades'] / $mayor * 100 ?>%"></span></div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php else: ?>
                <p class="inicio-descripcion">El ranking aparecerá al registrar ventas.</p>
            <?php endif; ?>
        </section>
    </div>
</section>
