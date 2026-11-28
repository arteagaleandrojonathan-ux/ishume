<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Pedido de ISHUME para <?= $esc($proveedor) ?></title>
    <style>
        @page { margin: 36pt 38pt 42pt; }
        body { font: 10pt "DejaVu Sans", sans-serif; color: #211b17; }
        .marca, .productos { width: 100%; border-collapse: collapse; }
        .marca { background: #211b17; border-bottom: 3pt solid #f7931e; color: #fff; }
        .marca td { padding: 9pt 11pt; vertical-align: middle; }
        .logo { width: 39pt; }
        .marca strong { font-size: 15pt; }
        .marca p { margin: 3pt 0 0; color: #efe5da; font-size: 8.5pt; }
        .contacto { width: 155pt; text-align: right; }
        h1 { font-size: 19pt; margin: 17pt 0 8pt; }
        .datos { margin-bottom: 15pt; padding: 7pt 11pt; background: #f7f3ed; }
        .datos p { margin: 3pt 0; }
        .productos th, .productos td { padding: 8pt 10pt; border-bottom: 1pt solid #e8dfd5; }
        .productos th { background: #f5efe7; text-align: left; font-size: 9pt; }
        .productos td { vertical-align: middle; overflow-wrap: break-word; }
        .productos tbody tr:nth-child(even) { background: #faf8f4; }
        .productos .foto { width: 123pt; text-align: center; }
        .productos .cantidad { width: 61pt; text-align: center; }
        .productos .foto img { vertical-align: middle; }
        .sin-foto { color: #695e53; font-size: 8.5pt; }
        .unidades { text-align: right; padding: 7pt 10pt; background: #f5efe7; }
    </style>
</head>
<body>
    <table class="marca" aria-label="Datos de ISHUME">
        <tr>
            <?php if ($logo): ?>
                <td class="logo"><img src="<?= $esc($logo['src']) ?>" alt="Logo ISHUME"
                    style="width: <?= $logo['ancho'] ?>pt; height: <?= $logo['alto'] ?>pt;"></td>
            <?php endif; ?>
            <td>
                <strong>ISHUME</strong>
                <p><?= $esc($empresa['responsable']) ?> · Gerenta general</p>
            </td>
            <td class="contacto">
                <p>RUC <?= $esc($empresa['ruc']) ?></p>
                <p><?= $esc($empresa['telefono']) ?></p>
                <p><?= $esc($empresa['correo']) ?></p>
            </td>
        </tr>
    </table>

    <h1>Pedido al proveedor</h1>
    <div class="datos">
        <p><strong>Proveedor</strong> <?= $esc($proveedor) ?></p>
        <p><strong>Fecha</strong> <?= $esc($fecha) ?></p>
    </div>

    <table class="productos">
        <thead>
            <tr>
                <th scope="col" class="foto">Foto</th>
                <th scope="col">Nombre en su catálogo</th>
                <th scope="col" class="cantidad">Cantidad</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($productos as $producto): ?>
                <tr>
                    <td class="foto">
                        <?php if ($producto['foto']): ?>
                            <img src="<?= $esc($producto['foto']['src']) ?>" alt="<?= $esc($producto['nombre']) ?>"
                                style="width: <?= $producto['foto']['ancho'] ?>pt; height: <?= $producto['foto']['alto'] ?>pt;">
                        <?php else: ?>
                            <span class="sin-foto">Sin foto</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $esc($producto['nombre']) ?></td>
                    <td class="cantidad"><?= (int)$producto['cantidad'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p class="unidades"><strong>Total de unidades</strong> <?= array_sum(array_column($productos, 'cantidad')) ?></p>
</body>
</html>
