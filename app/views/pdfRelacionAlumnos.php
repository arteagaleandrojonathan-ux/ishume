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
        .productos { table-layout: fixed; font-size: 9pt; }
        .productos td { vertical-align: top; overflow-wrap: break-word; }
        .productos img { display: block; margin-top: 5pt; }
        .col-modelo { width: 116pt; }
        .col-unidades { width: 25pt; }
        .col-precio { width: 66pt; }
        .importe { text-align: right; white-space: nowrap; }
        .sin-alumno { color: #655b52; }
        .total-relacion th, .total-relacion td { background: #fff0db; font-weight: bold; }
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

    <h1>Relación de alumnos, cuadros y anuarios</h1>
    <div class="datos">
        <p><strong><?= isset($solicitud['idVenta']) ? 'Venta' : 'Solicitud' ?></strong> <?= $esc($codigo) ?></p>
        <p><strong>Centro educativo</strong> <?= $esc($solicitud['Colegio']) ?></p>
        <?php if ($solicitud['GradoSeccion']): ?>
            <p><strong>Grado y sección</strong> <?= $esc($solicitud['GradoSeccion']) ?></p>
        <?php endif; ?>
        <p><strong>Representante</strong> <?= $esc(trim($solicitud['Nombre'] . ' ' . ($solicitud['Apellidos'] ?? ''))) ?></p>
    </div>

    <h2>Productos y alumnos</h2>
    <table class="productos">
        <thead>
            <tr>
                <th scope="col" class="col-modelo">Modelo</th>
                <th scope="col">Nombres y apellidos</th>
                <th scope="col" class="col-unidades importe">Unid.</th>
                <th scope="col" class="col-precio importe">Precio unit.</th>
                <th scope="col" class="col-precio importe">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($filas as $fila): ?>
                <tr>
                    <td>
                        <strong><?= $esc($fila['nombre']) ?></strong>
                        <?php if ($fila['foto']): ?>
                            <img src="<?= $esc($fila['foto']['src']) ?>" alt="<?= $esc($fila['nombre']) ?>"
                                style="width: <?= $fila['foto']['ancho'] ?>pt; height: <?= $fila['foto']['alto'] ?>pt;">
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php foreach ($fila['alumnos'] as $alumno): ?><div><?= $esc($alumno) ?></div><?php endforeach; ?>
                        <?php if (!$fila['alumnos']): ?><span class="sin-alumno">Sin asignar</span><?php endif; ?>
                    </td>
                    <td class="importe"><?= $fila['cantidad'] ?></td>
                    <td class="importe">S/ <?= number_format($fila['unitario'] / 100, 2) ?></td>
                    <td class="importe">S/ <?= number_format($fila['subtotal'] / 100, 2) ?></td>
                </tr>
            <?php endforeach; ?>
            <tr class="total-relacion">
                <th colspan="4"><?= isset($solicitud['idVenta']) ? 'Total de la venta' : 'Total estimado de la solicitud' ?></th>
                <td class="importe">S/ <?= number_format((float)$totalRelacion, 2) ?></td>
            </tr>
        </tbody>
    </table>
</body>
</html>
