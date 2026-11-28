<?php
$proveedor = $_GET['proveedor'] ?? 'PRV-002';
if (!is_string($proveedor) || !isset($catalogos[$proveedor])) {
    $proveedor = array_key_first($catalogos);
}
$catalogo = $catalogos[$proveedor] ?? null;
$productosPorNivel = [];
foreach ($catalogo['productos'] ?? [] as $producto) {
    $productosPorNivel[$producto['nivel']][] = $producto;
}
?>

<section class="catalogos-proveedores">
    <header class="encabezado-catalogo">
        <h1>Catálogos de proveedores</h1>
        <a href="index.php?opcion=compra" class="btn btn-sm accion-ishume btn-neutro-ishume accion-volver"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <span>Volver</span></a>
    </header>

    <nav class="proveedores-catalogo" aria-label="Proveedores">
        <?php foreach ($catalogos as $codigo => $opcion): ?>
            <a href="index.php?opcion=catalogosProveedores&amp;proveedor=<?= urlencode($codigo) ?>"
                <?= $codigo === $proveedor ? 'aria-current="page"' : '' ?>>
                <strong><?= htmlspecialchars($opcion['nombre']) ?></strong>
                <span><?= htmlspecialchars($opcion['categoria']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$catalogo): ?>
        <p class="catalogo-vacio">Todavía no hay proveedores activos.</p>
    <?php elseif (!$productosPorNivel): ?>
        <p class="catalogo-vacio">El catálogo de <?= htmlspecialchars($catalogo['nombre']) ?> todavía está pendiente.</p>
    <?php else: ?>
        <?php foreach ($productosPorNivel as $nivel => $productosNivel): ?>
            <section class="nivel-catalogo">
                <h2><?= htmlspecialchars($nivel) ?></h2>
                <div class="productos-catalogo">
                    <?php foreach ($productosNivel as $producto): ?>
                        <article>
                            <a href="<?= htmlspecialchars($producto['imagen']) ?>" target="_blank" rel="noopener noreferrer"
                                aria-label="Ampliar ficha de <?= htmlspecialchars($producto['nombre']) ?><?= isset($producto['pagina']) ? ', página ' . (int)$producto['pagina'] : '' ?>">
                                <img src="<?= htmlspecialchars($producto['imagen']) ?>" alt="" loading="lazy" decoding="async">
                            </a>
                            <div class="nombre-producto-catalogo">
                                <h3><?= htmlspecialchars($producto['nombre']) ?></h3>
                                <p><?= htmlspecialchars($producto['serie']) ?><?= isset($producto['pagina']) ? ' · Pág. ' . (int)$producto['pagina'] : '' ?></p>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
