<?php

require_once __DIR__ . '/../models/compra.php';

class CompraController {

    private Compra $AccionModelo;

    public function __construct(){
        $this->AccionModelo = new Compra();
    }

    public function Compra() {
        session_start();
        $catalogos = require __DIR__ . '/../config/catalogosProveedores.php';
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

        $Proveedores = $this->AccionModelo->obtenerProveedores();
        $vista = 'compra';
        require_once __DIR__ . '/../views/PanelPrincipal.php';

        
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
            } elseif ($estado === 'REGISTRAR') {
                try {
                    $_SESSION['mensajes_solicitud_compra'][$id] = $this->AccionModelo->registrarSolicitud(
                        $id, $_POST['pago'] ?? []
                    );
                    header('Location: index.php?opcion=nuevoContrato&solicitud=' . $id, true, 303);
                    exit;
                } catch (PDOException $error) {
                    error_log($error->getMessage());
                    $_SESSION['error_solicitud_compra'] = 'No se guardó la compra. Revisa la solicitud e inténtalo de nuevo.';
                } catch (Exception $error) {
                    $_SESSION['error_solicitud_compra'] = $error->getMessage();
                }
            } elseif ($estado === 'DESCARTADA') {
                if ($modelo->resolver($id, $estado)) {
                    $_SESSION['aviso_solicitud_compra'] = 'Pedido cancelado.';
                } else {
                    $_SESSION['error_solicitud_compra'] = 'El pedido ya fue comprado o cancelado.';
                }
            }
            header('Location: ' . $url . ($id ? '&solicitud=' . $id : ''), true, 303);
            exit;
        }

        $solicitudes = $modelo->solicitudes();
        $comprasPorSolicitud = $modelo->comprasRegistradas();
        $etiquetasPestanas = ['pendientes' => 'Falta pedir', 'realizados' => 'Pedidos realizados', 'cancelados' => 'Pedidos cancelados'];
        $gruposSolicitudes = array_fill_keys(array_keys($etiquetasPestanas), []);
        foreach ($solicitudes as $id => $solicitud) {
            $grupo = isset($comprasPorSolicitud[$id]) ? 'realizados'
                : ($solicitud['Estado'] === 'DESCARTADA' ? 'cancelados' : 'pendientes');
            $gruposSolicitudes[$grupo][$id] = $solicitud;
        }
        $pestana = $_GET['estado'] ?? '';
        if (!is_string($pestana) || !isset($gruposSolicitudes[$pestana])) {
            $pestana = 'pendientes';
            $idSolicitado = (int)($_GET['solicitud'] ?? 0);
            foreach ($gruposSolicitudes as $grupo => $pedidos) {
                if (isset($pedidos[$idSolicitado])) $pestana = $grupo;
            }
        }
        $solicitudes = $gruposSolicitudes[$pestana];
        $idSeleccionado = (int)($_GET['solicitud'] ?? array_key_first($solicitudes));
        $seleccionada = $solicitudes[$idSeleccionado] ?? null;
        $proveedores = $this->AccionModelo->obtenerProveedores();
        $catalogos = require __DIR__ . '/../config/catalogosProveedores.php';
        $nombresProveedores = [];
        foreach ($proveedores as $proveedor) {
            $id = $proveedor['idProveedor'];
            $nombresProveedores[$id] = $catalogos[$id]['nombre'] ?? $proveedor['NombreProveedor'];
        }
        $mensajes = $_SESSION['mensajes_solicitud_compra'][$idSeleccionado] ?? [];
        foreach ($mensajes as &$mensaje) {
            $mensaje = $this->prepararMensajeProveedor($mensaje, $catalogos);
        }
        unset($mensaje);
        $errorCompra = $_SESSION['error_solicitud_compra'] ?? '';
        $avisoCompra = $_SESSION['aviso_solicitud_compra'] ?? '';
        unset($_SESSION['error_solicitud_compra'], $_SESSION['aviso_solicitud_compra']);
        $vista = 'productosPorComprar';
        require __DIR__ . '/../views/PanelPrincipal.php';
    }

    // Cada proveedor recibe solo sus artículos y el importe que se confirmó.
    private function prepararMensajeProveedor($datos, $catalogos) {
        $proveedor = $datos['proveedor'];
        $catalogo = $catalogos[$proveedor['idProveedor']] ?? [];
        $datos['nombreProveedor'] = $catalogo['nombre'] ?? $proveedor['NombreProveedor'];
        $telefono = preg_replace('/[\s()+-]/', '', $catalogo['whatsapp'] ?? $proveedor['Telefono'] ?? '');
        if (preg_match('/^9\d{8}$/D', $telefono)) {
            $telefono = '51' . $telefono;
        }

        $texto = ['Hola, te envío el detalle de la compra ' . $datos['compra'] . '.'];
        foreach ($datos['productos'] as $producto) {
            $texto[] = '• ' . $producto['cantidad'] . ' × ' . $producto['nombre'];
        }
        if ($datos['pagado'] > 0) {
            $medio = $datos['metodo'] === 'yape' ? 'Yape' : 'transferencia bancaria';
            $texto[] = 'Te envié S/ ' . number_format($datos['pagado'] / 100, 2) . ' por ' . $medio . ' a nombre de Jonathan Arteaga.';
            if ($datos['seguridad'] !== '') {
                $texto[] = 'Código de seguridad de Yape: ' . $datos['seguridad'];
            }
        } else {
            $texto[] = 'Esta compra se registró sin pago.';
        }
        if ($datos['total'] > $datos['pagado']) {
            $texto[] = 'Saldo de anuarios: S/ ' . number_format(($datos['total'] - $datos['pagado']) / 100, 2);
        }
        if ($datos['motivo'] !== '') {
            $texto[] = 'Motivo: ' . $datos['motivo'];
        }
        $texto[] = '¿Me confirmas la recepción? Gracias.';
        $datos['texto'] = implode("\n", $texto);
        $datos['enlace'] = preg_match('/^519\d{8}$/D', $telefono)
            ? 'https://wa.me/' . $telefono . '?text=' . rawurlencode($datos['texto'])
            : '';
        return $datos;
    }

    public function RegistrosCompra(){
        $fechaDesde = $_GET['fechaDesde'] ?? '';
        $fechaHasta = $_GET['fechaHasta'] ?? '';
        $proveedor = $_GET['proveedor'] ?? '';

        $errorFecha = '';

        if ($fechaDesde !== '' && $fechaHasta !== '') {
            if ($fechaDesde > $fechaHasta) {
                $errorFecha = 'La fecha "Desde" no puede ser posterior a la fecha "Hasta".';
            }
        }


        //aca es el detalle de la compra//
        $detalle = $_GET['detalle'] ?? '';
        $DetalleCompra = [];

        if($detalle !== ''){
            $DetalleCompra = $this->AccionModelo->obtenerDetalleCompra($detalle);
        }

        $pagina = $_GET['pagina'] ?? 1;
        $porPagina = 5;

        $inicio = ($pagina - 1) * $porPagina;

        $Compras=   $this->AccionModelo->obtenerCompras( $fechaDesde,
        $fechaHasta, $proveedor, $inicio, $porPagina);

        $totalCompras = $this->AccionModelo->contarCompras( $fechaDesde, $fechaHasta, $proveedor);

        $totalPaginas = ceil($totalCompras / $porPagina);
        $Proveedores = $this->AccionModelo->obtenerProveedores();

        $vista = 'registrosCompra';

        require_once __DIR__ .'/../views/PanelPrincipal.php';

    }

}
