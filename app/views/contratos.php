<section class="panel-contratos">
    <header class="panel-encabezado">
        <h1>Gestión contractual</h1>
        <form method="get" action="index.php" class="filtro-anio-contratos">
            <input type="hidden" name="opcion" value="contratos">
            <label for="anioContratos">Año</label>
            <input id="anioContratos" name="anio" type="number" min="2000" max="2100" value="<?= $anio ?>" required>
            <button type="submit" class="boton-secundario btn btn-sm accion-ishume btn-neutro-ishume">Consultar</button>
        </form>
    </header>

    <div class="panel-tarjetas">

        <section class="tarjeta">
            <h2>Balance anual</h2>

            <div class="contadores">
                <div class="contador">
                    <strong><?= $resumen['ContratosProceso'] ?></strong>
                    <span>En proceso</span>
                </div>

                <div class="contador">
                    <strong><?= $resumen['ContratosFinalizados'] ?></strong>
                    <span>Finalizados</span>
                </div>

                <div class="contador">
                    <strong><?= $resumen['ContratosCancelados'] ?></strong>
                    <span>Cancelados</span>
                </div>
            </div>

            <div class="acciones-tarjeta">
                <a href="index.php?opcion=nuevoContrato" class="boton-principal btn btn-sm accion-ishume btn-ishume">Nuevo contrato</a>
                <a href="index.php?opcion=listaContratos" class="boton-secundario btn btn-sm accion-ishume btn-neutro-ishume">Ver registros</a>
            </div>
        </section>
    </div>

    <!-- PRÓXIMOS EVENTOS -->
    <section class="tarjeta tarjeta-proximos-eventos">
        <h2>Agenda de eventos <small>· 30 días</small></h2>
        <div class="contenedor-scroll-eventos">
            <table class="tabla-panel">
                <thead>
                    <tr>
                        <th>Colegio / Cliente</th>
                        <th>Evento</th>
                        <th>Provincia</th>
                        <th>Fecha</th>
                        <th>Cuándo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($proximosEventos)): ?>

                        <?php foreach ($proximosEventos as $evento): ?>
                            <?php
                            $diasRestantes = (int) $evento['DiasRestantes'];
                            $cuando = 'En ' . $diasRestantes . ' días';

                            if ($diasRestantes === 0) {
                                $cuando = 'Hoy';
                            } elseif ($diasRestantes === 1) {
                                $cuando = 'Mañana';
                            }
                            ?>

                            <tr>
                                <td>
                                    <a class="enlace-colegio-panel" href="index.php?opcion=verContrato&amp;idContrato=<?= urlencode($evento['idContrato']) ?>">
                                        <?= htmlspecialchars($evento['ColegioCliente']) ?>
                                    </a>
                                </td>
                                <td><?= htmlspecialchars($evento['Evento']) ?></td>
                                <td><?= htmlspecialchars($evento['NomProvincia']) ?></td>
                                <td><?= date('d/m/Y', strtotime($evento['FechaEvento'])) ?></td>
                                <td><?= $cuando ?></td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="5">No hay próximos eventos en los siguientes 30 días.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</section>
