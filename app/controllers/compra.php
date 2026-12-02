<?php

require_once __DIR__ . '/../models/compra.php';

class CompraController {

    private Compra $AccionModelo;

    public function __construct(){
        $this->AccionModelo = new Compra();
    }

    public function Compra() {
        session_start();
        $Proveedores = $this->AccionModelo->obtenerProveedores();
        $catalogos = $this->AccionModelo->catalogosProveedores($Proveedores);
        $enlaceWhatsApp = '';
        $avisoYape = $_SESSION['aviso_yape_compra'] ?? null;

        if ($avisoYape && ($_GET['registro'] ?? '') === 'exito' && ($_GET['id'] ?? '') === $avisoYape['id']) {
            $detalles = $this->AccionModelo->obtenerDetalleCompra($avisoYape['id']);
            $compra = $detalles[0] ?? [];
            $telefono = preg_replace('/[\s()+-]/', '', $catalogos[$compra['idProveedor'] ?? '']['whatsapp'] ?? '');
            if (preg_match('/^9\d{8}$/D', $telefono)) {
                $telefono = '51' . $telefono;
            }
            if (preg_match('/^519\d{8}$/D', $telefono) && (float)($compra['MontoPagadoInicial'] ?? 0) > 0) {
                $mensaje = ['Hola, te envié por Yape S/ ' . number_format((float)$compra['MontoPagadoInicial'], 2) . ' con el nombre de jonathan arteaga.',
                    '', 'Compra ' . $avisoYape['id']];
                foreach ($detalles as $detalle) {
                    $mensaje[] = '• ' . $detalle['Cantidad'] . ' × ' . $detalle['NombreMaterial'];
                }
                $saldo = round((float)$compra['TotalCompra'] - (float)$compra['MontoPagadoInicial'], 2);
                if ($saldo > 0) {
                    $mensaje[] = 'Saldo de anuarios: S/ ' . number_format($saldo, 2);
                }
                if (!empty($compra['MotivoSinAbono'])) {
                    $mensaje[] = 'Motivo por el que quedan pendientes los anuarios: ' . $compra['MotivoSinAbono'];
                }
                if (isset($avisoYape['codigoSeguridad'])) {
                    $mensaje[] = '';
                    $mensaje[] = 'Código de seguridad del comprobante: ' . $avisoYape['codigoSeguridad'];
                }
                $mensaje[] = '';
                $mensaje[] = '¿Me confirmas si te llegó? Gracias.';
                $enlaceWhatsApp = 'https://wa.me/' . $telefono . '?text=' . rawurlencode(implode("\n", $mensaje));
            }
        }

        $vista = 'compra';
        require_once __DIR__ . '/../views/PanelPrincipal.php';

        
    }

    public function catalogosProveedores() {
        $catalogos = $this->AccionModelo->catalogosProveedores();
        $vista = 'catalogosProveedores';
        require __DIR__ . '/../views/PanelPrincipal.php';
    }

    public function RegistrarCompra(){
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?opcion=compra');
            exit;
        }

        try {
            session_start();

            $idProveedor = $_POST['idProveedor'] ?? '';
            $observacion = trim($_POST['Observacion'] ?? '');
            $productosJson = $_POST['productos'] ?? '';

            if ($idProveedor === '') {
                throw new Exception('Debe seleccionar un proveedor.');
            }

            if ($productosJson === '') {
                throw new Exception('No se recibieron productos.');
            }

            $productos = json_decode($productosJson, true);

            if (!is_array($productos) || count($productos) === 0) {
                throw new Exception('La compra debe tener al menos un producto.');
            }

            $metodoPago = $_POST['medioPagoPrueba'] ?? null;
            if ($metodoPago !== null && !in_array($metodoPago, ['yape', 'transferencia'], true)) {
                throw new Exception('Selecciona un método de pago válido.');
            }

            $esYape = $metodoPago === 'yape';
            $yapeVerificado = ($_POST['yapeVerificado'] ?? '') === '1';

            $codigoSeguridad = $_POST['codigoSeguridadYape'] ?? '';

            $idCompra = $this->AccionModelo->registrarCompra(
                $idProveedor,
                $observacion,
                $productos,
                $metodoPago,
                $_POST['abonoAnuarios'] ?? '',
                $_POST['motivoSinAbono'] ?? '',
                $yapeVerificado,
                $codigoSeguridad
            );

            unset($_SESSION['aviso_yape_compra']);
            if ($esYape && $yapeVerificado) {
                $_SESSION['aviso_yape_compra'] = [
                    'id' => $idCompra,
                    'codigoSeguridad' => $codigoSeguridad !== '' ? $codigoSeguridad : null
                ];
            }

            header('Location: index.php?opcion=compra&registro=exito&id=' . urlencode($idCompra));
        exit;
        } catch (Exception $e) {
            header(
                'Location: index.php?opcion=compra&error=' .
                urlencode($e->getMessage())
            );
            exit;
        }
    }

    // Revisar las solicitudes de clientes y registrar sus compras.
    public function productosPorComprar() {
        require_once __DIR__ . '/../models/solicitudCatalogo.php';
        session_start();
        $_SESSION['token_gestion_catalogo'] ??= bin2hex(random_bytes(32));
        $modelo = new SolicitudCatalogo((new DataBase())->getConnection());
        $url = 'index.php?opcion=productosPorComprar';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['token'] ?? '';
            $estado = $_POST['estado'] ?? '';
            $id = filter_var($_POST['idSolicitud'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!is_string($token) || !hash_equals($_SESSION['token_gestion_catalogo'], $token) || !$id) {
                $_SESSION['error_solicitud_compra'] = 'Vuelve a abrir la solicitud e inténtalo de nuevo.';
            } elseif ($estado === 'REGISTRAR_PEDIDO') {
                if ($modelo->resolver($id, 'APROBADA')) {
                    header('Location: index.php?opcion=nuevoContrato&solicitud=' . $id, true, 303);
                    exit;
                } else {
                    $_SESSION['error_solicitud_compra'] = 'Este pedido ya fue registrado o cancelado.';
                }
            } elseif ($estado === 'CONFIRMAR_ENVIO') {
                $compra = $_POST['idCompra'] ?? '';
                if (is_string($compra) && $modelo->confirmarAviso($id, $compra)) {
                    $_SESSION['aviso_solicitud_compra'] = 'Envío confirmado.';
                } else {
                    $_SESSION['error_solicitud_compra'] = 'Este envío ya se confirmó o no tiene un pago registrado.';
                }
            } elseif ($estado === 'DESCARTADA') {
                if ($modelo->resolver($id, $estado)) {
                    $_SESSION['aviso_solicitud_compra'] = 'Pedido cancelado.';
                } else {
                    $_SESSION['error_solicitud_compra'] = 'El pedido ya tiene un contrato, una compra o una cancelación.';
                }
            }
            header('Location: ' . $url . ($id ? '&solicitud=' . $id : ''), true, 303);
            exit;
        }

        $solicitudes = $modelo->solicitudes();
        $comprasPorSolicitud = $modelo->comprasRegistradas();
        $pedidos = $modelo->pedidosSinCompra();
        $integrantesPorLote = [];
        foreach ($comprasPorSolicitud as $id => $compras) {
            $loteCompra = $compras[0]['idLote'] ?? '';
            if ($loteCompra !== '' && isset($solicitudes[$id]['idContrato'])) {
                $integrantesPorLote[$loteCompra][$id] = $solicitudes[$id]['idContrato'];
            }
        }
        // Un pedido normal y sus adicionales conservan una sola entrada mientras se pagan sus proveedores.
        $pedidosConCompra = [];
        foreach ($integrantesPorLote as $integrantes) {
            if (count(array_unique($integrantes)) !== 1) continue;
            $idsPedido = array_map('intval', array_keys($integrantes));
            sort($idsPedido, SORT_NUMERIC);
            foreach ($idsPedido as $id) $pedidosConCompra[$id] = $idsPedido;
        }
        foreach ($pedidosConCompra as $id => $integrantes) $pedidos[$id] = $integrantes;

        $etiquetasPestanas = [
            'solicitudes' => 'Solicitudes', 'pendientes' => 'Falta pedir',
            'realizados' => 'Pedidos realizados', 'cancelados' => 'Pedidos cancelados'
        ];
        $gruposSolicitudes = array_fill_keys(array_keys($etiquetasPestanas), []);
        foreach ($solicitudes as $id => $solicitud) {
            $integrantes = $pedidos[$id] ?? [$id];
            if ($integrantes[0] !== $id) continue;
            $compras = [];
            foreach ($integrantes as $miembro) {
                $compras = array_merge($compras, $comprasPorSolicitud[$miembro] ?? []);
            }
            $ventaCancelada = $solicitud['EstadoContrato'] === 'CANCELADO' || $solicitud['EstadoVenta'] === 'ANULADA';
            if ($solicitud['Estado'] === 'DESCARTADA' || (!$compras && $ventaCancelada)) {
                $grupo = 'cancelados';
            } elseif ($compras && !in_array(null, array_column($compras, 'idCompra'), true)) {
                $grupo = 'realizados';
            } else {
                $grupo = $solicitud['Estado'] === 'PENDIENTE' ? 'solicitudes' : 'pendientes';
            }
            $solicitud['AdicionalesIncluidos'] = count($integrantes) - 1;
            $solicitud['Compras'] = $compras;
            $gruposSolicitudes[$grupo][$id] = $solicitud;
        }
        $idSolicitado = (int)($_GET['solicitud'] ?? 0);
        $idSolicitado = $pedidos[$idSolicitado][0] ?? $idSolicitado;
        $pestana = $_GET['estado'] ?? 'solicitudes';
        if (!is_string($pestana) || !isset($gruposSolicitudes[$pestana])) {
            $pestana = 'solicitudes';
        }
        if ($idSolicitado && !isset($_GET['estado'])) {
            foreach ($gruposSolicitudes as $grupo => $solicitudesDelGrupo) {
                if (isset($solicitudesDelGrupo[$idSolicitado])) $pestana = $grupo;
            }
        }
        $solicitudes = $gruposSolicitudes[$pestana];
        $idSeleccionado = isset($solicitudes[$idSolicitado]) ? $idSolicitado : (int)array_key_first($solicitudes);
        $seleccionada = $solicitudes[$idSeleccionado] ?? null;
        $loteSeleccionado = $seleccionada['Compras'][0]['idLote'] ?? null;
        $loteNormal = isset($pedidosConCompra[$idSeleccionado]);
        $ventaPagada = $ventaConProductos = false;
        if (!empty($seleccionada['Compras'])) {
            $productos = [];
            foreach ($pedidosConCompra[$idSeleccionado] ?? [$idSeleccionado] as $miembro) {
                $productos = array_merge($productos, $modelo->productosComprados($miembro));
                if ($loteSeleccionado && $pestana === 'pendientes') {
                    foreach ($modelo->productosReservados($loteSeleccionado, $miembro) as $producto) {
                        $producto['PendienteCotizacion'] = true;
                        $productos[] = $producto;
                    }
                }
            }
            $seleccionada['productos'] = $productos ?: $seleccionada['productos'];
        } elseif ($seleccionada && $pestana === 'pendientes') {
            $ventaConProductos = $modelo->ventaVigentePedido($idSeleccionado);
            if ($ventaConProductos) {
                $ventaPagada = $modelo->ventaPagada($idSeleccionado);
                $seleccionada['productos'] = [];
                foreach ($pedidos[$idSeleccionado] ?? [$idSeleccionado] as $miembro) {
                    foreach ($modelo->productosDeVenta($ventaConProductos, $miembro) as $producto) {
                        $producto['OrigenAdicional'] = $seleccionada['EsAdicional'] || $miembro !== $idSeleccionado;
                        $seleccionada['productos'][] = $producto;
                    }
                }
            }
        }
        $proveedores = $this->AccionModelo->obtenerProveedores();
        $catalogos = require __DIR__ . '/../config/catalogosProveedores.php';
        $nombresProveedores = [];
        foreach ($proveedores as $proveedor) {
            $id = $proveedor['idProveedor'];
            $nombresProveedores[$id] = $catalogos[$id]['nombre'] ?? $proveedor['NombreProveedor'];
        }
        $mensajes = [];
        $errorCotizacion = '';
        $cotizarSolicitud = $pestana === 'pendientes' && ($ventaPagada || $loteNormal);
        if ($cotizarSolicitud) {
            $proveedoresPorId = array_column($proveedores, null, 'idProveedor');
            $lote = $loteSeleccionado ?? '';
            $ids = $lote ? $modelo->solicitudesPendientesDelLote($lote) : [$idSeleccionado];
            try {
                $pedido = $this->AccionModelo->prepararSolicitudes($ids, false, $lote);
                $errorCotizacion = $lote ? '' : $pedido['error'];
                foreach ($pedido['grupos'] as $proveedor => $productos) {
                    $datos = $this->datosPagoProveedor($pedido, $proveedor, $proveedoresPorId, $catalogos);
                    $mensajes[] = [
                        'nombreProveedor' => $nombresProveedores[$proveedor] ?? 'Sin proveedor',
                        'idProveedor' => $proveedor,
                        'estado' => 'pedido',
                        'errorPedido' => $pedido['erroresPedido'][$proveedor] ?? '',
                        'enlacePedido' => $datos['enlace'],
                        'pagoProveedor' => $errorCotizacion === '' ? $datos : [],
                    ];
                }
            } catch (DomainException $error) {
                $errorCotizacion = $error->getMessage();
            }
        } elseif ($seleccionada && !$loteSeleccionado && isset($comprasPorSolicitud[$idSeleccionado])) {
            foreach ($modelo->avisosDeCompra($idSeleccionado) as $datos) {
                if ($datos['AvisoPendiente']) {
                    $datos['estado'] = 'enviar';
                    $datos['productos'] = $modelo->productosParaAviso($datos['compra']);
                    $mensajes[] = $this->prepararMensajeProveedor($datos, $catalogos);
                } else {
                    $mensajes[] = [
                        'nombreProveedor' => $catalogos[$datos['idProveedor']]['nombre'] ?? $datos['NombreProveedor'],
                        'compra' => $datos['compra'],
                        'estado' => 'enviado'
                    ];
                }
            }
        }

        // La actualización en segundo plano no consume los avisos de la sesión.
        if (($_GET['actualizar'] ?? '') === 'bandeja') {
            $errorCompra = $avisoCompra = '';
            require __DIR__ . '/../views/productosPorComprar.php';
            return;
        }

        $errorCompra = $_SESSION['error_solicitud_compra'] ?? '';
        $avisoCompra = $_SESSION['aviso_solicitud_compra'] ?? '';
        unset($_SESSION['error_solicitud_compra'], $_SESSION['aviso_solicitud_compra']);
        $vista = 'productosPorComprar';
        require __DIR__ . '/../views/PanelPrincipal.php';
    }

    public function compraConsolidada(): void {
        require_once __DIR__ . '/../models/solicitudCatalogo.php';
        $catalogos = require __DIR__ . '/../config/catalogosProveedores.php';
        session_start();
        $_SESSION['token_gestion_catalogo'] ??= bin2hex(random_bytes(32));
        $modelo = new SolicitudCatalogo((new DataBase())->getConnection());
        $url = 'index.php?opcion=compraConsolidada';
        $esEnvio = $_SERVER['REQUEST_METHOD'] === 'POST';
        $accion = $_POST['estado'] ?? '';
        $abreWhatsApp = $esEnvio && $accion === 'ABRIR_WHATSAPP';
        $referencia = ($esEnvio ? $_POST : $_GET)['lote'] ?? '';
        $lote = is_string($referencia) && preg_match('/^CO-[0-9]{5}$/D', $referencia) ? $referencia : '';
        $idNormal = $esEnvio ? filter_var($_POST['compraNormal'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        $ids = [];

        if ($esEnvio) {
            try {
                $token = $_POST['token'] ?? '';
                if (!is_string($token) || !hash_equals($_SESSION['token_gestion_catalogo'], $token)) {
                    throw new DomainException('Vuelve a abrir la compra e inténtalo de nuevo.');
                }

                if ($accion === 'CONFIRMAR_ENVIO') {
                    $compra = $_POST['idCompra'] ?? '';
                    $avisos = $lote !== '' ? array_column($modelo->avisosDeLote($lote), null, 'compra') : [];
                    if (!is_string($compra) || !isset($avisos[$compra]) ||
                        !$modelo->confirmarAviso($avisos[$compra]['idSolicitud'], $compra)) {
                        throw new DomainException('El envío ya se confirmó o no tiene un pago registrado.');
                    }
                    $_SESSION['aviso_solicitud_compra'] = 'Envío confirmado para todos los pedidos de esta compra.';
                } elseif ($abreWhatsApp || $accion === 'REGISTRAR_PAGO_PROVEEDOR') {
                    if ($idNormal && $lote && !$modelo->loteDeUnaVenta($lote, $idNormal)) {
                        throw new DomainException('Revisa la solicitud asociada a esta compra.');
                    }
                    $ids = $lote ? $modelo->solicitudesPendientesDelLote($lote)
                        : ($idNormal ? [$idNormal] : $this->seleccionConsolidada($_POST['solicitudes'] ?? []));
                    if (!$lote && !$idNormal && count($ids) < 2) {
                        throw new DomainException('Selecciona al menos dos contratos.');
                    }
                    $pedido = $this->AccionModelo->prepararSolicitudes($ids, false, $lote);
                    $proveedor = $_POST['proveedor'] ?? '';
                    $revision = $_POST['revision'] ?? '';
                    if (!is_string($proveedor) || !isset($pedido['grupos'][$proveedor]) || !is_string($revision)
                        || !hash_equals($this->AccionModelo->revisionProveedor($pedido, $proveedor), $revision)) {
                        throw new DomainException('Cambió el pedido o ya se registró el pago. Revisa el resumen.');
                    }
                    if ($abreWhatsApp) {
                        $proveedores = array_column($this->AccionModelo->obtenerProveedores(), null, 'idProveedor');
                        if (isset($pedido['erroresPedido'][$proveedor]) || !$this->enlacePedidoProveedor($proveedores[$proveedor] ?? [], $catalogos[$proveedor] ?? [])) {
                            throw new DomainException('Revisa los datos del proveedor antes de abrir WhatsApp.');
                        }
                        $_SESSION['pedidos_whatsapp_abiertos'][$revision] = true;
                        $_SESSION['pedidos_whatsapp_abiertos'] = array_slice($_SESSION['pedidos_whatsapp_abiertos'], -200, null, true);
                        header('Content-Type: application/json');
                        echo json_encode(['ok' => true]);
                        return;
                    }
                    if (empty($_SESSION['pedidos_whatsapp_abiertos'][$revision])) {
                        throw new DomainException('Abre WhatsApp para este proveedor antes de registrar el pago.');
                    }
                    $pago = $_POST['pago'] ?? [];
                    if (!is_array($pago)) throw new DomainException('Revisa los datos del pago.');
                    $resultado = $this->AccionModelo->pagarProveedorPedido($ids, $lote, $proveedor, $revision, $pago, (bool)$idNormal);
                    $lote = $resultado['lote'];
                    unset($_SESSION['pedidos_whatsapp_abiertos'][$revision]);
                    $_SESSION['aviso_solicitud_compra'] = 'Pago registrado en ' . $resultado['compra'] . '.';
                    if ($resultado['saldo'] > 0) {
                        $_SESSION['aviso_solicitud_compra'] .= ' Saldo pendiente S/ ' . number_format($resultado['saldo'] / 100, 2) . '.';
                    }
                    if (!$idNormal && !$modelo->solicitudesPendientesDelLote($lote)) {
                        header('Location: index.php?opcion=productosPorComprar&estado=realizados&solicitud=' . $ids[0], true, 303);
                        return;
                    }
                } else {
                    throw new DomainException('Selecciona una acción de la compra consolidada.');
                }
            } catch (PDOException $error) {
                error_log($error->getMessage());
                $errorCompra = 'No se pudo completar la acción. Revisa el resumen e inténtalo de nuevo.';
            } catch (Exception $error) {
                $errorCompra = $error->getMessage();
            }
            if ($abreWhatsApp) {
                http_response_code(409);
                header('Content-Type: application/json');
                echo json_encode(['error' => $errorCompra]);
                return;
            }
            if (isset($errorCompra)) $_SESSION['error_solicitud_compra'] = $errorCompra;
            if ($idNormal) {
                header('Location: index.php?opcion=productosPorComprar&solicitud=' . $idNormal . '#mensajesProveedores', true, 303);
                return;
            }
            $parametros = $lote ? ['lote' => $lote] : ['solicitudes' => $ids];
            header('Location: ' . $url . '&' . http_build_query($parametros), true, 303);
            return;
        }

        $proveedoresPorId = array_column($this->AccionModelo->obtenerProveedores(), null, 'idProveedor');
        $proveedores = array_column($proveedoresPorId, 'NombreProveedor', 'idProveedor');
        foreach ($proveedores as $idProveedor => $nombre) {
            $proveedores[$idProveedor] = $catalogos[$idProveedor]['nombre'] ?? $nombre;
        }
        $resumen = ['grupos' => [], 'error' => '', 'erroresPedido' => []];
        $disponibles = $mensajes = $pagados = $datosPagoProveedor = [];
        if ($lote !== '') {
            $productos = $modelo->productosDelLote($lote);
            foreach ($modelo->avisosDeLote($lote) as $datos) {
                if ($datos['AvisoPendiente']) {
                    $datos['estado'] = 'enviar';
                    $datos['productos'] = $productos[$datos['compra']] ?? [];
                    $mensajes[] = $this->prepararMensajeProveedor($datos, $catalogos);
                } else {
                    $datos['nombreProveedor'] = $catalogos[$datos['idProveedor']]['nombre'] ?? $datos['NombreProveedor'];
                    $pagados[] = $datos;
                }
            }
        }
        try {
            $ids = $lote ? $modelo->solicitudesPendientesDelLote($lote)
                : $this->seleccionConsolidada($_GET['solicitudes'] ?? []);
            if ($ids) {
                $resumen = $this->AccionModelo->prepararSolicitudes($ids, false, $lote);
                if ($lote) $resumen['error'] = '';
                foreach ($resumen['grupos'] as $idProveedor => $productos) {
                    $datosPagoProveedor[$idProveedor] = $this->datosPagoProveedor($resumen, $idProveedor, $proveedoresPorId, $catalogos);
                }
            }
        } catch (DomainException $error) {
            $resumen['error'] = $error->getMessage();
        }
        if (($_GET['vista'] ?? '') === 'resumen') {
            header('Cache-Control: no-store');
            require __DIR__ . '/../views/resumenConsolidado.php';
            return;
        }
        if (!$lote) {
            $pedidos = $modelo->pedidosSinCompra();
            foreach ($modelo->disponiblesParaConsolidar() as $pedido) {
                $id = (int)$pedido['idSolicitud'];
                $integrantes = $pedidos[$id] ?? [$id];
                if ($integrantes[0] !== $id) continue;
                $pedido['adicionales'] = count($integrantes) - 1;
                $disponibles[] = $pedido;
            }
        }

        $errorCompra = $_SESSION['error_solicitud_compra'] ?? '';
        $avisoCompra = $_SESSION['aviso_solicitud_compra'] ?? '';
        unset($_SESSION['error_solicitud_compra'], $_SESSION['aviso_solicitud_compra']);
        $vista = 'compraConsolidada';
        require __DIR__ . '/../views/PanelPrincipal.php';
    }

    private function seleccionConsolidada(mixed $seleccion): array {
        if (!is_array($seleccion)) {
            throw new DomainException('Revisa los contratos seleccionados.');
        }
        $ids = [];
        foreach ($seleccion as $valor) {
            $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$id) throw new DomainException('Revisa los contratos seleccionados.');
            $ids[$id] = $id;
        }
        return array_values($ids);
    }

    public function pdfPedidoProveedor(): void {
        session_start();
        header('Cache-Control: no-store');
        $token = $_POST['token'] ?? '';
        $tokenGestion = $_SESSION['token_gestion_catalogo'] ?? '';
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$tokenGestion ||
            !is_string($token) || !hash_equals($tokenGestion, $token)) {
            http_response_code(403);
            echo 'Descarga la relación desde Abastecimiento.';
            return;
        }
        session_write_close();

        try {
            $ids = $this->seleccionConsolidada($_POST['solicitudes'] ?? []);
            $lote = $_POST['lote'] ?? '';
            if (!is_string($lote) || ($lote !== '' && !preg_match('/^CO-[0-9]{5}$/D', $lote))) {
                throw new DomainException('Selecciona un lote válido.');
            }
            if ($lote !== '') {
                require_once __DIR__ . '/../models/solicitudCatalogo.php';
                $ids = (new SolicitudCatalogo((new DataBase())->getConnection()))->solicitudesPendientesDelLote($lote);
            }
            $idProveedor = $_POST['proveedor'] ?? '';
            $proveedores = array_column($this->AccionModelo->obtenerProveedores(), 'NombreProveedor', 'idProveedor');
            if (!$ids || !is_string($idProveedor) || !isset($proveedores[$idProveedor])) {
                throw new DomainException('Selecciona los pedidos y un proveedor activo.');
            }

            // Las cantidades vienen de las ventas y se agrupan igual que en el resumen.
            $pedido = $this->AccionModelo->prepararSolicitudes($ids, false, $lote);
            $grupos = $pedido['grupos'][$idProveedor] ?? [];
            if (!$grupos) {
                throw new DomainException('El proveedor no tiene modelos en los pedidos seleccionados.');
            }
            if (isset($pedido['erroresPedido'][$idProveedor])) {
                throw new DomainException($pedido['erroresPedido'][$idProveedor]);
            }

            require_once __DIR__ . '/../../vendor/autoload.php';
            require_once __DIR__ . '/../config/imagenPdf.php';
            $empresa = require __DIR__ . '/../config/datosEmpresa.php';
            $catalogos = require __DIR__ . '/../config/catalogosProveedores.php';
            $proveedor = $catalogos[$idProveedor]['nombre'] ?? $proveedores[$idProveedor];
            $logo = imagenPdf('img/logo_ishume03.jpg', 39, 48);
            $hoy = new DateTimeImmutable('now', new DateTimeZone('America/Lima'));
            $fecha = $hoy->format('d/m/Y');
            $productos = [];
            foreach ($grupos as $producto) {
                $producto['foto'] = imagenPdf($producto['imagen'] ?? '', 118, 92);
                $productos[] = $producto;
            }
            usort($productos, static fn($a, $b) => strnatcasecmp($a['nombre'], $b['nombre']));

            $esc = static fn($valor) => htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
            ob_start();
            require __DIR__ . '/../views/pdfPedidoProveedor.php';
            $html = ob_get_clean();

            $pdf = new \Dompdf\Dompdf();
            $pdf->loadHtml($html, 'UTF-8');
            $pdf->setPaper('A4', 'portrait');
            $pdf->render();

            $pagina = $pdf->getCanvas();
            $fuente = $pdf->getFontMetrics()->getFont('DejaVu Sans');
            $pagina->page_text(38, 813, 'ISHUME · Pedido al proveedor', $fuente, 8, [0.38, 0.34, 0.30]);
            $pagina->page_text(522, 813, '{PAGE_NUM} / {PAGE_COUNT}', $fuente, 8, [0.38, 0.34, 0.30]);
            $nombreArchivo = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $proveedor);
            $nombreArchivo = trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $nombreArchivo ?: ''), '-') ?: $idProveedor;
            $pdf->stream('Pedido-ISHUME-' . $nombreArchivo . '-' . $hoy->format('Y-m-d') . '.pdf');
        } catch (DomainException $error) {
            http_response_code(422);
            echo htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8');
        } catch (Throwable $error) {
            error_log('No se pudo generar el pedido de proveedor. ' . get_class($error));
            http_response_code(500);
            echo 'No se pudo generar el PDF. Inténtalo de nuevo.';
        }
    }

    private function datosPagoProveedor(array $pedido, string $id, array $proveedores, array $catalogos): array {
        $proveedor = $proveedores[$id] ?? [];
        $catalogo = $catalogos[$id] ?? [];
        $revision = $this->AccionModelo->revisionProveedor($pedido, $id);
        $tipos = array_column($pedido['grupos'][$id], 'tipo');
        return [
            'enlace' => $this->enlacePedidoProveedor($proveedor, $catalogo),
            'revision' => $revision,
            'abierto' => !empty($_SESSION['pedidos_whatsapp_abiertos'][$revision]),
            'telefono' => ($catalogo['whatsapp'] ?? '') ?: ($proveedor['Telefono'] ?? ''),
            'qr' => $catalogo['qrYape'] ?? '',
            'cuadros' => in_array('cuadro', $tipos, true),
            'anuarios' => in_array('anuario', $tipos, true),
        ];
    }

    private function enlacePedidoProveedor(array $proveedor, array $catalogo): string {
        $texto = 'Hola, les escribimos de ISHUME. Les compartimos en el PDF los modelos y cantidades que queremos pedir. '
            . '¿Podrían confirmarnos la disponibilidad y el total cotizado para cuadros y anuarios, según corresponda? Gracias.';
        return $this->enlaceWhatsAppProveedor(($catalogo['whatsapp'] ?? '') ?: ($proveedor['Telefono'] ?? ''), $texto);
    }

    private function enlaceWhatsAppProveedor(string $telefono, string $texto): string {
        $telefono = preg_replace('/[\s()+-]/', '', $telefono);
        if (preg_match('/^9\d{8}$/D', $telefono)) {
            $telefono = '51' . $telefono;
        }
        return preg_match('/^519\d{8}$/D', $telefono) ? 'https://wa.me/' . $telefono . '?text=' . rawurlencode($texto) : '';
    }

    // Cada proveedor recibe solo sus artículos y el importe que se confirmó.
    private function prepararMensajeProveedor($datos, $catalogos) {
        $catalogo = $catalogos[$datos['idProveedor']] ?? [];
        $datos['nombreProveedor'] = $catalogo['nombre'] ?? $datos['NombreProveedor'];

        $texto = ['Hola, ¿qué tal? Quisiera hacer el siguiente pedido (' . $datos['compra'] . '):'];
        foreach ($datos['productos'] as $producto) {
            $texto[] = '• ' . $producto['Cantidad'] . ' × ' . ($producto['NombreProveedorProducto'] ?: $producto['NombreProducto']);
        }
        $texto[] = '';
        $medio = ['yape' => 'Yape', 'transferencia' => 'transferencia bancaria', 'efectivo' => 'efectivo'][$datos['metodo']] ?? 'el medio registrado';
        $texto[] = 'Realicé un pago de S/ ' . number_format($datos['pagado'] / 100, 2) . ' por ' . $medio . ' desde la cuenta de Jonathan Arteaga.';
        if ($datos['seguridad'] !== null) {
            $texto[] = 'Código de seguridad de Yape: ' . $datos['seguridad'];
        }
        if ($datos['total'] > $datos['pagado']) {
            $texto[] = 'Saldo de anuarios: S/ ' . number_format(($datos['total'] - $datos['pagado']) / 100, 2);
        }
        if ($datos['motivo'] !== null) {
            $texto[] = 'Motivo: ' . $datos['motivo'];
        }
        $texto[] = '';
        $texto[] = '¿Me confirmas si recibiste el pago y si tienes disponibilidad de estos modelos? Gracias.';
        $datos['texto'] = implode("\n", $texto);
        $datos['enlace'] = $this->enlaceWhatsAppProveedor($catalogo['whatsapp'] ?? $datos['Telefono'] ?? '', $datos['texto']);
        return $datos;
    }

    public function RegistrosCompra(){
        session_start();
        $tokenAbono = $_SESSION['token_abonos_compra'] ??= bin2hex(random_bytes(32));
        $fechaDesde = filter_input(INPUT_GET, 'fechaDesde') ?: '';
        $fechaHasta = filter_input(INPUT_GET, 'fechaHasta') ?: '';
        $proveedor = filter_input(INPUT_GET, 'proveedor') ?: '';
        $pagina = max(1, (int)filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT));
        $urlRegistros = 'index.php?' . http_build_query(array_filter([
            'opcion' => 'registrosCompra', 'fechaDesde' => $fechaDesde, 'fechaHasta' => $fechaHasta,
            'proveedor' => $proveedor, 'pagina' => $pagina > 1 ? $pagina : null,
        ]));

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $detalle = $_POST['idCompra'] ?? '';
            $detalle = is_string($detalle) && preg_match('/^CO-[0-9]{5}$/D', $detalle) ? $detalle : '';
            try {
                $tokenEnviado = $_POST['token'] ?? '';
                $clave = $_POST['clave'] ?? '';
                $pago = $_POST['pago'] ?? [];
                if (!$detalle || !is_string($tokenEnviado) || !hash_equals($tokenAbono, $tokenEnviado)
                    || !is_string($clave) || !preg_match('/^[a-f0-9]{32}$/D', $clave) || !is_array($pago)) {
                    throw new DomainException('Vuelve a abrir el detalle de compra e inténtalo de nuevo.');
                }
                $registrado = $this->AccionModelo->registrarAbono($detalle, $clave, $pago);
                $_SESSION['aviso_abono_compra'] = ['success', $registrado ? 'Abono registrado.' : 'Este abono ya estaba registrado.'];
            } catch (DomainException $error) {
                $_SESSION['aviso_abono_compra'] = ['danger', $error->getMessage()];
            } catch (PDOException $error) {
                error_log($error->getMessage());
                $_SESSION['aviso_abono_compra'] = ['danger', 'No se pudo guardar el abono. Inténtalo de nuevo.'];
            }
            header('Location: ' . $urlRegistros . ($detalle ? '&detalle=' . urlencode($detalle) : ''), true, 303);
            return;
        }

        $avisoAbono = $_SESSION['aviso_abono_compra'] ?? null;
        unset($_SESSION['aviso_abono_compra']);

        $errorFecha = '';

        if ($fechaDesde !== '' && $fechaHasta !== '') {
            if ($fechaDesde > $fechaHasta) {
                $errorFecha = 'La fecha "Desde" no puede ser posterior a la fecha "Hasta".';
            }
        }


        // El resumen usa el pago inicial y los abonos que se muestran en el historial.
        $detalle = filter_input(INPUT_GET, 'detalle') ?: '';
        $DetalleCompra = [];
        $abonosCompra = [];
        $resumenDetalle = [];
        $metodosAbono = ['yape' => 'Yape', 'transferencia' => 'Transferencia bancaria', 'efectivo' => 'Efectivo'];

        if ($detalle !== '') {
            $DetalleCompra = $this->AccionModelo->obtenerDetalleCompra($detalle);
            if ($DetalleCompra) {
                $abonosCompra = $this->AccionModelo->obtenerAbonos($detalle);
                $resumenDetalle = Compra::resumenPago($DetalleCompra[0] + ['TotalAbonos' => array_sum(array_column($abonosCompra, 'Monto'))]);
                $claveAbono = bin2hex(random_bytes(16));
                $catalogos = require __DIR__ . '/../config/catalogosProveedores.php';
                $catalogoAbono = $catalogos[$DetalleCompra[0]['idProveedor']] ?? [];
                $numeroYapeAbono = ($catalogoAbono['whatsapp'] ?? '') ?: $DetalleCompra[0]['Telefono'];
                $qrYapeAbono = $catalogoAbono['qrYape'] ?? '';
            }
        }

        $porPagina = 5;

        $inicio = ($pagina - 1) * $porPagina;

        $Compras=   $this->AccionModelo->obtenerCompras( $fechaDesde,
        $fechaHasta, $proveedor, $inicio, $porPagina);
        foreach ($Compras as &$compra) $compra['resumenPago'] = Compra::resumenPago($compra);
        unset($compra);

        $totalCompras = $this->AccionModelo->contarCompras( $fechaDesde, $fechaHasta, $proveedor);

        $totalPaginas = ceil($totalCompras / $porPagina);
        $Proveedores = $this->AccionModelo->obtenerProveedores();

        $vista = 'registrosCompra';

        require_once __DIR__ .'/../views/PanelPrincipal.php';

    }

}
