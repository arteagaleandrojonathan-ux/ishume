<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" >
    <?php require __DIR__ . '/recursosVistas.php'; ?>
    <link rel="stylesheet" href="../public/css/PanelPrincipal.css">
    <link rel="stylesheet" href="css/tipografia.css">
    <link rel="stylesheet" href="css/avisos.css">
    <script src="js/avisos.js" defer></script>

    <?php
    $estilosVista = [
        'catalogosProveedores' => 'CatalogosProveedores', 'compra' => 'Compra',
        'contratos' => 'contratos', 'dashboard' => 'dashboard', 'detalleVenta' => 'detalleVenta',
        'inventario' => 'inventario', 'listaContratos' => 'ListaContratos',
        'nuevoContrato' => 'NuevoContrato', 'nuevoContratoEvento' => 'NuevoContrato',
        'papelera' => 'Papelera', 'productosPorComprar' => 'CatalogoSolicitudes',
        'registrosCompra' => 'RegistrosCompra', 'resumenVentas' => 'contratos',
        'ventas' => 'ventas', 'verContrato' => 'VerContrato',
    ];
    if (isset($estilosVista[$vista])): ?>
        <link rel="stylesheet" href="css/<?= $estilosVista[$vista] ?>.css">
    <?php endif; ?>

    <?php if (in_array($vista, ['ventas', 'listaContratos', 'compra'], true)): ?>
        <link rel="stylesheet" href="css/panelAnulacion.css">
    <?php endif; ?>
    <link rel="stylesheet" href="css/componentesVistas.css">
    <title>ISHUME</title>
</head>
<body>
    <div>
        
        <div class="PanelPrincipal">

            <!-- Botón del menú (solo se ve en celular y tablet vertical) -->
            <input type="checkbox" id="menu-toggle" class="menu-toggle" aria-label="Abrir o cerrar menú" aria-controls="menuPrincipal">

            <label for="menu-toggle" class="menu-boton">
                <span class="menu-icono" aria-hidden="true"></span>
                <img class="marca-menu-movil" src="img/logo_ishume03.jpg" alt="" width="357" height="475">
            </label>

            <label for="menu-toggle" class="menu-fondo"></label>


    <!-- Menu parte izqueirda -->
            <aside class="menu" id="menuPrincipal">
                <a href="index.php?opcion=dashboard" class="logo" aria-label="Inicio de ISHUME">
                    <img class="marca-menu" src="img/logo_ishume03.jpg" alt="" width="357" height="475">
                </a>

                <nav aria-label="Navegación principal">
                    <a href="index.php?opcion=dashboard" <?= $vista === 'dashboard' ? 'class="activo" aria-current="page"' : '' ?>>
                        <i class="fa-solid fa-chart-line" aria-hidden="true"></i> Inicio
                    </a>

                    <a href="index.php?opcion=contratos" <?= in_array($vista, ['contratos', 'listaContratos', 'nuevoContrato', 'nuevoContratoEvento', 'verContrato'], true) ? 'class="activo" aria-current="location"' : '' ?>>
                        <i class="fa-regular fa-file-lines" aria-hidden="true"></i> Contratos
                    </a>

                    <a href="index.php?opcion=productosPorComprar" <?= $vista === 'productosPorComprar' ? 'class="activo" aria-current="page"' : '' ?>>
                        <i class="fa-solid fa-list-check" aria-hidden="true"></i> Abastecimiento
                    </a>

                    <a href="index.php?opcion=compra" <?= in_array($vista, ['compra', 'registrosCompra', 'catalogosProveedores'], true) ? 'class="activo" aria-current="location"' : '' ?>>
                        <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i> Compras
                    </a>

                    <a href="index.php?opcion=ventas" <?= in_array($vista, ['ventas', 'detalleVenta', 'resumenVentas'], true) ? 'class="activo" aria-current="location"' : '' ?>>
                        <i class="fa-solid fa-receipt" aria-hidden="true"></i> Ventas
                    </a>

                    <div class="menu-inventario">
                        <a href="index.php?opcion=inventario" <?= $vista === 'inventario' ? 'class="activo" aria-current="page"' : '' ?>>
                            <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i> Inventario
                        </a>
                        <a href="index.php?opcion=papelera" class="subopcion-inventario<?= $vista === 'papelera' ? ' activo' : '' ?>" <?= $vista === 'papelera' ? 'aria-current="page"' : '' ?>>
                            Papelera
                        </a>
                    </div>

                    <a href="index.php?opcion=configuracion" <?= $vista === 'configuracion' ? 'class="activo" aria-current="page"' : '' ?>>
                        <i class="fa-solid fa-gear" aria-hidden="true"></i> Configuración
                    </a>
                </nav>
            </aside>
            
        <!-- CONTENIDO PRINCIPAL -->
            <main class="contenido">

            
                <?php
                
                require_once __DIR__ . '/' . $vista . '.php';

                ?>
            
            </main>
            
        </div>
    </div>

</body>
    <?php if ($vista == 'inventario'): ?>
        <script src="js/bajaInventario.js"></script>
        <script src="js/editarModelo.js"></script>
        <script src="js/detalleModelo.js"></script>
    <?php endif; ?>

<?php if ($vista == 'compra'): ?>
    <script src="js/compra.js"></script>
<?php endif; ?>

<?php if ($vista === 'productosPorComprar'): ?>
    <script src="js/productosPorComprar.js"></script>
<?php endif; ?>

<?php if ($vista == 'detalleVenta'): ?>
    <script src="js/ventas.js"></script>
<?php endif; ?>

</html>
