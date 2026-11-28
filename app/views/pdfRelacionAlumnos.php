<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Relación de alumnos <?= $esc($codigo) ?> | ISHUME</title>
    <style>
        @page { margin: 36pt 38pt 42pt; }
        body { font: 10pt "DejaVu Sans", sans-serif; color: #211b17; }
        .marca { background: #211b17; border-bottom: 3pt solid #f7931e; color: #fff; }
        .marca td { padding: 9pt 11pt; border: 0; vertical-align: middle; }
        .celda-logo { width: 41pt; }
        .marca strong { font-size: 16pt; }
        .marca p { margin: 3pt 0 0; color: #eee3d7; font-size: 8.5pt; }
        .contacto { text-align: right; width: 145pt; }
        h1 { margin: 15pt 0 8pt; font-size: 18pt; }
        h2 { margin: 16pt 0 6pt; font-size: 12pt; }
        .datos { padding: 7pt 11pt; background: #f7f3ed; }
        .datos p { margin: 3pt 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 5pt 8pt; border-bottom: 1pt solid #e8dfd5; text-align: left; }
        th { background: #f5efe7; font-size: 9pt; }
        tr:nth-child(even) td { background: #faf8f4; }
        .numero { width: 28pt; text-align: center; }
        .cantidad { width: 60pt; text-align: right; }
        .grupo-modelo { margin-top: 17pt; }
        .modelo th { background: #f7f3ed; padding: 9pt 11pt; }
        .modelo h3 { margin: 0; font-size: 12pt; }
        .modelo p { margin: 3pt 0 7pt; font-weight: normal; }
        .modelo img { display: block; }
    </style>
</head>
<body>
    <table class="marca" aria-label="Datos de ISHUME">
        <tr>
            <?php if ($logo): ?>
                <td class="celda-logo"><img src="<?= $esc($logo['src']) ?>" alt="Logo ISHUME"
                    style="width: <?= $logo['ancho'] ?>pt; height: <?= $logo['alto'] ?>pt;"></td>
            <?php endif; ?>
            <td><strong>ISHUME</strong><p>Productora audiovisual</p></td>
            <td class="contacto">
                <?php if ($empresa['ruc'] !== ''): ?><p>RUC <?= $esc($empresa['ruc']) ?></p><?php endif; ?>
                <p><?= $esc($empresa['telefono']) ?></p>
                <p><?= $esc($empresa['correo']) ?></p>
            </td>
        </tr>
    </table>

    <h1>Relación de alumnos y cuadros</h1>
    <div class="datos">
        <p><strong><?= isset($solicitud['idVenta']) ? 'Venta' : 'Solicitud' ?></strong> <?= $esc($codigo) ?></p>
        <p><strong>Centro educativo</strong> <?= $esc($solicitud['Colegio']) ?></p>
        <?php if ($solicitud['GradoSeccion']): ?>
            <p><strong>Grado y sección</strong> <?= $esc($solicitud['GradoSeccion']) ?></p>
        <?php endif; ?>
        <p><strong>Representante</strong> <?= $esc(trim($solicitud['Nombre'] . ' ' . ($solicitud['Apellidos'] ?? ''))) ?></p>
    </div>

    <h2>Modelos solicitados</h2>
    <table>
        <thead><tr><th scope="col">Modelo</th><th scope="col" class="cantidad">Unidades</th></tr></thead>
        <tbody>
            <?php foreach ($solicitud['productos'] as $producto): ?>
                <tr><td><?= $esc($producto['NombreProducto']) ?></td><td class="cantidad"><?= (int)$producto['Cantidad'] ?></td></tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Asignación de cuadros</h2>
    <?php foreach ($grupos as $grupo): ?>
        <div class="grupo-modelo">
            <table>
                <thead>
                    <tr class="modelo">
                        <th colspan="2">
                            <h3><?= $esc($grupo['nombre']) ?></h3>
                            <p><?= count($grupo['alumnos']) ?> <?= count($grupo['alumnos']) === 1 ? 'cuadro' : 'cuadros' ?></p>
                            <?php if ($grupo['imagen']): ?>
                                <img src="<?= $esc($grupo['imagen']['src']) ?>" alt="<?= $esc($grupo['nombre']) ?>"
                                    style="width: <?= $grupo['imagen']['ancho'] ?>pt; height: <?= $grupo['imagen']['alto'] ?>pt;">
                            <?php endif; ?>
                        </th>
                    </tr>
                    <tr><th scope="col" class="numero">N.º</th><th scope="col">Nombres y apellidos</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($grupo['alumnos'] as $indice => $alumno): ?>
                        <tr><td class="numero"><?= $indice + 1 ?></td><td><?= $esc($alumno) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endforeach; ?>
</body>
</html>
