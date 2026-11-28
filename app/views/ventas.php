
<?php
    function escapar($valor) {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }

?>
<?php
    $estadoFiltro = $_GET['estado'] ?? 'TODAS';

    $estadosPermitidos = ['TODAS', 'PENDIENTE', 'FINALIZADA', 'ANULADA'];

    if (!in_array($estadoFiltro, $estadosPermitidos, true)) {
        $estadoFiltro = 'TODAS';
    }

    $ventasFiltradas = array_filter($ventas, function ($venta) use ($estadoFiltro, $busquedaColegio) {

        if ($busquedaColegio !== '' && !$venta['CoincideColegio']) {
            return false;
        }

        if ($estadoFiltro === 'TODAS') {
            return true;
        }

        return strtoupper(trim($venta['Estado'])) === $estadoFiltro;
    });

    $urlLimpiarColegio = 'index.php?' . http_build_query(array_filter([
        'opcion' => 'ventas', 'idVenta' => $idVenta, 'estado' => $estadoFiltro,
    ], fn($valor) => $valor !== ''));
?>

    <main class="contenedor-ventas">

        <header class="encabezado-ventas">
            <div>
                <h1>Ventas</h1>
            </div>

            <a href="index.php?opcion=resumenVentas" class="btn btn-sm accion-ishume btn-neutro-ishume">
                Resumen de ventas
            </a>
        </header>

        <section class="resumen-listado">
            <div class="resumen-ventas">     
                <strong><?= count($ventas) ?></strong>
                <span>Total de ventas registradas</span>
            </div>
        </section>

        <section class="tabla-ventas">
            <?php if (isset($_GET['anulada'])): ?>
                <div class="mensaje-exito">
                    La venta se anuló correctamente.
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="mensaje-error">
                    <?= escapar($_GET['error']) ?>
                </div>
            <?php endif; ?>
            
            <div class="tabla-ventas-titulo">
                <h2>Registro de ventas</h2>
                <form method="GET" action="index.php" class="filtro-ventas flex-wrap align-items-end" role="search" aria-label="Buscar ventas">
                    <input type="hidden" name="opcion" value="ventas">
                    <?php if ($idVenta !== ''): ?>
                        <input type="hidden" name="idVenta" value="<?= escapar($idVenta) ?>">
                    <?php endif; ?>
                    <div class="d-grid gap-1">
                        <label for="buscarColegioVenta">Buscar por colegio</label>
                        <input type="search" class="form-control form-control-sm" id="buscarColegioVenta" name="colegio"
                            value="<?= escapar($busquedaColegio) ?>" placeholder="Nombre del colegio" maxlength="150">
                    </div>

                    <div class="d-grid gap-1">
                        <label for="estado">Estado</label>
                        <select name="estado" id="estado" onchange="this.form.submit()">
                            <option value="TODAS" <?= $estadoFiltro === 'TODAS' ? 'selected' : '' ?>>
                                Todas las ventas
                            </option>
                            <option value="PENDIENTE" <?= $estadoFiltro === 'PENDIENTE' ? 'selected' : '' ?>>
                                Pendientes
                            </option>
                            <option value="FINALIZADA" <?= $estadoFiltro === 'FINALIZADA' ? 'selected' : '' ?>>
                                Finalizadas
                            </option>
                            <option value="ANULADA" <?= $estadoFiltro === 'ANULADA' ? 'selected' : '' ?>>
                                Anuladas
                            </option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm accion-ishume btn-ishume">Buscar</button>
                    <?php if ($busquedaColegio !== ''): ?>
                        <a class="btn btn-sm accion-ishume btn-neutro-ishume" href="<?= escapar($urlLimpiarColegio) ?>">Limpiar</a>
                    <?php endif; ?>
                </form>
            </div>

            <?php if (empty($ventasFiltradas)): ?>

                <div class="ventas-vacias">
                    <?php if ($busquedaColegio !== '' || $estadoFiltro !== 'TODAS'): ?>
                        <h3>No hay ventas que coincidan con los filtros</h3>
                    <?php else: ?>
                        <h3>No hay ventas registradas</h3>
                        <p>Cuando registres una venta, aparecerá en esta sección.</p>
                    <?php endif; ?>
                </div>

            <?php else: ?>

                <div class="tabla-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Contrato</th>
                                <th>Colegio / Tipo</th>
                                <th>Cliente</th>
                                <th>Fecha contrato</th>
                                <th>Cantidad</th>
                                <th>Total</th>
                                <th>Estado</th>
                                <th>Acción</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($ventasFiltradas as $venta): ?>
                                <tr>
                                    <td>
                                        <strong><?= escapar($venta['idVenta']) ?></strong>
                                    </td>

                                    <td>
                                        <?= escapar($venta['idContrato']) ?>
                                    </td>

                                    <td>
                                        <?= escapar($venta['NombreColegio']) ?>
                                    </td>

                                    <td>
                                        <?= escapar(
                                            $venta['Nombre'] . ' ' . $venta['Apellidos']
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= escapar(
                                            date('d/m/Y', strtotime($venta['FechaContrato']))
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= escapar($venta['CantidadPedidos']) ?>
                                    </td>

                                    <td>
                                        S/ <?= number_format(
                                            (float) $venta['PrecioTotal'],
                                            2
                                        ) ?>
                                    </td>

                                    <td>
                                        <span class="estado-venta <?= strtolower(escapar($venta['Estado'])) ?>">
                                            <?= escapar($venta['Estado']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="acciones-venta">

                                            <a href="index.php?opcion=detalleVenta&idVenta=<?= urlencode($venta['idVenta']) ?>"
                                                class="btn-ver-detalle btn btn-sm accion-ishume btn-neutro-ishume">
                                                Ver
                                            </a>

                                            <?php if (strtoupper(trim($venta['Estado'])) == 'PENDIENTE'): ?>

                                                <button type="button" class="btn btn-sm accion-ishume btn-outline-danger"
                                                    data-anular-registro="<?= escapar($venta['idVenta']) ?>">
                                                    <i class="fa-solid fa-ban" aria-hidden="true"></i> Anular
                                                </button>
                                            <?php endif; ?>

                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>    
                    </table>
                </div>

            <?php endif; ?>

        </section>

    </main>

    <?php require __DIR__ . '/panelAnulacion.php'; ?>

