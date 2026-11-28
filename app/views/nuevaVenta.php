<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva venta - ISHUME</title>
    <?php require __DIR__ . '/recursosVistas.php'; ?>
    <link rel="stylesheet" href="css/nuevaVenta.css?v=<?= filemtime(__DIR__ . '/../../public/css/nuevaVenta.css') ?>">
    <link rel="stylesheet" href="css/tipografia.css">
    <link rel="stylesheet" href="css/avisos.css">
    <link rel="stylesheet" href="css/componentesVistas.css?v=<?= filemtime(__DIR__ . '/../../public/css/componentesVistas.css') ?>">
    <script src="js/apariencia.js"></script>
    <script src="js/avisos.js" defer></script>
</head>
<body>


    <main class="contenedor-venta">

        <header class="encabezado-venta">
            <div>
                <h1>Registrar venta</h1>
        
                <p>
                    Contrato:
                    <strong><?= htmlspecialchars($idContrato) ?></strong>
                </p>
            </div>
            <a href="index.php?opcion=listaContratos" class="btn btn-sm accion-ishume btn-neutro-ishume accion-volver">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <span>Volver</span>
            </a>
        </header>

        <div class="contenido-venta">

            <!-- SECCIÓN DE PRODUCTOS -->
            <section class="seccion-productos">

                <h2>Seleccionar productos</h2>

                <div class="busqueda-productos">
                    <input
                        type="text"
                        id="buscarProducto"
                        placeholder="Buscar por nombre o código..."
                    >
                </div>

                <div class="filtros-productos">
                    <button type="button" class="filtro activo" data-categoria="todos">
                        Todos
                    </button>

                    <button type="button" class="filtro" data-categoria="Cuadros">
                        Cuadros
                    </button>

                    <button type="button" class="filtro" data-categoria="Anuarios">
                        Anuarios
                    </button>
                </div>

                <div class="encabezado-resultados">
                    <h3>Resultados</h3>
                    <span><?= count($productos) ?> productos</span>
                </div>

                <div id="listaProductos">

                    <?php foreach ($productos as $producto): ?>

                        <article
                            class="producto"
                            data-nombre="<?= htmlspecialchars($producto['NombreMaterial']) ?>"
                            data-codigo="<?= htmlspecialchars($producto['idModelo']) ?>"
                            data-categoria="<?= htmlspecialchars($producto['NombreCategoria']) ?>"
                            >

                            <div class="imagen-producto">

                                <?php if (!empty($producto['Imagen'])): ?>

                                    <img
                                        src="<?= htmlspecialchars($producto['Imagen']) ?>"
                                        alt="<?= htmlspecialchars($producto['NombreMaterial']) ?>"
                                    >

                                <?php else: ?>

                                    <span>Sin imagen</span>

                                <?php endif; ?>

                            </div>

                            <div class="informacion-producto">
                                <h4>
                                    <?= htmlspecialchars($producto['NombreMaterial']) ?>
                                </h4>

                                <p>
                                    Código:
                                    <?= htmlspecialchars($producto['idModelo']) ?>
                                </p>

                                <p>
                                    <?= htmlspecialchars($producto['NombreCategoria']) ?>
                                </p>
                            </div>

                            <div class="precio-producto">
                                S/ <?= number_format($producto['Precio'], 2) ?>
                            </div>

                            <div class="cantidad-producto">
                                <label for="cantidad-<?= htmlspecialchars($producto['idModelo']) ?>">
                                    Cantidad:
                                </label>

                                <input
                                    type="number"
                                    class="cantidadProducto"
                                    id="cantidad-<?= htmlspecialchars($producto['idModelo']) ?>"
                                    min="1"
                                    step="1"
                                    value="1"
                                >
                            </div>

                            <button
                                type="button"
                                class="agregarProducto btn btn-sm accion-ishume btn-ishume"
                                data-id="<?= htmlspecialchars($producto['idModelo']) ?>"
                                data-nombre="<?= htmlspecialchars($producto['NombreMaterial']) ?>"
                                data-precio="<?= htmlspecialchars($producto['Precio']) ?>"
                                data-id-categoria="<?= htmlspecialchars($producto['idCategoria']) ?>"
                            >
                                <span>+</span> Agregar producto
                            </button>

                        </article>

                    <?php endforeach; ?>

                </div>

            </section>

            <!-- RESUMEN DE VENTA -->
            <aside class="seccion-resumen" id="seccionResumen">

                <h2>Resumen de venta</h2>

                <div class="contenido-resumen-venta" role="region" aria-label="Beneficio y productos de la venta" tabindex="0">
                    <?php if ($beneficios['promo'] || $beneficios['provincia']): ?>
                        <fieldset id="beneficiosVenta" class="beneficios-venta">
                            <legend>Beneficio de la venta</legend>
                            <p>Elige una opción para toda la venta.</p>
                            <label class="opcion-beneficio-venta">
                                <input type="radio" name="beneficioVenta" id="beneficioNinguno" value="ninguno" checked>
                                <span>Sin beneficio</span>
                            </label>
                            <?php if ($beneficios['provincia']): ?>
                                <?php $descuento = $beneficios['provincia']; ?>
                                <label class="opcion-beneficio-venta">
                                    <input type="radio" name="beneficioVenta" id="beneficioProvincia" value="provincia" disabled>
                                    <span>Descuento de <?= htmlspecialchars($descuento['nombre']) ?>
                                        <small><?= 'S/ ' . number_format($descuento['valor'] / 100, 2) ?> sobre el total de cuadros</small>
                                    </span>
                                </label>
                            <?php endif; ?>
                            <?php if ($beneficios['promo']): ?>
                                <label id="opcionComboVenta" class="opcion-beneficio-venta" hidden>
                                    <input type="radio" name="beneficioVenta" id="beneficioCombo" value="combo" disabled>
                                    <span>Combo anuario + cuadro
                                        <small>Cuadro a S/ <?= number_format($beneficios['promo']['precio'] / 100, 2) ?> más el precio del anuario</small>
                                    </span>
                                </label>
                                <p id="combosVenta" hidden></p>
                            <?php endif; ?>
                        </fieldset>
                    <?php endif; ?>

                    <h3 class="titulo-productos-venta">Productos agregados</h3>
                    <div id="resumenVenta" data-productos-pedido="<?= htmlspecialchars(json_encode($productosPedido), ENT_QUOTES, 'UTF-8') ?>"
                        data-beneficios="<?= htmlspecialchars(json_encode($beneficios), ENT_QUOTES, 'UTF-8') ?>">
                        <p>Aún no has agregado productos.</p>
                    </div>
                </div>

                <div class="pie-resumen-venta">
                    <dl class="importes-beneficios-venta">
                        <div><dt>Subtotal de productos</dt><dd>S/ <span id="subtotalVenta">0.00</span></dd></div>
                        <div id="filaAjusteCombo" hidden><dt>Ajuste por combo</dt><dd id="ajusteComboVenta"></dd></div>
                        <div id="filaAhorroProvincia" hidden><dt>Descuento de provincia</dt><dd>− S/ <span id="ahorroProvinciaVenta">0.00</span></dd></div>
                    </dl>

                    <div class="total-venta">
                        <span>Total</span>
                        <strong>S/ <span id="totalVenta">0.00</span></strong>
                    </div>
                    <p id="estadoCotizacionVenta" class="estado-cotizacion-venta" role="status" hidden></p>

                    <div class="acciones-resumen-venta">
                        <a href="#seccionResumen" class="ir-al-resumen btn btn-sm accion-ishume btn-neutro-ishume">Ver resumen</a>
                        <button type="button" id="registrarVenta" class="boton-registrar-venta btn btn-sm accion-ishume btn-ishume"
                            data-id-contrato="<?= htmlspecialchars($idContrato) ?>" aria-haspopup="dialog" disabled>
                            Registrar venta
                        </button>
                    </div>
                </div>

            </aside>

        </div>

    

    <!-- PANEL DE REGISTRO DE PAGOS -->
        <dialog id="panelPagos" class="dialogo-pagos subpanel-ishume" aria-labelledby="tituloPanelPagos">

            <div class="distribucion-pagos">

                <header class="cabecera-subpanel">
                    <h2 id="tituloPanelPagos" class="m-0">Registrar pago</h2>
                </header>

                <div class="cuerpo-pagos">
                    <p>
                        Total de la venta:
                        <strong>S/ <span id="totalPanelPago">0.00</span></strong>
                    </p>
                    <p id="beneficioPanelPago"></p>
                    <p>Adelanto mínimo (50 %) <strong>S/ <span id="minimoPagoVenta">0.00</span></strong></p>

                    <h3 class="h6 fw-bold">Formas de pago</h3>

                    <div id="listaPagos">

                    <!-- Aquí se agregarán los métodos de pago -->
                        <div class="fila-pago">

                            <label class="campo-pago-inicial">
                                Método de pago
                                <select class="metodo-pago form-select" required>
                                    <option value="">Selecciona</option>

                                    <?php foreach ($metodosPago as $metodo): ?>
                                        <option value="<?= htmlspecialchars($metodo['idMetodoPago']) ?>"
                                            data-requiere-codigo="<?= (int)$metodo['RequiereCodigo'] ?>"
                                            data-es-transferencia="<?= (int)$metodo['EsTransferencia'] ?>">
                                            <?= htmlspecialchars($metodo['NombreMetodo']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>

                            <label class="campo-pago-inicial">
                                Monto (S/)
                                <input type="number" class="monto-pago form-control" min="0.01" step="0.01"
                                    placeholder="0.00" required>
                            </label>

                            <div class="pago-ancho-completo campos-yape" hidden>
                                <label class="campo-pago-inicial">
                                    Código de seguridad de Yape
                                    <input type="text" class="codigo-seguridad-pago form-control" inputmode="numeric"
                                        maxlength="3" pattern="[0-9]{3}" autocomplete="off" placeholder="3 dígitos" disabled>
                                </label>
                                <small>Comprueba el código y el monto en la notificación de tu Yape.</small>
                            </div>

                            <div class="pago-ancho-completo campos-transferencia" hidden>
                                <p class="mb-2">Revisa en tu banca que el monto ingresó a tu cuenta.</p>
                                <label class="d-flex align-items-start gap-2">
                                    <input type="checkbox" class="abono-verificado-pago form-check-input" disabled>
                                    Confirmo que recibí la transferencia
                                </label>
                            </div>

                            <label class="campo-pago-inicial pago-ancho-completo">
                                Observación (opcional)
                                <textarea class="observacion-pago form-control" maxlength="500" rows="2"></textarea>
                            </label>

                        </div>

                    </div>

                    <button type="button" id="agregarMetodoPago" class="btn btn-sm accion-ishume btn-neutro-ishume">
                        + Agregar otro método de pago
                    </button>

                    <div class="resumen-pagos">

                        <p>
                            Pago a registrar
                            <strong>S/ <span id="totalPagos">0.00</span></strong>
                        </p>

                        <p>
                            Saldo pendiente:
                            <strong>S/ <span id="saldoPendiente">0.00</span></strong>
                        </p>

                    </div>

                </div>
                <div class="acciones-panel-pagos pie-subpanel">

                    <button type="button" id="cancelarPago" class="btn btn-sm accion-ishume btn-neutro-ishume">
                        Cancelar
                    </button>

                    <button type="button" id="confirmarVenta" class="btn btn-sm accion-ishume btn-ishume">
                        Confirmar venta
                    </button>

                </div>

            </div>

        </dialog>

    </main>
<script src="js/ventas.js?v=<?= filemtime(__DIR__ . '/../../public/js/ventas.js') ?>"></script>
</body>
</html>
