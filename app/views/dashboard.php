<?php
$esc = static fn($valor) => htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
$soles = static fn($valor) => 'S/ ' . number_format($valor, 2);
$solesConSigno = static fn($valor) => ($valor < 0 ? '−' : ($valor > 0 ? '+' : '')) . $soles(abs($valor));
$claseSaldo = static fn($saldo) => $saldo > 0 ? 'inicio-ganancia' : ($saldo < 0 ? 'inicio-perdida' : '');
$totalUnidades = $acumulado['unidades'];
$porcentajeCuadros = $totalUnidades ? round($unidades['cuadros'] / $totalUnidades * 100) : 0;
$margen = $acumulado['margen'];
$coberturaParcial = $acumulado['lineasConCosto'] < $acumulado['lineas'];

// La gráfica admite saldos negativos y deja un espacio cuando falta un importe pagado.
$saldos = [0];
foreach ($movimientos as $fila) {
    if ($fila['visible'] && !$fila['sinImportePagado']) {
        $saldos[] = $fila['saldo'];
    }
}
$pasoEje = max(1, (int)ceil(max(max($saldos), -min($saldos)) / 3));
$minEje = min(-$pasoEje, floor(min($saldos) / $pasoEje) * $pasoEje);
$maxEje = max($pasoEje, ceil(max($saldos) / $pasoEje) * $pasoEje);
$posicionSaldo = static fn($saldo) => 191 - ($saldo - $minEje) / ($maxEje - $minEje) * 163;
$puntos = [];
$trazo = [];
$comando = 'M';
foreach ($movimientos as $indice => $fila) {
    if (!$fila['visible'] || $fila['sinImportePagado']) {
        $comando = 'M';
        continue;
    }
    $x = 125 + $indice * 37;
    $y = $posicionSaldo($fila['saldo']);
    $puntos[$indice] = [$x, $y];
    $trazo[] = "$comando $x $y";
    $comando = 'L';
}
?>

<section class="inicio-dashboard">
    <header class="inicio-encabezado">
        <div>
            <h1>Resumen comercial</h1>
            <p class="inicio-descripcion">
                <?= $anio === $anioActual ? 'Enero a ' . mb_strtolower($meses[(int)$mesActual->format('n') - 1]) : 'Enero a diciembre' ?>
                de <?= $anio ?>
            </p>
        </div>

        <div class="inicio-acciones">
            <?php if (count($anios) > 1): ?>
                <form method="get" class="inicio-acciones">
                    <input type="hidden" name="opcion" value="dashboard">
                    <label class="visually-hidden" for="inicio-anio">Año comercial</label>
                    <select class="form-select form-select-sm" id="inicio-anio" name="anio">
                        <?php foreach ($anios as $opcionAnio): ?>
                            <option value="<?= $opcionAnio ?>" <?= $opcionAnio === $anio ? 'selected' : '' ?>><?= $opcionAnio ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-sm accion-ishume btn-neutro-ishume" type="submit">Ver año</button>
                </form>
            <?php endif; ?>
            <button class="btn btn-sm accion-ishume btn-ishume" type="button" data-resumen-abrir aria-haspopup="dialog">
                <i class="fa-regular fa-calendar" aria-hidden="true"></i> Ver resumen del mes
            </button>
        </div>
    </header>

    <section class="inicio-tarjeta inicio-buscador">
        <form id="buscarColegioInicio" method="get" action="index.php" role="search">
            <input type="hidden" name="opcion" value="dashboard">
            <input type="hidden" name="anio" value="<?= $anio ?>">
            <label for="colegioInicio" class="form-label fw-semibold mb-2">BUSQUEDA RAPIDA DE COLEGIOS</label>
            <div class="inicio-campo-busqueda">
                <input class="form-control" id="colegioInicio" name="colegio" type="search" maxlength="150"
                    autocomplete="off" placeholder="Ej. Melchorita" value="<?= $esc($nombreBuscado) ?>"
                    aria-controls="resultadosColegiosInicio" required minlength="2">
                <button class="btn accion-ishume btn-ishume" type="submit">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Buscar
                </button>
            </div>
        </form>
        <p id="avisoBusquedaInicio" class="small text-muted mt-3 mb-0" role="status" hidden></p>
        <div id="resultadosColegiosInicio" class="inicio-resultados mt-3" aria-live="polite"
            <?= $nombreBuscado === '' ? 'hidden' : '' ?>>
            <?php if ($nombreBuscado !== '') require __DIR__ . '/resultadosColegiosPanel.php'; ?>
        </div>
    </section>

    <div class="inicio-indicadores">
        <section class="inicio-tarjeta inicio-indicador">
            <h2>Ventas del año</h2>
            <strong><?= $soles($acumulado['ventas']) ?></strong>
            <p><?= $totalUnidades ?> unidades vendidas</p>
        </section>
        <section class="inicio-tarjeta inicio-indicador">
            <h2>Ahorro al cliente</h2>
            <strong><?= $soles($acumulado['ahorroPromociones'] + $acumulado['ahorroDescuentos']) ?></strong>
            <p>Promociones <?= $soles($acumulado['ahorroPromociones']) ?><br>
                Descuentos <?= $soles($acumulado['ahorroDescuentos']) ?></p>
        </section>
        <section class="inicio-tarjeta inicio-indicador">
            <h2>Compras del año</h2>
            <strong><?= $soles($acumulado['compras']) ?></strong>
            <p>Importe de compras registradas</p>
        </section>
        <section class="inicio-tarjeta inicio-indicador">
            <h2>Margen bruto<?= $margen !== null && $coberturaParcial ? ' parcial' : '' ?></h2>
            <strong class="<?= $margen === null ? '' : ($margen < 0 ? 'inicio-perdida' : 'inicio-ganancia') ?>">
                <?= $margen === null ? '—' : $soles($margen) ?>
            </strong>
            <?php if (!$acumulado['lineas']): ?>
                <p>Sin ventas de productos en el año.</p>
            <?php elseif ($margen === null): ?>
                <p>Faltan costos vinculados a las ventas.</p>
            <?php else: ?>
                <p><?= $margen > 0 ? 'Margen positivo' : ($margen < 0 ? 'Margen negativo' : 'Punto de equilibrio') ?>
                    <?php if ($acumulado['porcentaje'] !== null): ?> · <?= number_format($acumulado['porcentaje'], 1) ?> %<?php endif; ?>
                    <?php if ($coberturaParcial): ?> · <?= $acumulado['lineasConCosto'] ?> de <?= $acumulado['lineas'] ?> líneas con costo<?php endif; ?>
                </p>
            <?php endif; ?>
        </section>
        <section class="inicio-tarjeta inicio-indicador">
            <h2>Desempeño anual</h2>
            <strong><?= $acumulado['nota'] === null ? 'Sin calificar' : $acumulado['nota'] . '/10' ?></strong>
            <p><?= $esc($acumulado['balance']) ?></p>
            <p>10/10 a partir de <?= $margenReferencia ?> % de margen bruto.</p>
        </section>
    </div>

    <div class="inicio-resumen">
        <section class="inicio-tarjeta">
            <div class="inicio-encabezado">
                <div>
                    <h2>Saldo de cobros y compras</h2>
                    <p class="inicio-descripcion">Cobros de clientes menos pagos a proveedores</p>
                </div>
                <div class="inicio-saldo-anual">
                    <small>Saldo anual<?= $acumulado['sinImportePagado'] ? ' parcial' : '' ?></small>
                    <strong class="<?= $acumulado['sinImportePagado'] ? '' : $claseSaldo($acumulado['saldo']) ?>">
                        <?= $solesConSigno($acumulado['saldo']) ?>
                    </strong>
                </div>
            </div>
            <figure class="inicio-tendencia">
                <div class="inicio-grafico">
                    <svg viewBox="0 0 560 238" role="img" aria-labelledby="titulo-tendencia">
                        <title id="titulo-tendencia">Saldo mensual de cobros y compras en <?= $anio ?></title>
                        <?php for ($importe = $minEje; $importe <= $maxEje; $importe += $pasoEje): ?>
                            <?php $y = $posicionSaldo($importe); ?>
                            <line class="<?= $importe == 0 ? 'inicio-guia-cero' : 'inicio-guia' ?>" x1="125" x2="532" y1="<?= $y ?>" y2="<?= $y ?>" />
                            <text x="115" y="<?= $y + 4 ?>" text-anchor="end"><?= $solesConSigno($importe) ?></text>
                        <?php endfor; ?>
                        <path class="inicio-linea-saldo" d="<?= implode(' ', $trazo) ?>" />
                        <?php foreach ($puntos as $i => [$x, $y]): ?>
                            <?php $fila = $movimientos[$i]; ?>
                            <circle class="inicio-punto-saldo <?= $claseSaldo($fila['saldo']) ?>" cx="<?= $x ?>" cy="<?= $y ?>" r="4.5">
                                <title><?= $esc($fila['mes']) ?> · <?= $solesConSigno($fila['saldo']) ?></title>
                            </circle>
                        <?php endforeach; ?>
                        <?php foreach ($movimientos as $i => $fila): ?>
                            <text<?= $fila['visible'] ? '' : ' class="inicio-mes-futuro"' ?> x="<?= 125 + $i * 37 ?>" y="220" text-anchor="middle"><?= $esc(substr($fila['mes'], 0, 3)) ?><?= $fila['sinImportePagado'] ? '*' : '' ?></text>
                        <?php endforeach; ?>
                    </svg>
                </div>
                <p class="inicio-descripcion">Sobre cero entró más dinero del que se pagó a proveedores. Debajo de cero salió más del que entró.</p>
                <?php if ($acumulado['sinImportePagado']): ?>
                    <p class="inicio-descripcion">* El mes tiene compras sin importe pagado registrado y el saldo es parcial.</p>
                <?php endif; ?>
                <details>
                    <summary>Ver cifras por mes</summary>
                    <div class="inicio-grafico">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">Mes</th>
                                    <th scope="col">Cobros de ventas vigentes</th>
                                    <th scope="col">Retenido en anuladas</th>
                                    <th scope="col">Pagado a proveedores</th>
                                    <th scope="col">Saldo</th>
                                    <th scope="col">Ahorro al cliente</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($movimientos as $fila): ?>
                                <tr>
                                    <th scope="row"><?= $esc($fila['mes']) ?></th>
                                    <td><?= $fila['visible'] ? $soles($fila['cobrado']) : '—' ?></td>
                                    <td><?= $fila['visible'] ? $soles($fila['retenido']) : '—' ?></td>
                                    <td><?= $fila['visible'] ? $soles($fila['pagado']) : '—' ?><?= $fila['sinImportePagado'] ? '*' : '' ?></td>
                                    <td class="<?= $fila['sinImportePagado'] ? '' : $claseSaldo($fila['saldo']) ?>">
                                        <?= $fila['visible'] ? $solesConSigno($fila['saldo']) : '—' ?><?= $fila['sinImportePagado'] ? '*' : '' ?>
                                    </td>
                                    <td class="inicio-beneficios-mes">
                                        <?php if ($fila['visible']): ?>
                                            <strong><?= $soles($fila['ahorroPromociones'] + $fila['ahorroDescuentos']) ?></strong>
                                            <small>Promociones <?= $soles($fila['ahorroPromociones']) ?></small>
                                            <small>Descuentos <?= $soles($fila['ahorroDescuentos']) ?></small>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </details>
            </figure>
        </section>

        <section class="inicio-tarjeta inicio-pedidos">
            <h2>Mensajes por enviar a proveedores <span class="inicio-contador"><?= $totalMensajes ?></span></h2>
            <?php if (!$mensajesPorEnviar): ?>
                <p class="inicio-descripcion">No hay mensajes pendientes.</p>
            <?php else: ?>
                <ul>
                    <?php foreach ($mensajesPorEnviar as $pedido): ?>
                        <li>
                            <a href="index.php?opcion=productosPorComprar&amp;solicitud=<?= (int)$pedido['idSolicitud'] ?>#mensajesProveedores">
                                <strong><?= $esc($pedido['Colegio']) ?></strong>
                                <span><?= $esc($pedido['idVenta'] ?: 'COT-' . str_pad((string)$pedido['idSolicitud'], 5, '0', STR_PAD_LEFT)) ?>
                                    · <?= $pedido['AvisosPendientes'] ? (int)$pedido['AvisosPendientes'] . ' por enviar' : 'Pago a proveedores pendiente' ?>
                                </span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a class="inicio-enlace btn btn-sm accion-ishume btn-neutro-ishume"
                    href="index.php?opcion=productosPorComprar&amp;estado=pendientes">Ver pendientes</a>
            <?php endif; ?>
        </section>

        <section class="inicio-tarjeta inicio-pedidos">
            <h2>Solicitudes por atender <span class="inicio-contador"><?= $totalPendientes ?></span></h2>
            <?php if (!$pedidos): ?>
                <p class="inicio-descripcion">No hay solicitudes por atender.</p>
            <?php else: ?>
                <ul>
                    <?php foreach ($pedidos as $pedido): ?>
                        <li>
                            <a href="index.php?opcion=productosPorComprar&amp;solicitud=<?= (int)$pedido['idSolicitud'] ?>">
                                <strong><?= $esc($pedido['Colegio']) ?></strong>
                                <span><?= $esc($pedido['Nombre']) ?> · <?= (int)$pedido['Unidades'] ?> unid.</span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a class="inicio-enlace btn btn-sm accion-ishume btn-neutro-ishume" href="index.php?opcion=productosPorComprar">Ver bandeja</a>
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
                <p class="inicio-descripcion">Sin unidades vendidas en el año.</p>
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

    <!-- Resúmenes mensuales del año seleccionado. -->
    <dialog class="inicio-dialogo subpanel-ishume" id="inicio-resumen-mensual" aria-labelledby="inicio-resumen-titulo">
        <header class="cabecera-subpanel inicio-encabezado">
            <h2 id="inicio-resumen-titulo">Resumen mensual</h2>
            <button class="btn btn-sm accion-ishume btn-neutro-ishume" type="button" data-resumen-cerrar aria-label="Cerrar resumen" autofocus>
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>

        <?php if (!$cierres): ?>
            <p class="inicio-resumen-vacio">Enero aparecerá aquí cuando termine el mes.</p>
        <?php endif; ?>
        <?php foreach ($cierres as $resumen): ?>
            <article class="inicio-resumen-mes" data-resumen-mes="<?= $esc($resumen['mes']) ?>" hidden>
                <header class="inicio-periodo">
                    <div>
                        <p>Mes cerrado · <?= $anio ?></p>
                        <h3><?= $esc($resumen['mes']) ?></h3>
                    </div>
                    <div class="inicio-nota">
                        <span>Calificación</span>
                        <strong><?= $resumen['nota'] === null ? 'Sin calificar' : $resumen['nota'] . '/10' ?></strong>
                    </div>
                </header>
                <dl class="inicio-cifras-mes">
                    <div><dt>Ventas</dt><dd><?= $soles($resumen['ventas']) ?></dd></div>
                    <div><dt>Compras</dt><dd><?= $soles($resumen['compras']) ?></dd></div>
                    <div><dt>Ahorro por promociones</dt><dd><?= $soles($resumen['ahorroPromociones']) ?></dd></div>
                    <div><dt>Ahorro por descuentos</dt><dd><?= $soles($resumen['ahorroDescuentos']) ?></dd></div>
                    <div><dt>Unidades vendidas</dt><dd><?= $resumen['unidades'] ?></dd></div>
                    <div>
                        <dt>Margen bruto<?= $resumen['margen'] !== null && $resumen['lineasConCosto'] < $resumen['lineas'] ? ' parcial' : '' ?></dt>
                        <dd>
                            <?= $resumen['margen'] === null ? '—' : $soles($resumen['margen']) ?>
                            <?php if ($resumen['porcentaje'] !== null): ?>
                                <small><?= number_format($resumen['porcentaje'], 1) ?> %</small>
                            <?php endif; ?>
                        </dd>
                    </div>
                </dl>
                <div class="inicio-caja-mensual">
                    <p><strong>Saldo de cobros y compras<?= $resumen['sinImportePagado'] ? ' parcial' : '' ?></strong>
                        <strong class="<?= $resumen['sinImportePagado'] ? '' : $claseSaldo($resumen['saldo']) ?>"><?= $solesConSigno($resumen['saldo']) ?></strong>
                    </p>
                    <small>Cobros de ventas vigentes <?= $soles($resumen['cobrado']) ?> · Retenido en anuladas <?= $soles($resumen['retenido']) ?> · Pagado a proveedores <?= $soles($resumen['pagado']) ?></small>
                </div>
                <p class="inicio-balance"><?= $esc($resumen['balance']) ?></p>
                <p class="inicio-descripcion">10/10 a partir de <?= $margenReferencia ?> % de margen bruto de productos.</p>
            </article>
        <?php endforeach; ?>

        <footer class="pie-subpanel inicio-navegacion-meses" data-resumen-navegacion hidden>
            <button class="btn btn-sm accion-ishume btn-neutro-ishume" type="button" data-resumen-paso="-1">
                <i class="fa-solid fa-chevron-left" aria-hidden="true"></i> Anterior
            </button>
            <span data-resumen-posicion aria-live="polite" aria-atomic="true"></span>
            <button class="btn btn-sm accion-ishume btn-neutro-ishume" type="button" data-resumen-paso="1">
                Siguiente <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            </button>
        </footer>
    </dialog>
</section>

<script src="js/dashboard.js?v=<?= filemtime(__DIR__ . '/../../public/js/dashboard.js') ?>" defer></script>
