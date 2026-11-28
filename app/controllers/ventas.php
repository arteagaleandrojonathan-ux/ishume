<?php

require_once __DIR__ . '/../models/venta.php';

class VentasController {

    private Venta $AccionModelo;

    public function __construct() {
        $this->AccionModelo = new Venta();
    }

    // Mostrar el listado de ventas
    public function ventas() {

        $idVenta = trim(filter_input(INPUT_GET, 'idVenta') ?? '');
        $busquedaColegio = mb_substr(trim(filter_input(INPUT_GET, 'colegio') ?? ''), 0, 150);
        if ($idVenta === '' && ($_GET['tipo'] ?? '') === 'evento') {
            header('Location: index.php?opcion=listaContratos&tipo=evento');
            return;
        }
        $ventas = $this->AccionModelo->obtenerVentas($busquedaColegio);

        // si se recibe el ID de la venta filtramos la lista de esA VENTA gracias a su ID
        $ventas = array_filter($ventas, function ($venta) use ($idVenta) {
            return $idVenta !== '' ? $venta['idVenta'] === $idVenta : $venta['idColegio'] !== null;
        });

        $vista = 'ventas';

        require_once __DIR__ . "/../views/PanelPrincipal.php";
    }

    public function resumenVentas() {
        require_once __DIR__ . '/../models/contrato.php';
        $modelo = new Contrato();
        $mes = filter_input(INPUT_GET, 'mes', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 12]]) ?: (int)date('m');
        $anio = filter_input(INPUT_GET, 'anio', FILTER_VALIDATE_INT, ['options' => ['min_range' => 2000, 'max_range' => 2100]]) ?: (int)date('Y');

        $resumen = $modelo->obtenerResumenPanel($anio);
        $resumenMensual = $modelo->obtenerResumenMensual($mes, $anio);
        $totalEventosCumplidos = $modelo->obtenerTotalEventosCumplidos($mes, $anio);
        $cobrosDelMes = $modelo->obtenerCobrosDelMes($mes, $anio);
        $pagosPorVencer = $modelo->obtenerPagosPorVencer($mes, $anio);
        $ultimosPagos = $modelo->obtenerUltimosPagos($mes, $anio);

        $vista = 'resumenVentas';
        require_once __DIR__ . '/../views/PanelPrincipal.php';
    }

    // Mostrar pantalla para registrar una venta
    public function nuevaVenta() {

        $idContrato = is_string($_GET['idContrato'] ?? null) ? trim($_GET['idContrato']) : '';

        if (empty($idContrato)) {
            http_response_code(400);
            exit("No se recibió el ID del contrato.");
        }

        try {
            $beneficios = $this->AccionModelo->beneficiosVenta($idContrato);
        } catch (DomainException $error) {
            http_response_code(400);
            echo htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8');
            return;
        }

        $productos = $this->AccionModelo->obtenerProductosActivos();

        $cantidadesPedido = $this->AccionModelo->cantidadesDelPedido($idContrato);
        $productosPedido = [];
        foreach ($productos as $producto) {
            $idModelo = $producto['idModelo'];
            if (isset($cantidadesPedido[$idModelo])) {
                $productosPedido[] = [
                    'idModelo' => $idModelo,
                    'nombre' => $producto['NombreMaterial'],
                    'precio' => (float)$producto['Precio'],
                    'cantidad' => (int)$cantidadesPedido[$idModelo],
                    'categoria' => $producto['idCategoria'],
                ];
            }
        }

        $metodosPago = $this->AccionModelo->obtenerMetodosPago();

        require_once __DIR__ . "/../views/nuevaVenta.php";
    }

    public function cotizarVenta(): void {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido.']);
            return;
        }
        $datos = json_decode(file_get_contents('php://input'), true);
        if (!is_string($datos['idContrato'] ?? null) || !is_array($datos['productos'] ?? null)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'mensaje' => 'Revisa el contrato y los productos.']);
            return;
        }
        try {
            $calculo = $this->AccionModelo->cotizarVenta(
                $datos['idContrato'], $datos['productos'], ($datos['descuentoProvincia'] ?? false) === true
            );
            unset($calculo['detalles']);
            echo json_encode(['ok' => true] + $calculo);
        } catch (DomainException $error) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'mensaje' => $error->getMessage()]);
        }
    }

    // Registrar una venta
    public function registrarVenta() {

        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode([
                'ok' => false,
                'mensaje' => 'Método no permitido.'
            ]);
            return;
        }

        $datos = json_decode(file_get_contents('php://input'), true);

        if (!is_array($datos)) {
            http_response_code(400);
            echo json_encode([
                'ok' => false,
                'mensaje' => 'Los datos enviados no son válidos.'
            ]);
            return;
        }

        $idContrato = is_string($datos['idContrato'] ?? null) ? trim($datos['idContrato']) : '';
        $productos = $datos['productos'] ?? [];
        $pagos = $datos['pagos'] ?? [];

        if ($idContrato === '') {
            http_response_code(400);
            echo json_encode([
                'ok' => false,
                'mensaje' => 'No se recibió el contrato.'
            ]);
            return;
        }

        if (!is_array($productos) || empty($productos)) {
            http_response_code(400);
            echo json_encode([
                'ok' => false,
                'mensaje' => 'Agrega al menos un producto.'
            ]);
            return;
        }

        if (!is_array($pagos) || empty($pagos)) {
            http_response_code(400);
            echo json_encode([
                'ok' => false,
                'mensaje' => 'Agrega al menos un pago.'
            ]);
            return;
        }

        foreach ($pagos as $pago) {

            $idMetodoPago = trim($pago['idMetodoPago'] ?? '');
            $monto = $pago['monto'] ?? 0;

            if ($idMetodoPago === '' || !is_numeric($monto) ||!is_finite((float)$monto) || (float)$monto <= 0) {
                http_response_code(400);
                echo json_encode([
                    'ok' => false,
                    'mensaje' => 'Los datos de uno de los pagos no son válidos.'
                ]);
                return;
            }
        }

        try {

            $idVenta = $this->AccionModelo->registrarVenta(
                $idContrato,
                $productos,
                $pagos,
                ($datos['descuentoProvincia'] ?? false) === true,
                is_string($datos['revision'] ?? null) ? $datos['revision'] : null
            );

            echo json_encode([
                'ok' => true,
                'mensaje' => 'Venta registrada correctamente.',
                'idVenta' => $idVenta
            ]);

        } catch (Exception $e) {

            http_response_code(400);

            echo json_encode([
                'ok' => false,
                'mensaje' => $e->getMessage()
            ]);
        }
    }

    // Mostrar el detalle de una venta
    public function agregarAlumnoVenta(): void {
        session_start();
        $token = $_SESSION['token_alumno_venta'] ??= bin2hex(random_bytes(32));
        $idVenta = filter_input(INPUT_GET, 'idVenta') ?? '';
        $venta = $this->AccionModelo->obtenerVentaPorId($idVenta);
        $urlDetalle = 'index.php?opcion=detalleVenta&idVenta=' . urlencode($idVenta);
        if (!$venta || $venta['TipoEntidad'] !== 'COLEGIO' || $venta['EstadoVenta'] === 'ANULADA' || $venta['EstadoContrato'] === 'CANCELADO') {
            header('Location: index.php?opcion=ventas', true, 303);
            return;
        }

        $cuadros = array_filter($this->AccionModelo->obtenerProductosActivos(), fn($modelo) => $modelo['idCategoria'] === 'CAT-002');
        $nombres = $apellidos = $modeloElegido = $errorAlumno = '';
        $clave = bin2hex(random_bytes(16));

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nombres = trim(filter_input(INPUT_POST, 'nombres') ?? '');
            $apellidos = trim(filter_input(INPUT_POST, 'apellidos') ?? '');
            $modeloElegido = filter_input(INPUT_POST, 'idModelo') ?? '';
            $claveEnviada = filter_input(INPUT_POST, 'clave') ?? '';

            try {
                if (!hash_equals($token, filter_input(INPUT_POST, 'token') ?? '') || !preg_match('/^[a-f0-9]{32}$/D', $claveEnviada)) {
                    throw new DomainException('Vuelve a abrir el formulario e inténtalo de nuevo.');
                }
                $clave = $claveEnviada;
                if ($nombres === '' || $apellidos === '' || mb_strlen($nombres) > 100 || mb_strlen($apellidos) > 100) {
                    throw new DomainException('Ingresa los nombres y apellidos del alumno.');
                }
                $nombre = preg_replace('/\s+/u', ' ', $nombres . ' ' . $apellidos);
                if (!$nombre) throw new DomainException('Revisa los nombres y apellidos del alumno.');

                $idSolicitud = $this->AccionModelo->agregarAlumno($idVenta, $modeloElegido, $nombre, $clave);
                $_SESSION['aviso_alumno_venta'] = ['idVenta' => $idVenta, 'idSolicitud' => $idSolicitud];
                header('Location: ' . $urlDetalle, true, 303);
                return;
            } catch (DomainException $error) {
                $errorAlumno = $error->getMessage();
            } catch (PDOException $error) {
                error_log('No se pudo agregar un alumno a la venta. Código ' . $error->getCode());
                $errorAlumno = 'No se guardó el alumno. Vuelve a intentarlo.';
            }
        }

        $vista = 'agregarAlumnoVenta';
        require __DIR__ . '/../views/PanelPrincipal.php';
    }

    public function detalleVenta() {

        session_start();
        $_SESSION['token_gestion_catalogo'] ??= bin2hex(random_bytes(32));

        $idVenta = $_GET['idVenta'] ?? '';

        if (empty($idVenta)) {
            http_response_code(400);
            exit("No se recibió el código de la venta.");
        }

        $venta = $this->AccionModelo->obtenerVentaPorId($idVenta);

        if (!$venta) {
            http_response_code(404);
            exit("No se encontró la venta solicitada.");
        }

        $avisoAlumnoVenta = $_SESSION['aviso_alumno_venta'] ?? null;
        if (($avisoAlumnoVenta['idVenta'] ?? null) === $idVenta) {
            unset($_SESSION['aviso_alumno_venta']);
        } else {
            $avisoAlumnoVenta = null;
        }

        $detalles = $this->AccionModelo->obtenerDetallesVenta($idVenta);
        $pagos = $this->AccionModelo->obtenerPagosVenta($idVenta);
        $metodosPago = $this->AccionModelo->obtenerMetodosPago();

        //no puede ser menor a la fehca de hoy 
        $fechaMinima = (new DateTimeImmutable('today', new DateTimeZone('America/Lima')))->format('Y-m-d');

        // Indicar al panel principal qué vista debe cargar
        $vista = 'detalleVenta';

        require_once __DIR__ . "/../views/PanelPrincipal.php";
    }


    // Actualizar las fechas de una venta
    public function actualizarFechasVenta() {

        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode([
                'ok' => false,
                'mensaje' => 'Método no permitido.'
            ]);
            return;
        }

        $datos = json_decode(file_get_contents('php://input'), true);

        if (!is_array($datos)) {
            http_response_code(400);
            echo json_encode([
                'ok' => false,
                'mensaje' => 'Los datos enviados no son válidos.'
            ]);
            return;
        }

        $idVenta = is_string($datos['idVenta'] ?? null) ? trim($datos['idVenta']) : '';

        if ($idVenta === '') {
            http_response_code(400);
            echo json_encode([
                'ok' => false,
                'mensaje' => 'No se recibió el código de la venta.'
            ]);
            return;
        }

        try {
            $venta = $this->AccionModelo->obtenerVentaPorId($idVenta);
            if (!$venta) {
                throw new Exception('No se encontró la venta.');
            }
            if ($venta['EstadoVenta'] === 'ANULADA') {
                throw new Exception('La venta está anulada.');
            }

            // Las fechas nuevas son obligatorias. Una fecha ya guardada se puede conservar.
            $hoy = (new DateTimeImmutable('today', new DateTimeZone('America/Lima')))->format('Y-m-d');
            $camposFecha = [
                'fechaEntrega' => ['FechaEntrega', 'fecha de entrega'],
                'fechaLimitePago' => ['FechaLimitePago', 'fecha límite de pago'],
            ];
            $fechas = [];
            foreach ($camposFecha as $campo => [$columna, $etiqueta]) {
                $valor = $datos[$campo] ?? '';
                if ($valor === '') {
                    throw new Exception("Selecciona la $etiqueta.");
                }
                if (!is_string($valor) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $valor)) {
                    throw new Exception("La $etiqueta no es válida.");
                }
                $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
                if (!$fecha || $fecha->format('Y-m-d') !== $valor) {
                    throw new Exception("La $etiqueta no es válida.");
                }

                $valorGuardado = substr((string)$venta[$columna], 0, 10);
                if ($valor < $hoy && $valor !== $valorGuardado) {
                    throw new Exception("La $etiqueta no puede ser anterior a hoy.");
                }
                $fechas[$campo] = $valor === $valorGuardado ? $venta[$columna] : $valor;
            }

            $entrega = $fechas['fechaEntrega'];
            $limite = $fechas['fechaLimitePago'];
            $hayCambios = $entrega !== $venta['FechaEntrega'] || $limite !== $venta['FechaLimitePago'];
            if ($hayCambios && !$this->AccionModelo->actualizarFechasVenta($idVenta, $entrega, $limite)) {
                throw new Exception('No se pudieron actualizar las fechas.');
            }

            echo json_encode([
                'ok' => true,
                'mensaje' => 'Las fechas se actualizaron correctamente.'
            ]);

        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode([
                'ok' => false,
                'mensaje' => $e->getMessage()
            ]);
        }
    }


    // Registrar un pago adicional en una venta existente
    public function registrarPagoAdicional() {

        header('Content-Type: application/json; charset=utf-8');

        // Comprobar que la solicitud sea POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);

            echo json_encode([
                'ok' => false,
                'mensaje' => 'Método no permitido.'
            ]);

            return;
        }

        // Recibir los datos enviados desde JavaScript
        $datos = json_decode(file_get_contents('php://input'), true);

        if (!is_array($datos)) {
            http_response_code(400);

            echo json_encode([
                'ok' => false,
                'mensaje' => 'Los datos enviados no son válidos.'
            ]);

            return;
        }

        // Obtener los datos del pago
        $idVenta = is_string($datos['idVenta'] ?? null) ? trim($datos['idVenta']) : '';
        $idMetodoPago = is_string($datos['idMetodoPago'] ?? null) ? trim($datos['idMetodoPago']) : '';
        $monto = $datos['monto'] ?? null;
        $codigoSeguridad = $datos['codigoSeguridad'] ?? '';
        $observacion = is_string($datos['observacion'] ?? null) ? trim($datos['observacion']) : '';
        $abonoVerificado = ($datos['abonoVerificado'] ?? false) === true;

        // Validar los datos obligatorios
        if ($idVenta === '' || $idMetodoPago === '') {
            http_response_code(400);

            echo json_encode([
                'ok' => false,
                'mensaje' => 'Faltan datos obligatorios para registrar el pago.'
            ]);

            return;
        }

        if (
            !is_numeric($monto) ||
            !is_finite((float) $monto) ||
            (float) $monto <= 0
        ) {
            http_response_code(400);

            echo json_encode([
                'ok' => false,
                'mensaje' => 'Ingresa un monto válido mayor que cero.'
            ]);

            return;
        }

        // Registrar el pago mediante el modelo
        try {

            $resultado = $this->AccionModelo->registrarPagoAdicional(
                $idVenta,
                $idMetodoPago,
                $monto,
                $codigoSeguridad,
                $observacion,
                $abonoVerificado
            );

            echo json_encode([
                'ok' => true,
                'mensaje' => 'El pago se registró correctamente.',
                'pago' => $resultado
            ]);

        } catch (Throwable $e) {

            http_response_code(400);

            echo json_encode([
                'ok' => false,
                'mensaje' => $e->getMessage()
            ]);
        }
    }


    public function anularVenta() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método no permitido.');
        }

        $idVenta = trim($_POST['idVenta'] ?? '');
        $motivo = $_POST['motivo'] ?? '';
        $motivo = is_string($motivo) ? trim($motivo) : '';

        if ($idVenta === '') {
            header('Location: index.php?opcion=ventas&error=' . urlencode('No se recibió el código de la venta.'));
            exit;
        }

        try {
            if ($motivo === '' || mb_strlen($motivo) > 255) {
                throw new Exception('Escribe un motivo de 1 a 255 caracteres para anular la venta.');
            }

            $this->AccionModelo->anularVenta($idVenta, $motivo);

            header('Location: index.php?opcion=ventas&anulada=1');
            exit;

        } catch (Throwable $e) {
            header('Location: index.php?opcion=ventas&error=' . urlencode($e->getMessage()));
            exit;
        }
    }
}
?>
