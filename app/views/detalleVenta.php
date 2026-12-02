<?php
function escaparDetalle($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}
$totalPagar = (float) $venta['PrecioTotal'];

$totalPagado = 0;

foreach ($pagos as $pago) {
    $totalPagado += (float) $pago['Monto'];
}

$saldoPendiente = max(0, $totalPagar - $totalPagado);
$estadoVenta = strtoupper(trim($venta['EstadoVenta']));
$puedeRegistrarPago = $estadoVenta !== 'ANULADA' && $saldoPendiente > 0;
$fechaEntregaGuardada = substr((string)$venta['FechaEntrega'], 0, 10);
$fechaPagoGuardada = substr((string)$venta['FechaLimitePago'], 0, 10);
$fechasObligatorias = $estadoVenta !== 'ANULADA' && (!$fechaEntregaGuardada || !$fechaPagoGuardada);
$pedidoProveedor = $totalPagado > 0 && $estadoVenta !== 'ANULADA' && $venta['EstadoContrato'] !== 'CANCELADO'
    ? (int)$venta['SolicitudPorPedir'] : 0;
?>

<section class="detalle-venta">

    <?php if ($pedidoProveedor): ?>
        <aside id="avisoPedidoProveedor" class="aviso-pedido-proveedor card shadow" aria-labelledby="tituloAvisoProveedor"
            data-venta="<?= escaparDetalle($venta['idVenta'] . '-' . $venta['FechaContrato']) ?>"
            <?= $fechasObligatorias ? 'hidden' : '' ?>>
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between gap-2">
                    <h2 id="tituloAvisoProveedor" class="h6 mb-1">
                        <i class="fa-regular fa-bell me-1" aria-hidden="true"></i> Pedido a proveedores
                    </h2>
                    <button type="button" class="btn-close" aria-label="Cerrar aviso" data-posponer-aviso></button>
                </div>
                <p class="small mb-2">El pago del cliente quedó registrado.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-sm accion-ishume btn-ishume"
                        href="index.php?opcion=productosPorComprar&amp;solicitud=<?= $pedidoProveedor ?>#mensajesProveedores">
                        Enviar mensaje al proveedor
                    </a>
                    <button type="button" class="btn btn-sm accion-ishume btn-neutro-ishume" data-posponer-aviso>Más tarde</button>
                </div>
            </div>
        </aside>
    <?php endif; ?>

    <header class="encabezado-detalle<?= $puedeRegistrarPago && !$fechasObligatorias ? ' encabezado-detalle-con-pago' : '' ?>">
        <div>
            <h1 tabindex="-1">Detalle de venta</h1>
            <p>
                Venta <?= escaparDetalle($venta['idVenta']) ?>
                · Contrato <?= escaparDetalle($venta['idContrato']) ?>
            </p>
        </div>

        <?php if (!$fechasObligatorias): ?>
            <div class="acciones-fila-ishume">
                <?php if ($puedeRegistrarPago): ?>
                    <button type="button" id="btnAbrirModalPago" class="btn btn-sm accion-ishume btn-ishume" aria-haspopup="dialog">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Registrar pago
                    </button>
                <?php endif; ?>
                <a href="index.php?opcion=ventas" class="btn btn-sm accion-ishume btn-neutro-ishume accion-volver">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <span>Volver</span>
                </a>
            </div>
        <?php endif; ?>
    </header>

    <?php if ($venta['BeneficiosVencidosEn'] && $estadoVenta !== 'ANULADA'): ?>
        <div class="alert alert-warning" role="status">
            <strong>Beneficios vencidos.</strong> Al quedar saldo al final del plazo, se restauraron los precios de lista.
            <?php if ((float)$venta['AjustePorVencimiento'] > 0): ?>
                Se añadieron <strong>S/ <?= number_format((float)$venta['AjustePorVencimiento'], 2) ?></strong> al total.
            <?php elseif ((float)$venta['AjustePorVencimiento'] < 0): ?>
                El total se redujo en <strong>S/ <?= number_format(abs((float)$venta['AjustePorVencimiento']), 2) ?></strong>.
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- DATOS GENERALES -->
    <section class="datos-generales-venta">

        <div class="dato-venta">
            <span>Colegio / Tipo</span>
            <strong><?= escaparDetalle($venta['NombreColegio']) ?></strong>
        </div>

        <div class="dato-venta">
            <span>Cliente</span>
            <strong>
                <?= escaparDetalle($venta['Nombre'] . ' ' . $venta['Apellidos']) ?>
            </strong>
        </div>

        <div class="dato-venta">
            <span>Evento</span>
            <strong><?= escaparDetalle($venta['Evento']) ?></strong>
        </div>

        <div class="dato-venta">
            <span>Fecha del evento</span>
            <strong>
                <?= date('d/m/Y', strtotime($venta['FechaEvento'])) ?>
            </strong>
        </div>

        <div class="dato-venta">
            <span>Teléfono</span>
            <strong><?= escaparDetalle($venta['Telefono']) ?></strong>
        </div>

        <div class="dato-venta">
            <span>Estado de venta</span>
            <strong class="estado-venta-detalle <?= strtolower(escaparDetalle($venta['EstadoVenta'])) ?>">
                <?= escaparDetalle($venta['EstadoVenta']) ?>
            </strong>
        </div>

        <?php if (!empty($venta['MotivoAnulacion'])): ?>
            <div class="dato-venta">
                <span>Motivo de anulación</span>
                <strong style="overflow-wrap: anywhere"><?= escaparDetalle($venta['MotivoAnulacion']) ?></strong>
            </div>
        <?php endif; ?>
        <?php if (!empty($venta['FechaAnulacion'])): ?>
            <div class="dato-venta">
                <span>Fecha de anulación</span>
                <strong><?= date('d/m/Y H:i', strtotime($venta['FechaAnulacion'])) ?></strong>
            </div>
        <?php endif; ?>

    </section>

    
<!-- RESUMEN DE LA VENTA -->
<section class="resumen-detalle-venta">

    <div>
        <span>Productos solicitados</span>
        <strong><?= (int) $venta['CantidadPedidos'] ?></strong>
    </div>

    <div>
        <span>Total de la venta</span>
        <strong>
            S/ <?= number_format((float) $venta['PrecioTotal'], 2) ?>
        </strong>
    </div>

    <div>
        <span>Fecha de entrega</span>
        <strong>
            <?= !empty($venta['FechaEntrega'])
                ? date('d/m/Y', strtotime($venta['FechaEntrega']))
                : 'Por definir' ?>
        </strong>
    </div>

    <div>
        <span>Fecha límite de pago</span>
        <strong>
            <?= !empty($venta['FechaLimitePago'])
                ? date('d/m/Y', strtotime($venta['FechaLimitePago']))
                : 'Por definir' ?>
        </strong>
    </div>

    <!-- BOTÓN PARA EDITAR FECHAS -->
    <?php if ($estadoVenta === 'PENDIENTE' || $fechasObligatorias): ?>
        <div class="acciones-fechas-venta">
            <button type="button" id="btnEditarFechasVenta" class="btn btn-sm accion-ishume btn-neutro-ishume" aria-haspopup="dialog">
                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> <?= $fechasObligatorias ? 'Completar fechas' : 'Editar fechas' ?>
            </button>
        </div>
    <?php endif; ?>

</section>

<!-- MODAL PARA EDITAR FECHAS -->
<dialog class="modal-fechas-venta" id="modalFechasVenta" data-fechas-obligatorias="<?= (int)$fechasObligatorias ?>"
    aria-labelledby="tituloFechasVenta" aria-describedby="ayudaFechasVenta">

    <div class="contenido-modal-fechas subpanel-ishume">

        <div class="encabezado-modal-fechas cabecera-subpanel">
            <div>
                <h2 id="tituloFechasVenta"><?= $fechasObligatorias ? 'Completa las fechas de la venta' : 'Editar fechas' ?></h2>
                <p id="ayudaFechasVenta"><?= $fechasObligatorias ? 'Guarda las dos fechas para volver a Ventas.' : 'Actualiza las fechas programadas para esta venta.' ?></p>
            </div>

            <?php if (!$fechasObligatorias): ?>
                <button type="button"
                        class="btn btn-sm accion-ishume btn-neutro-ishume accion-icono cerrar-modal-fechas"
                        id="cerrarModalFechas" aria-label="Cerrar" title="Cerrar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            <?php endif; ?>
        </div>

        <form id="formEditarFechas">

            <input type="hidden"
                   name="idVenta"
                   value="<?= escaparDetalle($venta['idVenta']) ?>">

            <!-- FECHA DE ENTREGA -->
            <div class="campo-fecha-venta">

                <label for="fechaEntrega">
                    Fecha de entrega
                </label>

                <input
                    type="date"
                    id="fechaEntrega"
                    name="fechaEntrega"
                    min="<?= escaparDetalle($fechaEntregaGuardada ? min($fechaMinima, $fechaEntregaGuardada) : $fechaMinima) ?>"
                    value="<?= escaparDetalle($fechaEntregaGuardada) ?>"
                    required
                >

                <small>Indica cuándo se realizará la entrega.</small>

            </div>

            <!-- FECHA LÍMITE DE PAGO -->
            <div class="campo-fecha-venta">

                <label for="fechaLimitePago">
                    Fecha límite de pago
                </label>

                <input
                    type="date"
                    id="fechaLimitePago"
                    name="fechaLimitePago"
                    min="<?= escaparDetalle($fechaPagoGuardada ? min($fechaMinima, $fechaPagoGuardada) : $fechaMinima) ?>"
                    value="<?= escaparDetalle($fechaPagoGuardada) ?>"
                    required
                >

                <small>Indica hasta qué fecha se puede completar el pago.</small>

            </div>

            <p id="errorFechasVenta" class="alert alert-danger py-2" role="alert" hidden></p>

            <!-- BOTONES -->
            <div class="acciones-modal-fechas pie-subpanel">

                <?php if (!$fechasObligatorias): ?>
                    <button type="button"
                            id="cancelarModalFechas" class="btn btn-sm accion-ishume btn-neutro-ishume">
                        Cancelar
                    </button>
                <?php endif; ?>

                <button type="submit"
                        id="guardarFechasVenta" class="btn btn-sm accion-ishume btn-ishume">
                    <?= $fechasObligatorias && !$pedidoProveedor ? 'Guardar y volver a Ventas' : 'Guardar cambios' ?>
                </button>

            </div>

        </form>

    </div>

</dialog>

    <?php if ($avisoAlumnoVenta): ?>
        <p class="alert alert-success" role="status">
            <?= !empty($avisoAlumnoVenta['producto']) ? 'Producto agregado a la venta.' : 'Alumno agregado a la venta.' ?>
            <?= !empty($avisoAlumnoVenta['pagado']) ? 'Pago registrado.' : '' ?>
            <a class="alert-link" href="index.php?opcion=productosPorComprar&amp;solicitud=<?= (int)$avisoAlumnoVenta['idSolicitud'] ?>">Ver en Falta pedir</a>
        </p>
    <?php endif; ?>

    <?php if ($alumnosBeneficios || $avisoBeneficios) require __DIR__ . '/beneficiosDetalleVenta.php'; ?>

    <!-- PRODUCTOS -->
    <section class="seccion-productos-venta">

        <div class="titulo-productos-venta">
            <div>
                <h2>Productos de la venta</h2>
                <p>Listado de modelos, cantidades y precios registrados.</p>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    <?php if ($venta['TipoEntidad'] === 'COLEGIO' && $estadoVenta !== 'ANULADA' && $venta['EstadoContrato'] !== 'CANCELADO'): ?>
                        <a class="btn btn-sm accion-ishume btn-ishume" href="index.php?opcion=agregarAlumnoVenta&amp;idVenta=<?= urlencode($venta['idVenta']) ?>">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i> Agregar nuevo alumno
                        </a>
                    <?php endif; ?>
                    <?php if ($venta['TieneRelacionAlumnos']): ?>
                        <form method="post" action="index.php?opcion=pdfRelacionAlumnos" target="_blank">
                            <input type="hidden" name="token" value="<?= escaparDetalle($_SESSION['token_gestion_catalogo']) ?>">
                            <input type="hidden" name="idVenta" value="<?= escaparDetalle($venta['idVenta']) ?>">
                            <button class="btn btn-sm accion-ishume btn-neutro-ishume" type="submit">Ver relación de alumnos (PDF)</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (empty($detalles)): ?>

            <div class="sin-productos-venta">
                No hay productos registrados en esta venta.
            </div>

        <?php else: ?>

            <div class="tabla-detalle-scroll">
                <table class="tabla-detalle-venta">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Código</th>
                            <th>Cantidad</th>
                            <th>Precio unitario</th>
                            <th>Ahorro</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($detalles as $detalle): ?>
                            <tr>
                                <td class="producto-detalle">
                                    <strong>
                                        <?= escaparDetalle($detalle['NombreMaterial']) ?>
                                    </strong>
                                    <?php if ($detalle['NombreAlumno']): ?>
                                        <small class="d-block text-muted"><?= escaparDetalle($detalle['NombreAlumno']) ?></small>
                                    <?php endif; ?>
                                    <?php if ($detalle['MotivoAdicion']): ?>
                                        <small class="d-block text-muted"><?= escaparDetalle($detalle['MotivoAdicion']) ?></small>
                                    <?php endif; ?>
                                    <?php if (!empty($detalle['NombreBeneficio'])): ?>
                                        <small class="d-block text-muted"><?= escaparDetalle($detalle['NombreBeneficio']) ?></small>
                                    <?php endif; ?>
                                    <?php if ($detalle['SolicitudAdicional']): ?>
                                        <a class="small link-secondary" href="index.php?opcion=productosPorComprar&amp;solicitud=<?= (int)$detalle['SolicitudAdicional'] ?>">Pedido adicional</a>
                                    <?php endif; ?>
                                </td>

                                <td><?= escaparDetalle($detalle['idModelo']) ?></td>

                                <td><?= (int) $detalle['Cantidad'] ?></td>

                                <td>
                                    S/ <?= number_format((float) $detalle['PrecioUnitario'], 2) ?>
                                </td>

                                <td>
                                    S/ <?= number_format((float) $detalle['Descuento'], 2) ?>
                                </td>

                                <td class="subtotal-detalle">
                                    S/ <?= number_format((float) $detalle['SubTotal'], 2) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>

    </section>

    <!-- PAGOS DE LA VENTA -->
    <section class="seccion-pagos-venta">

        <div class="titulo-productos-venta">
            <div>
                <h2>Pagos registrados</h2>
                <p>Detalle de los pagos realizados para esta venta.</p>
            </div>
        </div>

        <?php if (empty($pagos)): ?>

            <div class="sin-productos-venta">
                No hay pagos registrados en esta venta.
            </div>

        <?php else: ?>

            <div class="tabla-detalle-scroll">
                <table class="tabla-detalle-venta">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Método de pago</th>
                            <th>Monto</th>
                            <th>Referencia</th>
                            <th>Observación</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($pagos as $pago): ?>
                            <tr>
                                <td>
                                    <?= !empty($pago['FechaPago'])
                                        ? date('d/m/Y H:i', strtotime($pago['FechaPago']))
                                        : '—' ?>
                                </td>

                                <td>
                                    <?= escaparDetalle($pago['NombreMetodo']) ?>
                                </td>

                                <td class="subtotal-detalle">
                                    S/ <?= number_format((float)$pago['Monto'], 2) ?>
                                </td>

                                <td>
                                    <?php if ($pago['CodigoSeguridadYape'] !== null): ?>
                                        Código de seguridad · <?= escaparDetalle($pago['CodigoSeguridadYape']) ?>
                                    <?php elseif ($pago['NumOperacion']): ?>
                                        Operación · <?= escaparDetalle($pago['NumOperacion']) ?>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= escaparDetalle($pago['Observacion'] ?: '—') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>

    </section>
<!-- RESUMEN DE PAGOS -->
<section class="resumen-pagos-venta">

    <div class="titulo-productos-venta">
        <div>
            <h2>Resumen de pagos</h2>
            <p>Estado económico de esta venta.</p>
        </div>
    </div>

    <div class="contenedor-resumen-pagos">

        <div class="dato-resumen-pago">
            <span>Total a pagar</span>
            <strong>
                S/ <?= number_format($totalPagar, 2) ?>
            </strong>
        </div>

        <div class="dato-resumen-pago">
            <span>Monto pagado</span>
            <strong>
                S/ <?= number_format($totalPagado, 2) ?>
            </strong>
        </div>

        <div class="dato-resumen-pago">
            <span>Falta pagar</span>
            <strong>
                S/ <?= number_format($saldoPendiente, 2) ?>
            </strong>
        </div>

    </div>

</section>

<!-- MODAL PARA REGISTRAR NUEVO PAGO -->
<?php if ($puedeRegistrarPago && !$fechasObligatorias): ?>
<dialog class="dialogo-pagos subpanel-ishume" id="modalNuevoPago" aria-labelledby="tituloPagoAdicional">

    <form id="formNuevoPago" class="distribucion-pagos">

        <div class="encabezado-modal-pago cabecera-subpanel">

            <div>
                <h2 id="tituloPagoAdicional">Registrar nuevo pago</h2>
                <p>Registra un nuevo abono para esta venta.</p>
            </div>

            <button type="button"
                    id="cerrarModalPago" aria-label="Cerrar" title="Cerrar"
                    class="btn btn-sm accion-ishume btn-neutro-ishume accion-icono cerrar-modal-pago">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>

        </div>

        <div class="cuerpo-pagos">

            <input
                type="hidden"
                name="idVenta"
                value="<?= escaparDetalle($venta['idVenta']) ?>"
            >

            <div class="campos-pago-adicional">
                <div class="campo-pago-venta">

                    <label for="metodoPagoAdicional">
                        Método de pago
                    </label>

                    <select
                        id="metodoPagoAdicional"
                        name="idMetodoPago"
                        required
                    >

                        <option value="">Selecciona un método</option>

                        <?php foreach ($metodosPago as $metodo): ?>

                            <option value="<?= escaparDetalle($metodo['idMetodoPago']) ?>"
                                data-requiere-codigo="<?= (int)$metodo['RequiereCodigo'] ?>"
                                data-es-transferencia="<?= (int)$metodo['EsTransferencia'] ?>">
                                <?= escaparDetalle($metodo['NombreMetodo']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="campo-pago-venta">

                    <label for="montoPagoAdicional">
                        Monto recibido
                    </label>

                    <input
                        type="number"
                        id="montoPagoAdicional"
                        name="monto"
                        min="0.01"
                        max="<?= htmlspecialchars(number_format($saldoPendiente, 2, '.', ''), ENT_QUOTES, 'UTF-8') ?>"
                        step="0.01"
                        placeholder="Ejemplo: 100.00"
                        required
                    >

                    <small>
                        Saldo pendiente: S/ <?= number_format($saldoPendiente, 2) ?>
                    </small>

                </div>
            </div>

            <div class="campo-pago-venta" id="campoCodigoSeguridad" hidden>

                <label for="codigoSeguridadAdicional">
                    Código de seguridad de Yape
                </label>

                <input
                    type="text"
                    id="codigoSeguridadAdicional"
                    name="codigoSeguridad"
                    inputmode="numeric"
                    maxlength="3"
                    pattern="[0-9]{3}"
                    title="Escribe exactamente 3 dígitos"
                    autocomplete="off"
                    placeholder="3 dígitos"
                    aria-describedby="ayudaCodigoSeguridad"
                    disabled
                >
                <small id="ayudaCodigoSeguridad">Comprueba el código y el monto en la notificación de tu Yape.</small>

            </div>

            <p id="ayudaAbonoTransferencia" class="alert alert-light py-2 small" hidden>
                Revisa que el monto figure abonado en los movimientos de la cuenta receptora.
            </p>

            <div class="campo-pago-venta">

                <label for="observacionPagoAdicional">
                    Observación (opcional)
                </label>

                <textarea
                    id="observacionPagoAdicional"
                    name="observacion"
                    maxlength="500"
                    placeholder="Escribe una observación si es necesario"
                ></textarea>

            </div>

        </div>

        <div class="pie-subpanel">
            <button type="button" id="cancelarModalPago" class="btn btn-sm accion-ishume btn-neutro-ishume">
                Cancelar
            </button>

            <button type="submit" id="guardarPagoAdicional" name="abonoVerificado" value="1" class="btn btn-sm accion-ishume btn-ishume">
                Registrar pago
            </button>

        </div>

    </form>

</dialog>
<?php endif; ?>

</section>
