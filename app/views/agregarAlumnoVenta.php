<?php $esc = static fn($valor) => htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8'); ?>

<section>
    <header class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <h1 class="h3 fw-bold mb-1">Agregar alumno</h1>
            <p class="text-body-secondary mb-0"><?= $esc($venta['NombreColegio']) ?> · Venta <?= $esc($idVenta) ?></p>
        </div>
        <a class="btn btn-sm accion-ishume btn-neutro-ishume" href="<?= $esc($urlDetalle) ?>">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver
        </a>
    </header>

    <?php if ($errorAlumno): ?>
        <p class="alert alert-danger" role="alert"><?= $esc($errorAlumno) ?></p>
    <?php endif; ?>

    <form method="post" class="subpanel-ishume shadow-sm bg-white p-3 p-md-4">
        <input type="hidden" name="token" value="<?= $esc($token) ?>">
        <input type="hidden" name="clave" value="<?= $esc($clave) ?>">

        <div class="row g-3 mb-4">
            <div class="col-sm-6">
                <label class="form-label fw-semibold" for="nombresAlumnoVenta">Nombres</label>
                <input class="form-control" id="nombresAlumnoVenta" name="nombres" maxlength="100" value="<?= $esc($nombres) ?>" required>
            </div>
            <div class="col-sm-6">
                <label class="form-label fw-semibold" for="apellidosAlumnoVenta">Apellidos</label>
                <input class="form-control" id="apellidosAlumnoVenta" name="apellidos" maxlength="100" value="<?= $esc($apellidos) ?>" required>
            </div>
        </div>

        <fieldset>
            <legend class="h6 fw-bold">Cuadro del alumno</legend>
            <label for="buscarModeloAlumno" class="visually-hidden">Buscar modelo</label>
            <input class="form-control mb-3" type="search" id="buscarModeloAlumno" placeholder="Buscar por nombre o código">

            <div class="overflow-auto" style="max-height: 52dvh" tabindex="0" aria-label="Modelos de cuadros">
                <div class="row row-cols-2 row-cols-sm-3 row-cols-xl-5 g-2 mx-0">
                    <?php foreach ($cuadros as $cuadro): ?>
                        <div class="col" data-modelo-alumno="<?= $esc($cuadro['NombreMaterial'] . ' ' . $cuadro['idModelo']) ?>">
                            <label class="card h-100 p-2">
                                <?php if ($cuadro['Imagen']): ?>
                                    <span class="ratio ratio-1x1 bg-light rounded overflow-hidden">
                                        <img class="object-fit-contain" src="<?= $esc($cuadro['Imagen']) ?>" alt="" loading="lazy">
                                    </span>
                                <?php endif; ?>
                                <span class="fw-semibold text-break mt-2"><?= $esc($cuadro['NombreMaterial']) ?></span>
                                <span class="small text-body-secondary"><?= $esc($cuadro['idModelo']) ?> · S/ <?= number_format((float)$cuadro['Precio'], 2) ?></span>
                                <input class="form-check-input" type="radio" name="idModelo" value="<?= $esc($cuadro['idModelo']) ?>"
                                    <?= $modeloElegido === $cuadro['idModelo'] ? 'checked' : '' ?> required>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="text-body-secondary mb-0" id="sinModelosAlumno" <?= $cuadros ? 'hidden' : '' ?>>No hay cuadros disponibles con esta búsqueda.</p>
            </div>
        </fieldset>

        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between border-top mt-3 pt-3">
            <small class="text-body-secondary">Puedes registrar un abono después desde el detalle de venta.</small>
            <button class="btn accion-ishume btn-ishume" type="submit" <?= $cuadros ? '' : 'disabled' ?>>Agregar alumno</button>
        </div>
    </form>
</section>

<script src="js/agregarAlumnoVenta.js?v=<?= filemtime(__DIR__ . '/../../public/js/agregarAlumnoVenta.js') ?>" defer></script>
