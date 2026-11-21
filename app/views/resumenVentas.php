<section class="panel-contratos">
    <header class="panel-encabezado">
        <h1>Resumen de ventas</h1>
        <a href="index.php?opcion=ventas" class="boton-secundario btn btn-sm accion-ishume btn-neutro-ishume">Ver listado de ventas</a>
    </header>

    <div class="panel-tarjetas">
        <section class="tarjeta">
            <h2>Registro Anual de Ventas</h2>

            <div class="contadores">
                <div class="contador">
                    <strong><?= $resumen['VentasPendientes'] ?></strong>
                    <span>Pendientes</span>
                </div>

                <div class="contador">
                    <strong><?= $resumen['VentasFinalizadas'] ?></strong>
                    <span>Finalizadas</span>
                </div>

                <div class="contador">
                    <strong><?= $resumen['VentasAnuladas'] ?></strong>
                    <span>Anuladas</span>
                </div>

                <div class="contador">
                    <strong>S/ <?= number_format((float)$resumen['TotalPorCobrar'], 2) ?></strong>
                    <span>Por cobrar en total</span>
                </div>
            </div>

        </section>

    </div>


    <!-- RESUMEN DEL MES -->
    <section class="panel-resumen">

        <div class="filtro-resumen">
            <form method="GET" action="index.php">
                <input type="hidden" name="opcion" value="resumenVentas">

                <label for="periodoResumen">Consultar resumen:</label>

                <input
                    type="month"
                    id="periodoResumen"
                    value="<?= sprintf('%04d-%02d', $anio, $mes) ?>"
                    onchange="
                        const [anio, mes] = this.value.split('-');
                        window.location.href =
                            'index.php?opcion=resumenVentas&mes=' + mes + '&anio=' + anio;
                    "
                >
            </form>
        </div>

        <div class="dato-resumen">
            <span>Contratado en el período</span>
            <strong>
                <?php if ((int)$resumenMensual['TotalRegistros'] > 0 || $totalEventosCumplidos > 0): ?>
                    S/ <?= number_format((float)$resumenMensual['TotalContratado'] + $totalEventosCumplidos, 2) ?>
                <?php else: ?>
                    <span class="sin-registros">Sin registros</span>
                <?php endif; ?>
            </strong>
            <?php if ($totalEventosCumplidos > 0): ?>
                <span>Incluye S/ <?= number_format($totalEventosCumplidos, 2) ?> de eventos cumplidos</span>
            <?php endif; ?>
        </div>

        <details class="dato-resumen resumen-cobros">
            <summary>
                <span>Cobrado en el mes</span>
                <strong>S/ <?= number_format((float)$cobrosDelMes['CobradoVigentes'] + (float)$cobrosDelMes['CobradoAnuladas'], 2) ?></strong>
            </summary>
            <dl>
                <dt>Ventas vigentes</dt>
                <dd>S/ <?= number_format((float)$cobrosDelMes['CobradoVigentes'], 2) ?></dd>
                <dt>Ventas anuladas</dt>
                <dd>S/ <?= number_format((float)$cobrosDelMes['CobradoAnuladas'], 2) ?></dd>
            </dl>
        </details>

        <div class="dato-resumen">
            <span>Por cobrar</span>
            <strong>
                <?php if ((int)$resumenMensual['TotalRegistros'] > 0): ?>
                    S/ <?= number_format((float)$resumenMensual['TotalPorCobrar'], 2) ?>
                <?php else: ?>
                    <span class="sin-registros">Sin registros</span>
                <?php endif; ?>
            </strong>
        </div>

    </section>


    <!-- PAGOS POR VENCER Y ÚLTIMOS PAGOS -->
    <div class="panel-doble">

        <section class="tarjeta tarjeta-pagos-vencer">
            <h2>Vencimientos del mes</h2>
            <div class="contenedor-scroll-vencer">
                <table class="tabla-panel">
                    <thead>
                        <tr><th>Colegio / Evento</th><th>Saldo pendiente</th><th>Fecha límite</th><th>Estado</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($pagosPorVencer)): ?>

                            <?php foreach ($pagosPorVencer as $pago): ?>

                                <tr>
                                    <td>
                                        <a class="enlace-colegio-panel" href="index.php?opcion=verContrato&amp;idContrato=<?= urlencode($pago['idContrato']) ?>">
                                            <?= htmlspecialchars($pago['NombreColegio']) ?>
                                        </a>
                                        <small class="codigo-contrato-panel"><?= htmlspecialchars($pago['idContrato']) ?></small>
                                    </td>
                                    <td>S/ <?= number_format((float)$pago['Saldo'], 2) ?></td>
                                    <td><?= date('d/m/Y', strtotime($pago['FechaLimitePago'])) ?></td>
                                    <td>

                                        <?php if ($pago['DiasRestantes'] < 0): ?>
                                            <span class="estado estado-vencido">
                                                Vencido hace <?= abs((int)$pago['DiasRestantes']) ?> días
                                            </span>

                                        <?php elseif ($pago['DiasRestantes'] == 0): ?>
                                            <span class="estado estado-alerta">
                                                Vence hoy
                                            </span>

                                        <?php elseif ($pago['DiasRestantes'] <= 5): ?>
                                            <span class="estado estado-alerta">
                                                Vence en <?= (int)$pago['DiasRestantes'] ?> días
                                            </span>

                                        <?php else: ?>
                                            <span class="estado estado-ok">
                                                Vence en <?= (int)$pago['DiasRestantes'] ?> días
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>
                            <tr>
                                <td colspan="4">No hay vencimientos con saldo pendiente en el mes seleccionado.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="tarjeta tarjeta-ultimos-pagos">
            <h2>Últimos pagos registrados</h2>
            <div class="contenedor-scroll-pagos">            
                <table class="tabla-panel">
                    <thead>
                        <tr><th>Colegio / Evento</th><th>Fecha de pago</th><th>Método de pago</th><th>Monto pagado</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($ultimosPagos)): ?>

                            <?php foreach ($ultimosPagos as $pago): ?>

                                <tr>
                                    <td>
                                        <a class="enlace-colegio-panel" href="index.php?opcion=verContrato&amp;idContrato=<?= urlencode($pago['idContrato']) ?>">
                                            <?= htmlspecialchars($pago['NombreColegio']) ?>
                                        </a>
                                        <small class="codigo-contrato-panel"><?= htmlspecialchars($pago['idContrato']) ?></small>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($pago['FechaPago'])) ?></td>
                                    <td><?= htmlspecialchars($pago['NombreMetodo']) ?></td>
                                    <td>S/ <?= number_format((float)$pago['Monto'], 2) ?></td>
                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>
                            <tr>
                                <td colspan="4">No hay pagos registrados en el mes seleccionado.</td>
                            </tr>
                        <?php endif; ?>                
                    </tbody>
                </table>
            </div>
        </section>

    </div>

</section>
