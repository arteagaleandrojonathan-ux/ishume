<?php
$esc = static fn($valor) => htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
$urlCatalogo = $urlApartado . (!empty($id) ? '&modelo=' . urlencode($id) : '');
$acciones = ['agregar' => ['Agregar', 'fa-plus'], 'actualizar' => ['Actualizar', 'fa-pen-to-square'], 'eliminar' => ['Eliminar', 'fa-trash-can']];
?>

<section class="configuracion-ishume">
    <header class="mb-3">
        <h1 class="h4 fw-bold">Configuración</h1>
    </header>

    <nav class="nav nav-pills gap-2 mb-3 pestanas-configuracion" aria-label="Secciones de configuración">
        <?php foreach ($acciones as $clave => [$etiqueta, $icono]): ?>
            <?php $seleccionado = isset($apartados[$seccion]) && $modo === $clave; ?>
            <a class="nav-link<?= $seleccionado ? ' active' : '' ?>" href="<?= $url ?>&amp;modo=<?= $clave ?>"
                <?= $seleccionado ? 'aria-current="page"' : '' ?>><i class="fa-solid <?= $icono ?>" aria-hidden="true"></i> <?= $etiqueta ?></a>
        <?php endforeach; ?>
        <a class="nav-link<?= $seccion === 'apariencia' ? ' active' : '' ?>" href="<?= $url ?>&amp;seccion=apariencia"
            <?= $seccion === 'apariencia' ? 'aria-current="page"' : '' ?>><i class="fa-solid fa-palette" aria-hidden="true"></i> Apariencia</a>
    </nav>

    <?php if ($aviso): ?>
        <div class="alert alert-success py-2" role="status"><?= $esc($aviso) ?></div>
        <script>
            try { localStorage.setItem('ishume-catalogo-actualizado', String(Date.now())); } catch (error) {}
        </script>
    <?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger py-2" role="alert"><?= $esc($error) ?></div><?php endif; ?>

    <?php if (isset($apartados[$seccion])): ?>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <h2 class="h6 fw-bold mb-0 me-2"><?= $acciones[$modo][0] ?> datos</h2>
            <nav class="d-flex flex-wrap gap-2" aria-label="Datos que puedes administrar">
                <?php foreach ($apartados as $clave => $nombre): ?>
                    <a class="btn btn-sm accion-ishume <?= $clave === $seccion ? 'btn-ishume' : 'btn-neutro-ishume' ?>"
                        href="<?= $url ?>&amp;modo=<?= $modo ?>&amp;seccion=<?= $clave ?>"
                        <?= $clave === $seccion ? 'aria-current="page"' : '' ?>><?= $nombre ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
    <?php endif; ?>

    <?php if ($seccion === 'catalogo' && $modo !== 'eliminar'): ?>
        <div class="row g-3">
            <!-- Inventario y modelos archivados. -->
            <?php if ($modo === 'actualizar'): ?>
            <section class="col-xl-5">
                <div class="card p-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h2 class="h6 mb-0 fw-bold">Modelos</h2>
                        <a class="btn btn-sm accion-ishume btn-neutro-ishume" href="<?= $url ?>">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i> Nuevo modelo
                        </a>
                    </div>
                    <form action="index.php" method="get" class="input-group input-group-sm mb-3" role="search">
                        <input type="hidden" name="opcion" value="configuracion">
                        <input type="hidden" name="modo" value="actualizar">
                        <input type="search" class="form-control" name="buscar" value="<?= $esc($buscar) ?>"
                            placeholder="Nombre o código" aria-label="Nombre o código del modelo" maxlength="100">
                        <button class="btn btn-outline-secondary" type="submit">Buscar</button>
                    </form>
                    <div class="list-group lista-modelos-configuracion">
                        <?php if (!$modelos): ?><p class="text-secondary mb-0">No se encontraron modelos.</p><?php endif; ?>
                        <?php foreach ($modelos as $modelo): ?>
                            <a class="list-group-item list-group-item-action<?= $id === $modelo['idModelo'] ? ' seleccionado' : '' ?>"
                                href="<?= $url ?>&amp;modo=actualizar&amp;modelo=<?= urlencode($modelo['idModelo']) ?>&amp;buscar=<?= urlencode($buscar) ?>"
                                <?= $id === $modelo['idModelo'] ? 'aria-current="page"' : '' ?>>
                                <strong><?= $esc($modelo['NombreMaterial']) ?></strong>
                                <span class="d-flex flex-wrap justify-content-between gap-2 small text-secondary">
                                    <span><?= $esc($modelo['idModelo']) ?> · <?= $esc($modelo['NombreCategoria']) ?></span>
                                    <span><?= $modelo['Estado'] ? 'Activo' : 'Archivado' ?></span>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <!-- Datos del modelo y condiciones de compra. -->
            <section class="<?= $modo === 'actualizar' ? 'col-xl-7' : 'col-xl-8' ?>">
                <div class="card p-3 p-md-4">
                    <h2 class="h6 fw-bold mb-3"><?= $id ? 'Editar ' . $esc($id) : 'Nuevo modelo' ?></h2>
                    <?php if ($modo === 'actualizar' && !$id): ?>
                        <p class="text-secondary mb-0">Selecciona un modelo de la lista para editar sus datos.</p>
                    <?php else: ?>
                    <form action="<?= $esc($urlCatalogo) ?>" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="token" value="<?= $esc($_SESSION['token_configuracion']) ?>">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="confNombre">Nombre del modelo</label>
                                <input class="form-control" id="confNombre" name="NombreMaterial" required maxlength="100" value="<?= $esc($datos['NombreMaterial'] ?? '') ?>">
                            </div>
                            <?php foreach (['idCategoria' => ['Categoría', $categorias], 'idTipoMarco' => ['Tipo de marco', $marcos]] as $campo => [$etiqueta, $opciones]): ?>
                                <div class="col-sm-6">
                                    <label class="form-label" for="<?= $campo ?>"><?= $etiqueta ?></label>
                                    <select class="form-select" id="<?= $campo ?>" name="<?= $campo ?>" required>
                                        <option value="">Seleccionar</option>
                                        <?php foreach ($opciones as $codigo => $nombre): ?>
                                            <option value="<?= $esc($codigo) ?>" <?= ($datos[$campo] ?? '') === $codigo ? 'selected' : '' ?>><?= $esc($nombre) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php endforeach; ?>
                            <?php foreach (['Color' => 'Color', 'NivelEducativo' => 'Nivel educativo'] as $campo => $etiqueta): ?>
                                <div class="col-sm-6">
                                    <label class="form-label" for="<?= $campo ?>"><?= $etiqueta ?></label>
                                    <input class="form-control" id="<?= $campo ?>" name="<?= $campo ?>" required maxlength="100" value="<?= $esc($datos[$campo] ?? '') ?>">
                                </div>
                            <?php endforeach; ?>
                            <?php foreach (['ancho' => ['Ancho (cm)', 'TamañoHorizontal'], 'alto' => ['Alto (cm)', 'TamañoVertical']] as $campo => [$etiqueta, $columna]): ?>
                                <div class="col-6">
                                    <label class="form-label" for="<?= $campo ?>"><?= $etiqueta ?></label>
                                    <input class="form-control" type="number" id="<?= $campo ?>" name="<?= $campo ?>" min="0" max="999.99" step="0.01" required value="<?= $esc($datos[$columna] ?? '0.00') ?>">
                                </div>
                            <?php endforeach; ?>
                            <div class="col-12">
                                <label class="form-label" for="confImagen">Imagen para Inventario</label>
                                <input class="form-control" type="file" id="confImagen" name="Imagen"
                                    accept="image/jpeg,image/png,image/webp" aria-describedby="ayudaFotoConfig"
                                    <?= !$id && ($datos['idCategoria'] ?? '') === 'CAT-002' ? 'required' : '' ?>>
                                <p class="form-text mb-0" id="ayudaFotoConfig">
                                    <?= !$id ? 'Obligatoria para cuadros nuevos. ' : '' ?>JPG, PNG o WebP. Máximo 2 MB.
                                </p>
                            </div>
                        </div>
                        <fieldset class="mt-3 pt-3 border-top">
                            <legend class="h6 fw-bold">Precios y proveedor</legend>
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <label class="form-label" for="confPrecio">Precio de venta (S/)</label>
                                    <input class="form-control" id="confPrecio" name="Precio" type="number" min="0" max="99999999.99" step="0.01" required value="<?= $esc($datos['Precio'] ?? '0.00') ?>">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label" for="confCosto">Costo de compra (S/)</label>
                                    <input class="form-control" id="confCosto" name="PrecioCompra" type="number" min="0" max="99999999.99" step="0.01" required value="<?= $esc($datos['PrecioCompra'] ?? '0.00') ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="confProveedor">Proveedor</label>
                                    <select class="form-select" id="confProveedor" name="idProveedor" aria-describedby="ayudaProveedorConfig">
                                        <option value="">Sin asignar</option>
                                        <?php $proveedor = ($datos['idCategoria'] ?? '') === 'CAT-001' ? 'PRV-001' : ($datos['idProveedor'] ?? ''); ?>
                                        <?php foreach ($proveedores as $codigo => $nombre): ?>
                                            <option value="<?= $esc($codigo) ?>" <?= $proveedor === $codigo ? 'selected' : '' ?>><?= $esc($nombre) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p class="form-text mb-0" id="ayudaProveedorConfig">Los anuarios se asignan a Líder Book.</p>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="confNombreCatalogo">Nombre en el catálogo del proveedor</label>
                                    <input class="form-control" id="confNombreCatalogo" name="NombreCatalogo" maxlength="150"
                                        value="<?= $esc($datos['NombreCatalogo'] ?? '') ?>">
                                </div>
                            </div>
                        </fieldset>
                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <button class="btn btn-sm accion-ishume btn-ishume" type="submit" name="accion" value="guardar">Guardar modelo</button>
                            <?php if ($id && !$datos['Estado']): ?>
                                <button class="btn btn-sm accion-ishume btn-outline-success"
                                    type="submit" name="accion" value="activar" formnovalidate>
                                    <i class="fa-solid fa-arrow-rotate-left" aria-hidden="true"></i> Reactivar
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    <?php elseif (isset($apartados[$seccion])): ?>
        <?php require __DIR__ . '/configuracionRegistros.php'; ?>
    <?php else: ?>
        <section class="card p-3 p-md-4">
            <h2 class="h6 fw-bold">Paleta del menú y los botones</h2>
            <form id="formApariencia">
                <?php
                $paletas = [
                    'Tonos claros' => ['naranja-claro' => 'Naranja claro', 'marfil-claro' => 'Marfil claro', 'cobre-claro' => 'Cobre claro'],
                    'Tonos oscuros' => ['ishume' => 'ISHUME clásico', 'cobre' => 'Cobre', 'marfil' => 'Marfil'],
                ];
                ?>
                <?php foreach ($paletas as $grupo => $opciones): ?>
                    <section class="my-3" aria-label="<?= $grupo ?>">
                        <h3 class="h6 small fw-bold mb-2"><?= $grupo ?></h3>
                        <div class="row g-3">
                            <?php foreach ($opciones as $tema => $nombre): ?>
                                <div class="col-sm-6 col-lg-4">
                                    <label class="opcion-paleta">
                                        <input class="form-check-input" type="radio" name="tema" value="<?= $tema ?>" <?= $tema === 'ishume' ? 'checked' : '' ?>>
                                        <strong><?= $nombre ?></strong>
                                        <span class="muestra-paleta" data-muestra="<?= $tema ?>" aria-hidden="true">
                                            <span><i class="fa-solid fa-chart-line"></i> Inicio</span>
                                            <span class="muestra-paleta-activa"><i class="fa-solid fa-boxes-stacked"></i> Inventario</span>
                                            <span class="muestra-boton-paleta">Guardar</span>
                                        </span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
                <button class="btn btn-sm accion-ishume btn-ishume" type="submit">Aplicar paleta</button>
                <p class="text-success small mt-2 mb-0" id="estadoApariencia" role="status"></p>
            </form>
        </section>
    <?php endif; ?>
</section>

<?php if ($seccion === 'catalogo' && $modo === 'agregar'): ?>
    <script>
        // La imagen es necesaria si el nuevo modelo es un cuadro.
        const categoriaModelo = document.getElementById('idCategoria');
        const imagenModelo = document.getElementById('confImagen');

        function revisarImagenModelo() {
            imagenModelo.required = categoriaModelo.value === 'CAT-002';
        }

        categoriaModelo.addEventListener('change', revisarImagenModelo);
        revisarImagenModelo();
    </script>
<?php endif; ?>
