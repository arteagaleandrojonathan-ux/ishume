
<?php

$verEventos = ($_GET['tipo'] ?? '') === 'evento';
$contratos = array_filter($contratos, function ($contrato) use ($verEventos) {
    return (($contrato['NombreColegio'] ?? null) === null) === $verEventos;
});

$contratosConVenta = array_filter($contratos, function ($contrato) {
    return $contrato['EstadoContrato'] === 'FINALIZADO';
});

$contratosSinVenta = array_filter($contratos, function ($contrato) use ($verEventos) {
    return $verEventos ? $contrato['EstadoContrato'] !== 'CANCELADO' && empty($contrato['FechaCumplimiento']) : $contrato['EstadoContrato'] === 'PROCESO';
});

$contratosCancelados = array_filter($contratos, function ($contrato) {
    return $contrato['EstadoContrato'] === 'CANCELADO';
});

$grupos = [
    'con-ventas' => ['titulo' => 'Con venta', 'registros' => $contratosConVenta],
    'cancelados' => ['titulo' => 'Cancelados', 'registros' => $contratosCancelados],
];
if ($verEventos) {
    $cumplidos = array_filter($contratos, function ($contrato) {
        return $contrato['EstadoContrato'] === 'FINALIZADO' && !empty($contrato['FechaCumplimiento']);
    });
    $grupos = ['cumplidos' => ['titulo' => 'Cumplidos', 'registros' => $cumplidos], 'cancelados' => $grupos['cancelados']];
}
$mostrarCancelados = ($_GET['cancelado'] ?? '') === '1';
$mostrarCumplidos = $verEventos && ($_GET['cumplido'] ?? '') === '1';

?>

<section class="lista-contratos">

    <!-- ENCABEZADO -->
    <header class="encabezado-lista-contratos">
        <div>
            <h1>Registro contractual</h1>
        </div>

        <a href="index.php?opcion=contratos" class="btn btn-sm accion-ishume btn-neutro-ishume accion-volver">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <span>Volver</span>
        </a>
    </header>

    <nav class="selector-registros selector-tipo-listado" aria-label="Tipo de contrato">
        <a class="btn-selector<?= $verEventos ? '' : ' activo' ?>" href="index.php?opcion=listaContratos">Colegios</a>
        <a class="btn-selector<?= $verEventos ? ' activo' : '' ?>" href="index.php?opcion=listaContratos&amp;tipo=evento">Eventos</a>
    </nav>

    <?php if ($mostrarCumplidos): ?>
        <p class="aviso-anulacion" role="status">El evento se marcó como cumplido.</p>
    <?php elseif ($verEventos && isset($_GET['errorCumplir'])): ?>
        <p class="aviso-anulacion aviso-anulacion-error" role="alert">No se pudo confirmar el evento. Revisa que siga vigente y tenga un precio registrado.</p>
    <?php endif; ?>

    <?php if ($verEventos && ($_GET['registrado'] ?? '') === '1'): ?>
        <p class="aviso-anulacion" role="status">El contrato de evento se registró correctamente.</p>
    <?php endif; ?>

    <?php if ($mostrarCancelados): ?>
        <p class="aviso-anulacion" role="status">El contrato se canceló correctamente.</p>
    <?php elseif (isset($_GET['errorCancelar'])): ?>
        <p class="aviso-anulacion aviso-anulacion-error" role="alert">No se pudo cancelar el contrato. Comprueba que todavía esté sin venta.</p>
    <?php endif; ?>
    
    <!-- RESUMEN -->
    <section class="resumen-contratos">

        <div class="resumen-item">
            <strong><?= count($contratos) ?></strong>
            <span>Total de contratos</span>
        </div>

        <?php if (!$verEventos): ?>
        <div class="resumen-item con-venta">
            <strong><?= count($contratosConVenta) ?></strong>
            <span>Con venta</span>
        </div>
        <?php endif; ?>

        <div class="resumen-item sin-venta">
            <strong><?= count($contratosSinVenta) ?></strong>
            <span><?= $verEventos ? 'Vigentes' : 'Sin venta' ?></span>
        </div>

        <div class="resumen-item cancelados">
            <strong><?= count($contratosCancelados) ?></strong>
            <span>Cancelados</span>
        </div>

    </section>
    <!-- BUSCADOR POR COLEGIO -->
<div class="buscador-colegio-contratos">

    <label for="buscarColegioContrato">
        Buscar por colegio o cliente
    </label>

    <div class="buscador-colegio-input">

        <i class="fa-solid fa-magnifying-glass"></i>

        <input
            type="search"
            id="buscarColegioContrato"
            placeholder="Escribe el nombre del colegio o cliente..."
            autocomplete="off"
        >

        <button type="button" id="limpiarBusquedaColegio" class="btn btn-sm accion-ishume btn-neutro-ishume">
            Limpiar
        </button>

    </div>

</div>

    <!-- SELECTOR DE REGISTROS -->
    <nav class="selector-registros">
       

        <button type="button" class="btn-selector<?= $mostrarCancelados || $mostrarCumplidos ? '' : ' activo' ?>" data-vista="sin-ventas">
            <?= $verEventos ? 'Vigentes' : 'Sin venta' ?>
            <span><?= count($contratosSinVenta) ?></span>
        </button>
        
        <?php if ($verEventos): ?>
        <button type="button" class="btn-selector<?= $mostrarCumplidos ? ' activo' : '' ?>" data-vista="cumplidos">
            Cumplidos <span><?= count($cumplidos) ?></span>
        </button>
        <?php else: ?>
         <button type="button" class="btn-selector " data-vista="con-ventas">
            Con venta
            <span><?= count($contratosConVenta) ?></span>
        </button>
        <?php endif; ?>
        <button type="button" class="btn-selector<?= $mostrarCancelados ? ' activo' : '' ?>" data-vista="cancelados">
            Cancelados
            <span><?= count($contratosCancelados) ?></span>
        </button>
    </nav>

    <!-- CONTRATOS SIN VENTA -->
    <section class="grupo-contratos vista-registros<?= $mostrarCancelados || $mostrarCumplidos ? '' : ' activa' ?>" id="sin-ventas">

        <header class="titulo-grupo">
            <div>
                <h2><?= $verEventos ? 'Eventos vigentes' : 'Sin venta' ?></h2>
                <?php if (!$verEventos): ?><span>Contratos pendientes de registrar productos</span><?php endif; ?>
            </div>

            <span class="contador-contratos pendiente">
                <?= count($contratosSinVenta) ?>
            </span>
        </header>

        <div class="tabla-contratos-contenedor">

            <?php if (empty($contratosSinVenta)): ?>

                <p class="mensaje-sin-contratos">
                    <?= $verEventos ? 'No hay eventos vigentes.' : 'No hay contratos sin venta.' ?>
                </p>

            <?php else: ?>
            <div class="contenedor-scroll-sin-ventas">     
                <table class="tabla-contratos">
                    <thead>
                        <tr>
                            <th>Colegio / Cliente</th>
                            <th>Evento</th>
                            <?php if ($verEventos): ?><th>Precio</th><?php endif; ?>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($contratosSinVenta as $contrato): ?>

                            <tr data-colegio="<?= htmlspecialchars(($contrato['NombreColegio'] ?? '') . ' ' . $contrato['Nombre'] . ' ' . $contrato['Apellidos']) ?>">
                                <td>
                                    <div class="dato-principal">
                                        <?= htmlspecialchars($contrato['NombreColegio'] ?? 'Evento particular') ?>
                                    </div>
                                    <?php if (($contrato['GradoSeccion'] ?? '') !== ''): ?>
                                        <div class="dato-secundario"><?= htmlspecialchars($contrato['GradoSeccion']) ?></div>
                                    <?php endif; ?>

                                    <div class="dato-secundario">
                                        <?= htmlspecialchars($contrato['Nombre'] . ' ' . $contrato['Apellidos']) ?>
                                    </div>
                                    <div class="dato-secundario"><?= htmlspecialchars($contrato['idContrato']) ?></div>
                                </td>

                                <td>
                                    <div class="dato-principal">
                                        <?= htmlspecialchars($contrato['Evento']) ?>
                                    </div>

                                    <div class="dato-secundario">
                                        <?= date('d/m/Y', strtotime($contrato['FechaEvento'])) ?>
                                    </div>
                                </td>

                                <?php if ($verEventos): ?>
                                    <td><?= isset($contrato['MontoEvento']) ? 'S/ ' . number_format((float)$contrato['MontoEvento'], 2) : 'Sin precio registrado' ?></td>
                                <?php endif; ?>

                                <td>
                                    <span class="estado-contrato <?= strtolower(htmlspecialchars($contrato['EstadoContrato'])) ?>">
                                        <?= htmlspecialchars($contrato['EstadoContrato']) ?>
                                    </span>
                                </td>
                                    

                                <td>
                                    <a href="index.php?opcion=verContrato&amp;idContrato=<?= urlencode($contrato['idContrato']) ?>"
                                        class="btn btn-sm accion-ishume btn-neutro-ishume accion-icono" title="Ver contrato"
                                        aria-label="Ver contrato <?= htmlspecialchars($contrato['idContrato']) ?>">
                                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                    </a>
                                    <?php if (!$verEventos): ?>
                                    <a
                                        href="index.php?opcion=nuevaVenta&idContrato=<?= urlencode($contrato['idContrato']) ?>"
                                        class="btn btn-sm accion-ishume btn-ishume"
                                    >
                                        Registrar
                                    </a>
                                    <?php endif; ?>
                                    <?php if ($verEventos && $contrato['EstadoContrato'] === 'PROCESO' && empty($contrato['idVenta']) && (float)($contrato['MontoEvento'] ?? 0) > 0): ?>
                                        <button type="button" class="btn btn-sm accion-ishume btn-outline-success" data-cumplir-evento="<?= htmlspecialchars($contrato['idContrato']) ?>" data-nombre-evento="<?= htmlspecialchars($contrato['Evento']) ?>"><i class="fa-solid fa-check" aria-hidden="true"></i> Cumplido</button>
                                    <?php endif; ?>
                                    <?php if (empty($contrato['idVenta'])): ?>
                                    <button type="button" class="btn-cancelar-contrato btn btn-sm accion-ishume btn-outline-danger"
                                        data-anular-registro="<?= htmlspecialchars($contrato['idContrato']) ?>">
                                        <i class="fa-solid fa-ban" aria-hidden="true"></i> Cancelar
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>  
                <p class="mensaje-busqueda-vacia" hidden>
                    No se encontraron contratos para esa búsqueda.
                </p>              
            <?php endif; ?>

        </div>
    </section>

    <?php foreach ($grupos as $idGrupo => $grupo): ?>
    <section class="grupo-contratos vista-registros<?= ($mostrarCancelados && $idGrupo === 'cancelados') || ($mostrarCumplidos && $idGrupo === 'cumplidos') ? ' activa' : '' ?>" id="<?= $idGrupo ?>">

        <header class="titulo-grupo">
            <div>
                <h2><?= $grupo['titulo'] ?></h2>
                <?php if ($idGrupo === 'con-ventas'): ?>
                    <span>Contratos con productos registrados</span>
                <?php endif; ?>
            </div>

            <span class="contador-contratos <?= $idGrupo === 'cancelados' ? 'cancelados' : '' ?>">
                <?= count($grupo['registros']) ?>
            </span>
        </header>

        <div class="tabla-contratos-contenedor">

            <?php if (empty($grupo['registros'])): ?>

                <p class="mensaje-sin-contratos">
                    <?= $idGrupo === 'cancelados' ? 'No hay contratos cancelados.' : ($idGrupo === 'cumplidos' ? 'Todavía no hay eventos cumplidos.' : 'Todavía no hay contratos con venta.') ?>
                </p>

            <?php else: ?>
            <div class="contenedor-scroll-con-ventas">    
                <table class="tabla-contratos">
                    <thead>
                        <tr>
                            <th>Colegio / Cliente</th>
                            <th>Evento</th>
                            <th><?= $verEventos ? 'Precio' : 'Venta / Total' ?></th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($grupo['registros'] as $contrato): ?>

                            <tr data-colegio="<?= htmlspecialchars(($contrato['NombreColegio'] ?? '') . ' ' . $contrato['Nombre'] . ' ' . $contrato['Apellidos']) ?>">
                                <td>
                                    <div class="dato-principal">
                                        <?= htmlspecialchars($contrato['NombreColegio'] ?? 'Evento particular') ?>
                                    </div>
                                    <?php if (($contrato['GradoSeccion'] ?? '') !== ''): ?>
                                        <div class="dato-secundario"><?= htmlspecialchars($contrato['GradoSeccion']) ?></div>
                                    <?php endif; ?>

                                    <div class="dato-secundario">
                                        <?= htmlspecialchars($contrato['Nombre'] . ' ' . $contrato['Apellidos']) ?>
                                    </div>
                                    <div class="dato-secundario"><?= htmlspecialchars($contrato['idContrato']) ?></div>
                                </td>

                                <td>
                                    <div class="dato-principal">
                                        <?= htmlspecialchars($contrato['Evento']) ?>
                                    </div>

                                    <div class="dato-secundario">
                                        <?= date('d/m/Y', strtotime($contrato['FechaEvento'])) ?>
                                    </div>
                                </td>

                                <td>
                                    <?php if ($verEventos): ?>
                                    <?= isset($contrato['MontoEvento']) ? 'S/ ' . number_format((float)$contrato['MontoEvento'], 2) : 'Sin precio registrado' ?>
                                    <?php else: ?>
                                    <div class="dato-principal">
                                        <?= htmlspecialchars($contrato['idVenta'] ?? '—') ?>
                                    </div>

                                    <?php if ($contrato['idVenta'] !== null): ?>
                                    <div class="dato-secundario">
                                        S/ <?= number_format((float)$contrato['PrecioTotal'], 2) ?>
                                    </div>
                                    <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                

                                <td>
                                    <span class="estado-contrato <?= strtolower(htmlspecialchars($contrato['EstadoContrato'])) ?>">
                                        <?= $idGrupo === 'cumplidos' ? 'Cumplido' : htmlspecialchars($contrato['EstadoContrato']) ?>
                                    </span>
                                </td>
                                <td>
                                        <div class="acciones-contrato">

                                            <a href="index.php?opcion=verContrato&idContrato=<?= urlencode($contrato['idContrato']) ?>"
                                                class="btn btn-sm accion-ishume btn-neutro-ishume accion-icono"
                                                title="Ver contrato" aria-label="Ver contrato <?= htmlspecialchars($contrato['idContrato']) ?>">
                                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                            </a>

                                            <a href="index.php?opcion=descargarContratoPDF&idContrato=<?= urlencode($contrato['idContrato']) ?>"
                                                class="btn btn-sm accion-ishume btn-neutro-ishume accion-icono"
                                                title="Descargar PDF">
                                                    <i class="fa-solid fa-file-pdf"></i>
                                            </a>

                                            <?php if ($contrato['idVenta'] !== null): ?>
                                            <a href="index.php?opcion=ventas&idVenta=<?= urlencode($contrato['idVenta']) ?>"
                                                 class="btn btn-sm accion-ishume btn-neutro-ishume">
                                                Ir a ventas →
                                            </a>
                                            <?php endif; ?>

                                        </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>  
                <p class="mensaje-busqueda-vacia" hidden>
                    No se encontraron contratos para esa búsqueda.
                </p>             
            <?php endif; ?>

        </div>
    </section>
    <?php endforeach; ?>

</section>

<?php require __DIR__ . '/panelAnulacion.php'; ?>

<?php if ($verEventos): ?>
    <dialog id="confirmarEvento" class="panel-anulacion subpanel-ishume" aria-labelledby="tituloConfirmarEvento">
        <form method="post" action="index.php?opcion=confirmarEventoCumplido">
            <h2 id="tituloConfirmarEvento">Confirmar evento cumplido</h2>
            <p id="nombreConfirmarEvento"></p>
            <p>Al confirmar, su precio se sumará al total contratado del mes. El evento pasará a «Cumplidos».</p>
            <input type="hidden" name="idContrato" id="idConfirmarEvento">
            <input type="hidden" name="token" value="<?= htmlspecialchars($tokenCumplirEvento ?? '') ?>">
            <div class="acciones-anulacion pie-subpanel">
                <button type="button" id="cerrarConfirmarEvento" class="btn btn-sm accion-ishume btn-neutro-ishume accion-volver" autofocus><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <span>Volver</span></button>
                <button type="submit" class="btn btn-sm accion-ishume btn-outline-success">Confirmar cumplimiento</button>
            </div>
        </form>
    </dialog>
    <script>
        const panelEvento = document.getElementById('confirmarEvento');
        document.querySelectorAll('[data-cumplir-evento]').forEach(function (boton) {
            boton.addEventListener('click', function () {
                document.getElementById('idConfirmarEvento').value = boton.dataset.cumplirEvento;
                document.getElementById('nombreConfirmarEvento').textContent = boton.dataset.nombreEvento;
                panelEvento.showModal();
            });
        });
        document.getElementById('cerrarConfirmarEvento').addEventListener('click', function () {
            panelEvento.close();
        });
    </script>
<?php endif; ?>

<script>
    
document.addEventListener('DOMContentLoaded', function () {

    // Cambiar la sección visible
    const botones = document.querySelectorAll('.btn-selector[data-vista]');
    const vistas = document.querySelectorAll('.vista-registros');

    botones.forEach(function (boton) {

        boton.addEventListener('click', function () {

            const vistaSeleccionada = boton.dataset.vista;

            botones.forEach(function (item) {
                item.classList.remove('activo');
            });

            vistas.forEach(function (vista) {
                vista.classList.remove('activa');
            });

            boton.classList.add('activo');

            document.getElementById(vistaSeleccionada)
                .classList.add('activa');

        });

    });


    // BUSCADOR ÚNICO POR NOMBRE DEL COLEGIO
    const buscador = document.getElementById('buscarColegioContrato');
    const botonLimpiar = document.getElementById('limpiarBusquedaColegio');

    const filas = document.querySelectorAll(
        '.tabla-contratos tbody tr[data-colegio]'
    );

    function normalizarTexto(texto) {
        return texto
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .trim();
    }

    
    function filtrarContratos() {

        const busqueda = normalizarTexto(buscador.value);

        filas.forEach(function (fila) {

            const nombreColegio = normalizarTexto(
                fila.dataset.colegio
            );

            // Comprobar si el colegio coincide con lo escrito
            const coincide = nombreColegio.includes(busqueda);

            // Mostrar u ocultar la fila
            fila.style.display = coincide ? '' : 'none';

        });

        // Revisar cada apartado por separado
        document.querySelectorAll('.grupo-contratos').forEach(function (grupo) {

            const filasGrupo = grupo.querySelectorAll(
                'tbody tr[data-colegio]'
            );

            let coincidencias = 0;

            filasGrupo.forEach(function (fila) {
                if (fila.style.display !== 'none') {
                    coincidencias++;
                }
            });

            // Mostrar mensaje si no hay coincidencias
            const mensaje = grupo.querySelector('.mensaje-busqueda-vacia');

            if (mensaje) {
                mensaje.hidden = coincidencias > 0;
            }

        });

    }


    // Buscar mientras se escribe
    buscador.addEventListener('input', filtrarContratos);

    // Limpiar búsqueda
    botonLimpiar.addEventListener('click', function () {

        buscador.value = '';

        filtrarContratos();

        buscador.focus();

    });

});

</script>
