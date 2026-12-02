<?php
$esc = static fn($valor) => htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
$etiquetasEstado = [
    'revisar' => ['warning', 'Por revisar'],
    'confirmados' => ['success', 'Confirmado'],
    'no-cumple' => ['secondary', 'No cumple'],
    'pendientes' => ['secondary', 'Pendiente de cantidad'],
    'cancelado' => ['secondary', 'Contrato cancelado'],
    'venta-anulada' => ['secondary', 'Venta anulada'],
    'no-aplica' => ['secondary', 'No aplica'],
];
?>

<section class="obsequios">
    <header class="mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h1 class="h3 fw-bold mb-0">Obsequios | <?= $esc($secciones[$seccionObsequios] ?? 'Resumen') ?></h1>
            <nav class="d-flex flex-wrap gap-2" aria-label="Secciones de Obsequios">
                <?php foreach ($secciones as $destino => $etiqueta): ?>
                    <a class="btn btn-sm accion-ishume <?= $seccionObsequios === $destino ? 'btn-ishume' : 'btn-neutro-ishume' ?>"
                        href="<?= $esc($url) ?>&amp;estado=<?= $esc($destino) ?>"
                        <?= $seccionObsequios === $destino ? 'aria-current="location"' : '' ?>><?= $esc($etiqueta) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
        <?php if ($pestana === 'no-cumple'): ?>
            <p class="text-body-secondary mt-2 mb-0">Colegios por debajo del mínimo de alumnos requerido para el obsequio seleccionado.</p>
        <?php endif; ?>
        <?php if ($seccionObsequios !== 'resumen'): ?>
            <a class="btn btn-sm accion-ishume btn-neutro-ishume accion-volver mt-2" href="<?= $esc($url) ?>">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver al resumen
            </a>
        <?php endif; ?>
    </header>

    <form class="mb-3" method="get" action="index.php" role="search" aria-label="Buscar colegios en Obsequios">
        <input type="hidden" name="opcion" value="obsequios">
        <input type="hidden" name="estado" value="<?= $esc($pestana) ?>">
        <?php if ($filtro !== ''): ?>
            <input type="hidden" name="obsequio" value="<?= $esc($filtro) ?>">
        <?php endif; ?>
        <label for="buscarColegioObsequio" class="form-label fw-semibold">
            <?= $pestana === 'resumen' ? 'Buscar por colegio, institución o evento' : 'Buscar por colegio' ?>
        </label>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <input type="search" class="form-control w-auto flex-grow-1" id="buscarColegioObsequio"
                name="colegio" value="<?= $esc($busqueda) ?>" maxlength="150" placeholder="<?= $pestana === 'resumen' ? 'Escribe un nombre' : 'Nombre del colegio' ?>">
            <button type="submit" class="btn btn-sm accion-ishume btn-ishume">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Buscar
            </button>
            <?php if ($busqueda !== ''): ?>
                <a class="btn btn-sm accion-ishume btn-neutro-ishume" href="index.php?opcion=obsequios&amp;estado=<?= $esc($pestana) ?><?= $filtro !== '' ? '&amp;obsequio=' . urlencode($filtro) : '' ?>">Limpiar</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($pestana === 'no-cumple'): ?>
        <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Filtrar colegios por obsequio">
            <?php foreach ($filtrosNoCumple as $clave => $etiqueta): ?>
                <a href="<?= $esc($url) ?>&amp;estado=no-cumple&amp;obsequio=<?= $esc($clave) ?>"
                    class="btn btn-sm accion-ishume <?= $filtro === $clave ? 'btn-ishume' : 'btn-neutro-ishume' ?>"
                    <?= $filtro === $clave ? 'aria-current="page"' : '' ?>><?= $esc($etiqueta) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php elseif (count($pestanasVisibles) > 1): ?>
        <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Estado de los obsequios">
            <?php foreach ($pestanasVisibles as $clave => $etiqueta): ?>
                <a href="<?= $esc($url) ?>&amp;estado=<?= $esc($clave) ?>"
                    class="btn btn-sm accion-ishume <?= $pestana === $clave ? 'btn-ishume' : 'btn-neutro-ishume' ?>"
                    <?= $pestana === $clave ? 'aria-current="page"' : '' ?>>
                    <?= $esc($etiqueta) ?> <span class="badge rounded-pill text-bg-light"><?= count($bandejas[$clave]) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <?php if ($aviso && !$seleccionado): ?>
        <div class="alert alert-<?= $esc($aviso[0]) ?> py-2" role="status"><?= $esc($aviso[1]) ?></div>
    <?php endif; ?>

    <?php if ($seleccionado): ?>
        <?php
        $cantidad = $seleccionado['alumnos'];
        $puedeElegir = $cantidad >= $minPlaca;
        $cantidadBloqueada = $seleccionado['idVenta'] !== null;
        $estadoActual = $etiquetasEstado[$seleccionado['bandeja']];
        $grupoActual = $seleccionado['obsequioGrupo'];
        $respuestaActual = match ($grupoActual) {
            'FOTO_FIRMA_Y_PLACA', 'DOS_PLACAS' => 'SI',
            'FOTO_FIRMA', 'DOS_FOTOS_FIRMA' => 'NO',
            default => '',
        };
        ?>
        <dialog class="dialogo-obsequios subpanel-ishume bg-white p-3 p-md-4" id="detalleObsequio" aria-labelledby="tituloDetalleObsequio">
            <header class="cabecera-subpanel d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                <div>
                    <h2 class="mb-1 text-break" id="tituloDetalleObsequio"><?= $esc($seleccionado['colegio']) ?></h2>
                    <a class="link-secondary small" href="index.php?opcion=verContrato&amp;idContrato=<?= urlencode($seleccionado['id']) ?>">
                        Contrato
                    </a>
                    <?php if ($seleccionado['grado']): ?>
                        <span class="small text-body-secondary"> · <?= $esc($seleccionado['grado']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge rounded-pill text-bg-<?= $esc($estadoActual[0]) ?>"><?= $esc($estadoActual[1]) ?></span>
                    <a class="btn btn-sm accion-ishume btn-neutro-ishume accion-icono" id="cerrarDetalleObsequio"
                        aria-label="Cerrar panel" href="<?= $esc($url) ?>&amp;estado=<?= $esc($pestana) ?>#obsequio-<?= urlencode($seleccionado['id']) ?>" autofocus>
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </a>
                </div>
            </header>

            <?php if ($aviso): ?>
                <p class="alert alert-<?= $esc($aviso[0]) ?> py-2" role="alert"><?= $esc($aviso[1]) ?></p>
            <?php endif; ?>

            <form method="post" action="<?= $esc($url) ?>&amp;estado=<?= $esc($pestana) ?>" id="formObsequio"
                data-min-cuadro="<?= $minCuadro ?>" data-min-placa="<?= $minPlaca ?>">
                <input type="hidden" name="token" value="<?= $esc($token) ?>">
                <input type="hidden" name="idContrato" value="<?= $esc($seleccionado['id']) ?>">

                <div class="mb-3">
                    <label for="cantidadAlumnosObsequio" class="form-label fw-semibold">Cantidad de alumnos</label>
                    <input class="form-control" type="number" name="cantidadAlumnos" id="cantidadAlumnosObsequio"
                        min="<?= $cantidadBloqueada ? 0 : 1 ?>" max="4294967295" step="1" inputmode="numeric"
                        value="<?= $esc($cantidad) ?>" <?= $cantidadBloqueada ? 'readonly' : 'required' ?>>
                    <small class="text-body-secondary"><?= $esc($seleccionado['origen']) ?></small>
                    <?php if ($cantidadBloqueada): ?>
                        <a class="small d-block" href="index.php?opcion=detalleVenta&amp;idVenta=<?= urlencode($seleccionado['idVenta']) ?>">Ver venta</a>
                    <?php endif; ?>
                </div>

                <p id="avisoMinimoObsequio" class="alert alert-warning py-2" role="status"
                    <?= $cantidad === null || $cantidad >= $minCuadro ? 'hidden' : '' ?>>
                    <strong>No cumple.</strong> Se necesitan <?= $minCuadro ?> alumnos para recibir un cuadro foto firma.
                </p>

                <fieldset class="mb-3" id="regaloGrupoObsequio" <?= $puedeElegir ? '' : 'hidden disabled' ?>>
                    <legend class="h6 fw-semibold">¿El colegio quiere una placa recordatoria?</legend>
                    <div class="mb-3">
                        <?php foreach (['NO' => 'No', 'SI' => 'Sí'] as $respuesta => $etiqueta): ?>
                            <label class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="respuestaPlaca" value="<?= $esc($respuesta) ?>"
                                    <?= $respuestaActual === $respuesta ? 'checked' : '' ?>>
                                <?= $esc($etiqueta) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?php foreach ($opcionesGrupo as $respuesta => $opciones): ?>
                        <fieldset class="mb-3" data-respuesta-placa="<?= $esc($respuesta) ?>" <?= $respuestaActual === $respuesta ? '' : 'hidden disabled' ?>>
                            <legend class="h6">Elige el obsequio</legend>
                            <?php foreach ($opciones as $valor => $etiqueta): ?>
                                <label class="form-check d-block mb-1">
                                    <input class="form-check-input" type="radio" name="obsequioGrupo" value="<?= $esc($valor) ?>"
                                        <?= $respuestaActual === $respuesta && $grupoActual === $valor ? 'checked' : '' ?>>
                                    <?= $esc($etiqueta) ?>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>
                    <?php endforeach; ?>
                    <label for="estadoObsequio" class="form-label">Estado de la elección</label>
                    <select class="form-select" id="estadoObsequio" name="estado">
                        <option value="PENDIENTE">Por revisar</option>
                        <option value="CONFIRMADO" <?= $puedeElegir && $seleccionado['estado'] === 'CONFIRMADO' ? 'selected' : '' ?>>Confirmado</option>
                    </select>
                </fieldset>

                <?php if (!$cantidadBloqueada || $puedeElegir): ?>
                    <div class="border-top pt-3">
                        <button class="btn accion-ishume btn-ishume" type="submit">Guardar cambios</button>
                    </div>
                <?php endif; ?>
            </form>
        </dialog>
    <?php endif; ?>

    <section class="subpanel-ishume bg-white shadow-sm p-3" id="tablaObsequios" aria-labelledby="tituloTablaObsequios">
        <header class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-2">
            <h2 class="h6 fw-bold mb-0" id="tituloTablaObsequios">
                <?= match ($pestana) {
                    'resumen' => 'Todos los contratos',
                    'no-cumple' => $filtro === 'placa'
                        ? 'De ' . $minCuadro . ' a ' . ($minPlaca - 1) . ' alumnos'
                        : 'Menos de ' . $minCuadro . ' alumnos',
                    'pendientes' => 'Cantidad de alumnos por registrar',
                    default => $esc($pestanas[$pestana]),
                } ?>
            </h2>
            <span class="small text-body-secondary"><?= count($lista) ?> <?= count($lista) === 1 ? 'contrato' : 'contratos' ?></span>
        </header>

        <?php if ($pestana === 'pendientes'): ?>
            <p class="small text-body-secondary mb-2">Registra la cantidad de alumnos para calcular qué obsequio corresponde al aula.</p>
        <?php endif; ?>

        <?php
        $marcarNoCumple = $pestana === 'no-cumple';
        require __DIR__ . '/tablaObsequios.php';
        ?>
    </section>
</section>

<?php if ($seleccionado): ?>
    <script src="js/obsequios.js?v=<?= filemtime(__DIR__ . '/../../public/js/obsequios.js') ?>" defer></script>
<?php endif; ?>
