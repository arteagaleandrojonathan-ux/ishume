<?php $esc = static fn($valor) => htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8'); ?>

<section>
    <header class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <h1 class="h3 fw-bold mb-1"><?= $alumnoExistente ? 'Agregar ' . $tipoProducto : 'Agregar nuevo alumno' ?></h1>
            <p class="text-body-secondary mb-0"><?= $esc($venta['NombreColegio']) ?> · Venta <?= $esc($idVenta) ?></p>
        </div>
        <a class="btn btn-sm accion-ishume btn-neutro-ishume" href="<?= $esc($urlDetalle) ?>">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver
        </a>
    </header>

    <?php if ($errorAlumno): ?>
        <p class="alert alert-danger" role="alert"><?= $esc($errorAlumno) ?></p>
    <?php endif; ?>
    <?php if (!$adicionalConBeneficio): ?>
        <p class="alert alert-light">El plazo de beneficios terminó. El producto adicional se cobra a precio de lista.</p>
    <?php endif; ?>

    <form method="post" class="subpanel-ishume shadow-sm bg-white p-3 p-md-4">
        <input type="hidden" name="token" value="<?= $esc($token) ?>">
        <input type="hidden" name="clave" value="<?= $esc($clave) ?>">

        <?php if ($alumnoExistente): ?>
            <p><strong>Alumno</strong> <?= $esc($alumnoExistente['nombre']) ?></p>
        <?php else: ?>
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

        <?php if ($provinciaAlumno): ?>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="beneficioAdicional">Beneficio del alumno</label>
                <select class="form-select" id="beneficioAdicional" name="beneficio">
                    <option value="ninguno">Sin beneficio</option>
                    <option value="provincia" <?= $beneficioAlumno === 'provincia' ? 'selected' : '' ?>>Descuento de <?= $esc($provinciaAlumno['nombre']) ?> · S/ <?= number_format($provinciaAlumno['valor'] / 100, 2) ?></option>
                </select>
            </div>
        <?php endif; ?>
        <?php endif; ?>

        <fieldset>
            <legend class="h6 fw-bold">Modelo de <?= $tipoProducto ?></legend>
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
                                <input class="form-check-input" type="radio" name="idModelo" value="<?= $esc($cuadro['idModelo']) ?>" data-precio="<?= $esc($cuadro['Precio']) ?>"
                                    <?= $modeloElegido === $cuadro['idModelo'] ? 'checked' : '' ?> required>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="text-body-secondary mb-0" id="sinModelosAlumno" <?= $cuadros ? 'hidden' : '' ?>>No hay modelos disponibles con esta búsqueda.</p>
            </div>
        </fieldset>

        <?php if ($alumnoExistente): ?>
            <div class="mt-3">
                <label class="form-label fw-semibold" for="motivoAdicion">Motivo de la adición</label>
                <textarea class="form-control" id="motivoAdicion" name="motivo" maxlength="255" rows="2" required><?= $esc($motivoAdicion) ?></textarea>
            </div>
            <fieldset class="mt-3" id="pagoProductoAdicional">
                <legend class="h6 fw-bold">Pago del producto <span id="importeProductoAdicional"></span></legend>
                <label class="form-check"><input class="form-check-input" type="radio" name="pagoAdicion" value="saldo" <?= $pagaAdicion ? '' : 'checked' ?>> Sumar al saldo de la venta</label>
                <label class="form-check"><input class="form-check-input" type="radio" name="pagoAdicion" value="ahora" <?= $pagaAdicion ? 'checked' : '' ?>> Registrar pago ahora</label>
                <fieldset id="camposPagoAdicion" class="mt-2" hidden disabled>
                    <label class="form-label" for="metodoAdicion">Método de pago</label>
                    <select class="form-select mb-2" id="metodoAdicion" name="metodoAdicion" required>
                        <option value="">Selecciona un método</option>
                        <?php foreach ($metodosAdicion as $medio): ?>
                            <option value="<?= $esc($medio['idMetodoPago']) ?>" data-yape="<?= (int)$medio['RequiereCodigo'] ?>" data-transferencia="<?= (int)$medio['EsTransferencia'] ?>"
                                <?= $metodoAdicion === $medio['idMetodoPago'] ? 'selected' : '' ?>><?= $esc($medio['NombreMetodo']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label id="campoCodigoAdicion" hidden>Código de seguridad de Yape
                        <input class="form-control" name="codigoAdicion" type="text" inputmode="numeric" maxlength="3" pattern="[0-9]{3}" autocomplete="off">
                    </label>
                    <label id="campoTransferenciaAdicion" hidden>
                        <input class="form-check-input" name="transferenciaAdicion" type="checkbox" value="1"> Confirmo que recibí la transferencia
                    </label>
                </fieldset>
            </fieldset>
        <?php endif; ?>

        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between border-top mt-3 pt-3">
            <?php if (!$alumnoExistente): ?><small class="text-body-secondary">Puedes registrar un abono desde el detalle de venta.</small><?php endif; ?>
            <button class="btn accion-ishume btn-ishume ms-auto" type="submit" <?= $cuadros ? '' : 'disabled' ?>><?= $alumnoExistente ? 'Agregar producto' : 'Agregar alumno' ?></button>
        </div>
    </form>
</section>

<script src="js/agregarAlumnoVenta.js?v=<?= filemtime(__DIR__ . '/../../public/js/agregarAlumnoVenta.js') ?>" defer></script>
