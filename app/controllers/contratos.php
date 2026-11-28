<?php

    require_once __DIR__ . '/../models/contrato.php';

    class ContratosController {

        private Contrato $AccionModelo;

        public function __construct(){
            $this->AccionModelo = new Contrato();
        }

        
        public function listaContratos() {

            if (($_GET['tipo'] ?? '') === 'evento') {
                session_start();
                $_SESSION['token_cumplir_evento'] ??= bin2hex(random_bytes(32));
                $tokenCumplirEvento = $_SESSION['token_cumplir_evento'];
            }

            $contratos = $this->AccionModelo->obtenerContratosConVentas();

            $vista = 'listaContratos';

            require_once __DIR__ . '/../views/PanelPrincipal.php';
        }

        public function confirmarEventoCumplido() {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                exit('Método no permitido.');
            }

            session_start();
            $token = $_POST['token'] ?? '';
            $id = $_POST['idContrato'] ?? '';
            $confirmado = false;
            if (is_string($token) && isset($_SESSION['token_cumplir_evento']) &&
                hash_equals($_SESSION['token_cumplir_evento'], $token) && is_string($id) && trim($id) !== '') {
                $confirmado = $this->AccionModelo->confirmarEventoCumplido(trim($id));
            }

            header('Location: index.php?opcion=listaContratos&tipo=evento&' . ($confirmado ? 'cumplido=1' : 'errorCumplir=1'), true, 303);
            exit;
        }


        public function cancelarContratoSinVenta() {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                exit('Método no permitido.');
            }

            $idContrato = $_POST['idContrato'] ?? '';
            $destino = 'index.php?opcion=listaContratos';
            if (($_POST['tipoListado'] ?? '') === 'evento') {
                $destino .= '&tipo=evento';
            }

            try {
                if (is_string($idContrato) && trim($idContrato) !== '' &&
                    $this->AccionModelo->cancelarContratoSinVenta(trim($idContrato))) {
                    $destino .= '&cancelado=1';
                } else {
                    $destino .= '&errorCancelar=1';
                }
            } catch (PDOException $e) {
                error_log('cancelarContratoSinVenta: ' . $e->getMessage());
                $destino .= '&errorCancelar=1';
            }

            header('Location: ' . $destino);
            exit;
        }

        public function verContrato() {

            $idContrato = trim($_GET['idContrato'] ?? '');

            if ($idContrato === '') {
                header('Location: index.php?opcion=listaContratos');
                exit;
            }

            $contrato = $this->AccionModelo->obtenerContratoPorId($idContrato);

            if (!$contrato) {
                echo "No se encontró el contrato solicitado.";
            return;
            }

            $vista = 'verContrato';

            require_once __DIR__ . '/../views/PanelPrincipal.php';
        }


        public function descargarContratoPDF() {

            // 1. Obtener el ID del contrato
            $idContrato = trim($_GET['idContrato'] ?? '');

            if ($idContrato === '') {
                header('Location: index.php?opcion=listaContratos');
                exit;
            }

            // 2. Buscar los datos del contrato
            $contrato = $this->AccionModelo->obtenerContratoPorId($idContrato);

            if (!$contrato) {
                http_response_code(404);
                echo "No se encontró el contrato solicitado.";
                return;
            }

            // 3. Cargar Dompdf
            $autoload = __DIR__ . '/../../vendor/autoload.php';

            if (!file_exists($autoload)) {
                http_response_code(500);
                echo "No se encontró la instalación de Dompdf.";
                return;
            }

            require_once $autoload;

            // 4. Preparar el documento HTML
            ob_start();
            require __DIR__ . '/../views/pdfContrato.php';
            $html = ob_get_clean();

            // 5. Configurar y generar el PDF
            $opciones = new \Dompdf\Options();
            $opciones->set('defaultFont', 'Arial');
            $opciones->set('isHtml5ParserEnabled', true);

            $dompdf = new \Dompdf\Dompdf($opciones);

            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            // 6. Descargar el archivo
            $nombreArchivo = 'Contrato-' .
                preg_replace('/[^A-Za-z0-9_-]/', '', $idContrato) .
                '.pdf';

            $dompdf->stream($nombreArchivo, [
                'Attachment' => true
            ]);

            exit;
        }


        public function contratos(){

            $anio = isset($_GET['anio']) ? (int) $_GET['anio'] : (int) date('Y');

            // Validar el período seleccionado
            if ($anio < 2000 || $anio > 2100) {
                $anio = (int) date('Y');
            }

            // Obtener los contadores correspondientes al año seleccionado
            $resumen = $this->AccionModelo->obtenerResumenPanel($anio);

            // Eventos desde hoy hasta dentro de 30 días
            $proximosEventos = $this->AccionModelo->obtenerProximosEventos();

            $vista = 'contratos';
            require_once __DIR__ . '/../views/PanelPrincipal.php';
        }

        public function nuevoContrato($esEvento = false){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['token_contrato'] = bin2hex(random_bytes(16));
            $tokenContrato = $_SESSION['token_contrato'];

            $idSolicitud = $esEvento ? 0 : (int)($_GET['solicitud'] ?? 0);
            $pedidoContrato = $idSolicitud > 0 ? $this->AccionModelo->pedidoParaContrato($idSolicitud) : null;
            if ($idSolicitud && (!$pedidoContrato || $pedidoContrato['idContrato'])) {
                header('Location: index.php?opcion=productosPorComprar&solicitud=' . $idSolicitud);
                exit;
            }

            if (isset($pedidoContrato['Apellidos'])) {
                $nombrePedido = [$pedidoContrato['Nombre'], $pedidoContrato['Apellidos']];
            } else {
                // Las solicitudes antiguas tenían el nombre completo en un solo campo.
                $nombre = preg_replace('/\s+\(prueba\)$/iu', '', trim($pedidoContrato['Nombre'] ?? ''));
                $nombrePedido = preg_split('/\s+/u', $nombre, 2);
            }
            $Provincias = $this->AccionModelo->obtenerProvincias();
            $vista = $esEvento ? 'nuevoContratoEvento' : 'nuevoContrato';
            require_once __DIR__ . '/../views/PanelPrincipal.php';
        }

        public function obtenerDistritos(){
            $idProvincia = $_POST['idProvincia'];

            if ($idProvincia === ''){
                echo json_encode([]);
                return;
            }

            $Distritos = $this->AccionModelo->obtenerDistritosPorProvincia($idProvincia);
            header('content-type: application/json; charset=utf-8');
            echo  json_encode($Distritos);

        }

        public function buscarColegios(){
        $nombreColegio = trim($_POST['nombreColegio'] ?? '');

            if (mb_strlen($nombreColegio) < 2){
                $this->responderJson([]);
                return;
            }

            $tipoEntidad = $_POST['tipoEntidad'] ?? '';
            if (!in_array($tipoEntidad, ['COLEGIO', 'INSTITUCION'], true)) {
                $tipoEntidad = null;
            }

            $Colegios = $this->AccionModelo->buscarColegiosPorNombre($nombreColegio, $tipoEntidad);
            $this->responderJson($Colegios);
        }

        public function registrarColegio(){

            if($_SERVER['REQUEST_METHOD'] !== 'POST'){
                header('Location: index.php?opcion=nuevoContrato');
                exit;

            }

            $tipoEntidad = ($_POST['tipoEntidad'] ?? '') === 'INSTITUCION' ? 'INSTITUCION' : 'COLEGIO';
            $tipoCentro = $tipoEntidad === 'INSTITUCION' ? 'instituto' : 'colegio';

            // Se quitan los espacios sobrantes (también los dobles del medio)
            $nombreColegio = trim($_POST['NombreColegio'] ?? '');
            $nombreColegio = preg_replace('/\s+/u', ' ', $nombreColegio);

            if ($nombreColegio === '') {
                $this->responderJson([
                    'ok' => false,
                    'mensaje' => "Ingrese el nombre del $tipoCentro."
                ]);
                return;
            }

            if (mb_strlen($nombreColegio) > 150) {
                $this->responderJson([
                    'ok' => false,
                    'mensaje' => "El nombre del $tipoCentro no puede superar los 150 caracteres."
                ]);
                return;
            }
            
            try{
                $colegio = $this->AccionModelo->registrarColegio($nombreColegio, $tipoEntidad);
                
                $this->responderJson([
                    'ok' => true,
                    'idColegio' => $colegio['idColegio'],
                    'NombreColegio' => $colegio['NombreColegio'],
                    'existente' => $colegio['existente']
                ]);     
            } catch (PDOException $e) {
                error_log('registrarColegio: ' . $e->getMessage());

                $this->responderJson([
                    'ok' => false,
                    'mensaje' => "No se pudo registrar el $tipoCentro por un error de base de datos."
                ]);

            }  catch (Exception $e) {
                $this->responderJson([
                    'ok' => false,
                    'mensaje' => $e->getMessage()
                ]);
            }
        }

        public function registrarContrato(){
            if($_SERVER['REQUEST_METHOD'] !== 'POST'){
                header('Location: index.php?opcion=nuevoContrato');
                exit;
            }

            if(session_status() === PHP_SESSION_NONE){
                session_start();
            }

            $tokenGuardado = $_SESSION['token_contrato'] ?? '';
            $tokenEnviado = $_POST['token'] ?? '';

            if($tokenGuardado  === '' || !hash_equals($tokenGuardado, $tokenEnviado)){
                $this->responderJson([
                    'ok'=> false ,
                    'mensaje' => 'Este formulario ya se envio. Recargue la pagina '
                ]);
                return;
            }

            $cliente =[
                'Nombre' => trim($_POST['Nombre'] ?? ''),
                'Apellidos' => trim ($_POST['Apellidos'] ?? ''),
                'Testigo' => trim($_POST['Testigo'] ?? ''),
                'Direccion' => trim ($_POST['DireccionCliente'] ?? ''),
                'TipoDOI' => trim($_POST['TipoDOI'] ?? ''),
                'NumDOI' => trim($_POST['NumDOI'] ?? ''),
                'Telefono' => trim($_POST['Telefono'] ?? ''),
                'Correo' => trim($_POST['Correo'] ?? '')
            ];

            $errores = $this->validarDatos($cliente);

            if (!empty($errores)) {
                $this->responderJson([
                    'ok' => false,
                    'errores' => $errores
                ]);
                return;
            }

            $tipoContrato = $_POST['TipoContrato'] ?? 'colegio';
            if (!in_array($tipoContrato, ['colegio', 'evento'], true)) {
                $this->responderJson(['ok' => false, 'mensaje' => 'Elige un tipo de contrato válido.']);
                return;
            }

            $esEvento = $tipoContrato === 'evento';
            $montoEvento = $_POST['MontoEvento'] ?? '';
            if ($esEvento && (!is_string($montoEvento) || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $montoEvento) || (float)$montoEvento <= 0)) {
                $this->responderJson(['ok' => false, 'mensaje' => 'Ingresa un monto mayor a cero con hasta dos decimales.']);
                return;
            }
            $gradoSeccion = $esEvento ? '' : ($_POST['GradoSeccion'] ?? '');
            if (!is_string($gradoSeccion) || mb_strlen(trim($gradoSeccion), 'UTF-8') > 80) {
                $this->responderJson([
                    'ok' => false,
                    'mensaje' => 'Grado y sección debe tener como máximo 80 caracteres.'
                ]);
                return;
            }

            $contrato =[
                'idColegio' => $esEvento ? null : trim($_POST['idColegio'] ?? ''),
                'GradoSeccion' => trim($gradoSeccion),
                'MontoEvento' => $esEvento ? $montoEvento : null,
                'idDistrito' => trim($_POST['idDistrito'] ?? ''),
                'Evento' => trim($_POST['Evento'] ?? ''),
                'Servicio' => trim($_POST['Servicio'] ?? ''),
                'Direccion' => trim($_POST['Direccion'] ?? ''),
                'FechaEvento' => trim($_POST['FechaEvento'] ?? ''),
                'Condiciones' => trim($_POST['Condiciones'] ?? '')
            ];

            //LLAMAR AL MODELO PARA PODER RELLENAR LAS CAJAS QUE SE HIZO ARRIBA 
            try{    
                $idSolicitud = filter_var($_POST['idSolicitud'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $idContrato = $this->AccionModelo->registrarContrato($cliente, $contrato, $idSolicitud ?: null);

                unset($_SESSION['token_contrato']);

                $this->responderJson([
                    'ok' => true,
                    'idContrato' => $idContrato
                    

                ]);
            } catch (PDOException $e) {
                error_log('registrarContrato: ' . $e->getMessage());

                $this->responderJson([
                    'ok' => false,
                    'mensaje' => 'No se encontro el contrato'
                ]);

            } catch(Exception $e){
                $this->responderJson([
                    'ok' => false,
                    'mensaje' => $e->getMessage()

                ]);
            }
        }

        private function responderJson($datos){
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($datos);
        }

        private function validarDatos($cliente){
            $errores = [];

            $soloLetras = '/^[\p{L} .\'-]+$/u';


            //VALIDACIONES PARA NOMBRE
            if($cliente['Nombre'] === ''){
                $errores['Nombre']= 'Ingrese el nombre del cliente';
            }elseif(!preg_match($soloLetras, $cliente['Nombre'])){
                $errores['Nombre'] = 'El nombre del cliente solo puede contener letras y espacios';
            }elseif(mb_strlen($cliente['Nombre'], 'UTF-8') > 50){
                $errores['Nombre'] = 'El nombre es demasiado largo';
            }
            
            //VALIDACIONES PARA APELLIDOS
            if($cliente['Apellidos'] === ''){
                $errores['Apellidos'] = 'Ingrese los apellidos del cliente';
            
            }elseif (!preg_match($soloLetras, $cliente['Apellidos'])){
                $errores['Apellidos'] = 'Los apellidos del cliente solo pueden contener letras y espacios';

            }elseif(mb_strlen($cliente['Apellidos'], 'UTF-8') > 50){
                $errores['Apellidos'] = 'Los apellidos son demasiado largos';
            }

            //VALIDACIONES PARA TESTIGO OPCIONAL
            if($cliente['Testigo'] !== ''){
                if(!preg_match($soloLetras, $cliente['Testigo'])){
                    $errores['Testigo'] = 'El nombre del testigo solo puede contener letras y espacios';
                }elseif(strlen($cliente['Testigo']) > 50){
                    $errores['Testigo'] = 'El nombre del testigo es demasiado largo';
                }
            }

            // TIPO Y NÚMERO DE DOCUMENTO (opcionales, pero van juntos)
            $tipo = $cliente['TipoDOI'];
            $numero = $cliente['NumDOI'];

            if ($tipo !== '' && $tipo !== 'DNI' && $tipo !== 'RUC' && $tipo !== 'CE') {
                $errores['TipoDOI'] = 'Seleccione un tipo de documento válido.';
            } elseif ($tipo === '' && $numero !== '') {
                $errores['TipoDOI'] = 'Seleccione el tipo de documento.';
            } elseif ($tipo !== '' && $numero === '') {
                $errores['NumDOI'] = 'Ingrese el número de documento.';
            } elseif ($numero !== '' && !ctype_digit($numero)) {
                $errores['NumDOI'] = 'El número de documento solo puede contener números.';
            } elseif ($tipo === 'DNI' && strlen($numero) !== 8) {
                $errores['NumDOI'] = 'El DNI debe tener 8 dígitos.';
            } elseif ($tipo === 'RUC' && strlen($numero) !== 11) {
                $errores['NumDOI'] = 'El RUC debe tener 11 dígitos.';
            } elseif ($tipo === 'CE' && (strlen($numero) < 9 || strlen($numero) > 12)) {
                $errores['NumDOI'] = 'El carné de extranjería debe tener entre 9 y 12 dígitos.';
            }

            // TELÉFONO (obligatorio)
            if ($cliente['Telefono'] === '') {
                $errores['Telefono'] = 'Ingrese el teléfono.';
            } elseif (!ctype_digit($cliente['Telefono'])) {
                $errores['Telefono'] = 'El teléfono solo puede contener números.';
            } elseif (strlen($cliente['Telefono']) < 7 || strlen($cliente['Telefono']) > 9) {
                $errores['Telefono'] = 'El teléfono debe tener entre 7 y 9 dígitos.';
            }

            // CORREO (opcional)
            if ($cliente['Correo'] !== '') {
                if (!filter_var($cliente['Correo'], FILTER_VALIDATE_EMAIL) || mb_strlen($cliente['Correo']) > 100) {
                    $errores['Correo'] = 'Ingrese un correo válido (máximo 100 caracteres).';
                }
            }

            // DIRECCIÓN DEL CLIENTE (obligatoria)
            if ($cliente['Direccion'] === '') {
                $errores['DireccionCliente'] = 'Ingrese la dirección del cliente.';
            } elseif (mb_strlen($cliente['Direccion']) > 200) {
                $errores['DireccionCliente'] = 'La dirección es demasiado larga.';
            }

            return $errores;
        }

    

        
    }
