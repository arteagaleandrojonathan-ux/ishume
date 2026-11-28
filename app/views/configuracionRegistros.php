<?php
$urlRegistro = $urlApartado . ($id ? '&' . $campoId . '=' . urlencode($id) : '');
$camposRegistro = $seccion === 'proveedores'
    ? [
        'NombreProveedor' => ['Nombre comercial', 50, 'text'],
        'RazonSocial' => ['Razón social', 100, 'text'],
        'Ruc' => ['RUC', 11, 'text'],
        'Telefono' => ['Teléfono', 20, 'tel'],
        'Correo' => ['Correo', 100, 'email'],
    ]
    : ['NombreMarco' => ['Nombre del marco', 100, 'text']];
?>

<div class="row g-3">
    <?php if ($modo !== 'agregar'): ?>
        <section class="col-xl-5">
            <div class="card p-3">
                <h3 class="h6 fw-bold mb-3"><?= $apartados[$seccion] ?></h3>
                <form action="index.php" method="get" class="input-group input-group-sm mb-3" role="search">
                    <input type="hidden" name="opcion" value="configuracion">
                    <input type="hidden" name="seccion" value="<?= $esc($seccion) ?>">
                    <input type="hidden" name="modo" value="<?= $esc($modo) ?>">
                    <input class="form-control" type="search" name="buscar" maxlength="100" value="<?= $esc($buscar) ?>"
                        placeholder="Nombre o código" aria-label="Nombre o código">
                    <button class="btn btn-outline-secondary" type="submit">Buscar</button>
                </form>
                <div class="list-group lista-modelos-configuracion">
                    <?php if (!$registros): ?><p class="text-secondary mb-0">No hay registros.</p><?php endif; ?>
                    <?php foreach ($registros as $registro): ?>
                        <a class="list-group-item list-group-item-action<?= $id === $registro['Codigo'] ? ' seleccionado' : '' ?>"
                            href="<?= $esc($urlApartado . '&' . $campoId . '=' . urlencode($registro['Codigo']) . '&buscar=' . urlencode($buscar)) ?>"
                            <?= $id === $registro['Codigo'] ? 'aria-current="page"' : '' ?>>
                            <strong><?= $esc($registro['NombreRegistro']) ?></strong>
                            <span class="d-flex justify-content-between gap-2 small text-secondary">
                                <span><?= $esc($registro['Codigo']) ?></span>
                                <?php if (isset($registro['Estado'])): ?>
                                    <span><?= $registro['Estado'] ? 'Activo' : 'Archivado' ?></span>
                                <?php endif; ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="<?= $modo === 'agregar' ? 'col-xl-8' : 'col-xl-7' ?>">
        <div class="card p-3 p-md-4">
            <?php if ($modo !== 'agregar' && !$id): ?>
                <p class="text-secondary mb-0">Selecciona un registro de la lista.</p>
            <?php elseif ($modo === 'eliminar'): ?>
                <h3 class="h6 fw-bold mb-2"><?= $esc($datos['NombreRegistro']) ?> · <?= $esc($id) ?></h3>
                <?php if (isset($datos['Estado']) && !$datos['Estado']): ?>
                    <p class="text-secondary mb-0">El registro ya está archivado.</p>
                <?php else: ?>
                    <form action="<?= $esc($urlRegistro) ?>" method="post">
                        <input type="hidden" name="token" value="<?= $esc($_SESSION['token_configuracion']) ?>">
                        <label class="form-label" for="claveRetiro">Contraseña de autorización</label>
                        <input class="form-control" type="password" name="claveRetiro" id="claveRetiro"
                            maxlength="72" inputmode="numeric" autocomplete="off" required>
                        <button class="btn btn-sm accion-ishume btn-outline-danger mt-3" type="submit" name="accion" value="confirmar">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i> Confirmar retiro
                        </button>
                    </form>
                <?php endif; ?>
            <?php else: ?>
                <h3 class="h6 fw-bold mb-3"><?= $id ? 'Editar ' . $esc($id) : ($seccion === 'proveedores' ? 'Nuevo proveedor' : 'Nuevo tipo de marco') ?></h3>
                <form action="<?= $esc($urlRegistro) ?>" method="post">
                    <input type="hidden" name="token" value="<?= $esc($_SESSION['token_configuracion']) ?>">
                    <div class="row g-3">
                        <?php foreach ($camposRegistro as $campo => [$etiqueta, $limite, $tipo]): ?>
                            <div class="col-sm-6">
                                <label class="form-label" for="<?= $campo ?>"><?= $etiqueta ?></label>
                                <input class="form-control" id="<?= $campo ?>" name="<?= $campo ?>" type="<?= $tipo ?>" maxlength="<?= $limite ?>"
                                    value="<?= $esc($datos[$campo] ?? '') ?>" <?= in_array($campo, ['Telefono', 'Correo'], true) ? '' : 'required' ?>
                                    <?= $campo === 'Ruc' ? 'inputmode="numeric" pattern="[0-9]{11}"' : '' ?>>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="d-flex gap-2 flex-wrap mt-4">
                        <button class="btn btn-sm accion-ishume btn-ishume" type="submit" name="accion" value="guardar">Guardar</button>
                        <?php if ($id && $seccion === 'proveedores' && !$datos['Estado']): ?>
                            <button class="btn btn-sm accion-ishume btn-outline-success" type="submit" name="accion" value="activar" formnovalidate>Reactivar</button>
                        <?php endif; ?>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </section>
</div>
