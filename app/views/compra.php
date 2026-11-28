<?php $compraRegistrada = ($_GET['registro'] ?? '') === 'exito'; ?>
<div id="confirmacionCompra" class="mensaje-compra-exito" role="status" tabindex="-1" <?= $compraRegistrada ? '' : 'hidden' ?>>
        Compra registrada correctamente.
        <a class="enlace-whatsapp-compra" <?= !empty($enlaceWhatsApp) ? 'href="' . htmlspecialchars($enlaceWhatsApp) . '"' : 'hidden' ?> target="_blank" rel="noopener noreferrer">Abrir mensaje en WhatsApp</a>
</div>

<?php if (is_string($_GET['error'] ?? null) && $_GET['error'] !== ''): ?>
    <p role="alert"><?= htmlspecialchars($_GET['error']) ?></p>
<?php endif; ?>


<div class="acceso-pedidos-compra">
    <a href="index.php?opcion=productosPorComprar" class="boton-ver-registros btn btn-sm accion-ishume btn-neutro-ishume">Productos por comprar</a>
    <span>Revisa los pedidos que llegaron del catálogo de clientes.</span>
</div>

<div class="formulario-compra">
    <form
        method="POST"
        action="index.php?opcion=registrarCompra"
        id="formCompra"
    >

        <input
            type="hidden"
            name="productos"
            id="productosCompra"
        >

        <!-- =====================================================
             DATOS DEL PROVEEDOR
        ====================================================== -->
        <div class="seccion-proveedor">
            <div class="datos-proveedor">

                <!-- PROVEEDOR -->
                <div class="campo-compra campo-proveedor">
                    <label for="proveedor">Proveedor</label>

                    <select
                        id="proveedor"
                        name="idProveedor"
                    >

                        <option
                            value=""
                            data-ruc=""
                            data-telefono=""
                        >
                            Seleccionar proveedor
                        </option>

                        <?php foreach ($Proveedores as $proveedor): ?>

                            <option
                                value="<?= $proveedor['idProveedor'] ?>"
                                data-ruc="<?= htmlspecialchars($proveedor['Ruc']) ?>"
                                data-telefono="<?= htmlspecialchars($proveedor['Telefono'] ?? '') ?>"
                            >

                                <?= htmlspecialchars($proveedor['NombreProveedor']) ?>

                            </option>

                        <?php endforeach; ?>
                    </select>
                </div>


                <!-- RUC -->
                <div class="campo-compra campo-ruc">
                    <label for="rucProveedor">RUC</label>
                    <input
                        type="text"
                        id="rucProveedor"
                        value=""
                        placeholder="—"
                        readonly
                    >
                </div>


                <!-- TELÉFONO -->
                <div class="campo-compra campo-telefono">
                    <label for="telefonoProveedor">Teléfono</label>

                    <input
                        type="text"
                        id="telefonoProveedor"
                        value=""
                        placeholder="—"
                        readonly
                    >
                </div>
            </div>
        </div>



        <!-- =====================================================
             PRODUCTOS DE LA COMPRA
        ====================================================== -->
        <div class="productos-compra">
            <div class="titulo-seccion-compra">
                <h2>Productos de la compra</h2>
                <p id="estadoCatalogoCompra" aria-live="polite">Selecciona un proveedor para ver su catálogo.</p>
            </div>


            <!-- =================================================
                 AGREGAR PRODUCTO
            ================================================== -->
            <div class="agregar-producto">
                        
                <!-- MODELO -->
                <div class="campo-compra campo-buscador-producto">
                    <label for="buscarProducto">
                        Producto
                    </label>

                    <input
                        type="text"
                        id="buscarProducto"
                        placeholder="Buscar por nombre, serie o nivel"
                        autocomplete="off"
                        disabled
                    >

                    <input
                        type="hidden"
                        id="modeloSeleccionado"
                    >
                    <small id="productoElegidoCompra" aria-live="polite"></small>
                </div>

                <script type="application/json" id="datosCatalogosCompra"><?= json_encode($catalogos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>


                <!-- CANTIDAD -->
                <div class="campo-compra">
                    <label for="cantidad">
                        Cantidad
                    </label>

                    <input
                        type="number"
                        id="cantidad"
                        name="Cantidad"
                        min="1"
                        step="1"
                        placeholder="0"
                    >
                </div>


                <!-- PRECIO DE COMPRA -->
                <div class="campo-compra">
                    <label for="precioCompra">
                        Precio de compra
                    </label>

                    <input
                        type="number"
                        id="precioCompra"
                        name="PrecioCompra"
                        min="0.01"
                        step="0.01"
                        placeholder="0.00"
                    >
                </div>


                <!-- AGREGAR -->
                <button
                    type="button"
                    class="boton-agregar-producto btn btn-sm accion-ishume btn-ishume"
                >
                    + Agregar
                </button>
            </div>

            <div id="sugerenciasProductos" class="catalogo-compra" aria-label="Productos del proveedor" hidden></div>



            <!-- =================================================
                 DETALLE DE PRODUCTOS
            ================================================= -->   
            <div class="detalle-compra">
                <table class="tabla-detalle-compra">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Cantidad</th>
                            <th>Precio compra</th>
                            <th>Subtotal</th>
                            <th>Acción</th>
                        </tr>
                    </thead>

                    <tbody id="listaProductosCompra">
                        <!--
                            JavaScript agregará aquí
                            los productos seleccionados.
                        -->
                    </tbody>
                </table>
            </div>

            <!-- =================================================
                 TOTAL
            ================================================== -->
            <div class="total-compra">
                <span> Total de compra:</span>
                <strong id="totalCompra"> S/ 0.00</strong>
            </div>

        </div>



        <!-- =====================================================
             OBSERVACIÓN
        ====================================================== -->
        <div class="seccion-observacion">

            <div class="titulo-seccion-compra">
                <h2> Observación</h2>
                <p> Agregue información adicional sobre la compra</p>
            </div>

            <div class="campo-compra">
                <textarea
                    id="observacion"
                    name="Observacion"
                    maxlength="500"
                    placeholder="Escriba una observación sobre la compra..."
                ></textarea>
            </div>
        </div>

        <!-- =====================================================
             ACCIONES
        ====================================================== -->
        <div class="acciones-compra">
            <a href="index.php?opcion=catalogosProveedores" class="boton-ver-registros btn btn-sm accion-ishume btn-neutro-ishume">Ver catálogos</a>
            <button
                type="button"
                class="boton-cancelar-compra btn btn-sm accion-ishume btn-neutro-ishume"
            >
                Cancelar
            </button>


            <button
                type="submit"
                class="boton-registrar-compra btn btn-sm accion-ishume btn-ishume"
            >
                Confirmar compra
            </button>

            <a
                 href="index.php?opcion=registrosCompra"
                 class="boton-ver-registros btn btn-sm accion-ishume btn-neutro-ishume"
            >
                Ver Registros
            </a>
        </div>
    </form>

    <dialog id="panelPagoCompra" class="panel-anulacion panel-pago-compra subpanel-ishume" aria-labelledby="tituloPagoCompra">
        <header class="cabecera-subpanel mb-3">
            <h2 class="mb-0" id="tituloPagoCompra">Pago de la compra</h2>
        </header>
        <div class="resumen-pago-compra">
            <p><span>Total de la compra</span><strong id="totalPagoCompra"></strong></p>
            <p><span>Cuadros · pago completo</span><strong id="importeCuadrosCompra"></strong></p>
        </div>
        <div id="bloqueAbonoAnuarios" class="bloque-abono-compra" hidden>
            <p><span>Total de anuarios</span><strong id="importeAnuariosCompra"></strong></p>
            <label for="abonoAnuarios">Abono por anuarios (S/)</label>
            <input id="abonoAnuarios" name="abonoAnuarios" form="formCompra" type="number" min="0" step="0.01" aria-describedby="limiteAbonoCompra errorAbonoCompra" disabled>
            <p id="limiteAbonoCompra" class="ayuda-abono-compra"></p>
            <p id="errorAbonoCompra" class="error-abono-compra" role="status" hidden></p>
            <div id="bloqueMotivoSinAbono" hidden>
                        <label for="motivoSinAbono">Motivo para dejar los anuarios sin abono</label>
                        <input id="motivoSinAbono" name="motivoSinAbono" form="formCompra" type="text" maxlength="255" disabled>
            </div>
        </div>
        <div class="resumen-pago-compra total-pago-ahora">
            <p><span>A pagar ahora</span><strong id="importePagoAhora"></strong></p>
            <p id="filaSaldoAnuarios" hidden><span>Saldo de anuarios</span><strong id="saldoAnuariosCompra"></strong></p>
        </div>

        <fieldset class="medios-pago-compra">
            <legend>Medio de pago</legend>
            <label><input type="radio" form="formCompra" name="medioPagoPrueba" value="yape" checked> Yape</label>
            <label><input type="radio" form="formCompra" name="medioPagoPrueba" value="transferencia"> Transferencia bancaria</label>
        </fieldset>

        <div id="pagoCompraYape">
            <p>Confirma en la app de Yape que realizaste el pago.</p>
            <p id="avisoWhatsAppProveedor" class="ayuda-abono-compra" hidden>WhatsApp del proveedor pendiente de configurar.</p>
            <div id="qrYapeProveedor" hidden>
                        <div class="qr-yape-compra">
                            <img src="img/qr-yape-compra.png?v=2" alt="QR de Yape de Alexis, proveedor de prueba">
                        </div>
                        <label for="numeroYapeProveedor">O paga por número · Alexis (prueba)</label>
                        <div class="copiar-numero-yape">
                            <input id="numeroYapeProveedor" type="tel" value="953203115" readonly>
                            <button id="copiarNumeroYape" class="btn btn-sm accion-ishume btn-neutro-ishume" type="button">Copiar número</button>
                        </div>
                        <p id="estadoCopiarYape" role="status"></p>
            </div>

            <label for="codigoSeguridadYape">Código de seguridad del comprobante (obligatorio)</label>
            <input id="codigoSeguridadYape" form="formCompra" name="codigoSeguridadYape" type="text" inputmode="numeric" pattern="[0-9]{3}" maxlength="3" placeholder="3 dígitos" autocomplete="off">
            <label class="pago-verificado"><input type="checkbox" id="yapeVerificadoCompra" form="formCompra" name="yapeVerificado" value="1"> Verifiqué el pago en Yape</label>
        </div>

        <p id="pagoCompraTransferencia" hidden>Los datos bancarios se agregarán más adelante.</p>
        <p id="errorPagoCompra" role="alert" hidden></p>
        <div class="acciones-anulacion pie-subpanel">
            <button type="button" id="volverPagoCompra" class="btn btn-sm accion-ishume btn-neutro-ishume accion-volver"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <span>Volver</span></button>
            <button type="button" id="guardarPagoCompra" class="confirmar-anulacion btn btn-sm accion-ishume btn-ishume" hidden>Abrir mensaje</button>
        </div>
    </dialog>
</div>
