<?php

require_once __DIR__ . '/../models/inventario.php';
require_once __DIR__ . '/../models/compra.php';
require_once __DIR__ . '/../models/configuracion.php';

class ConfiguracionController {
    private const CLAVE_RETIRO = '$2y$10$s.tKSWmoSaAoHRPJ7nMWLOLNORLRZOd3nuk3mNOROQ.6zZOkY4hgi';

    public function versionCatalogo() {
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-store');
        echo (new ConfiguracionModelo())->versionCatalogo(($_GET['bandeja'] ?? '') === '1');
    }

    public function Configuracion() {
        session_start();
        $_SESSION['token_configuracion'] ??= bin2hex(random_bytes(32));
        $apartados = ['catalogo' => 'Modelos', 'proveedores' => 'Proveedores', 'marcos' => 'Tipos de marco'];
        $seccion = $this->texto($_GET, 'seccion');
        if (!in_array($seccion, [...array_keys($apartados), 'apariencia'], true)) $seccion = 'catalogo';
        $modo = $this->texto($_GET, 'modo');
        if (!in_array($modo, ['agregar', 'actualizar', 'eliminar'], true)) {
            $modo = isset($_GET['modelo']) || isset($_GET['registro']) ? 'actualizar' : 'agregar';
        }
        $url = 'index.php?opcion=configuracion';
        $urlApartado = $url . '&seccion=' . $seccion . '&modo=' . $modo;
        $error = '';
        $aviso = $_SESSION['aviso_configuracion'] ?? '';
        unset($_SESSION['aviso_configuracion']);

        if (isset($apartados[$seccion])) {
            $config = new ConfiguracionModelo();
            $buscar = $this->texto($_GET, 'buscar');
            $campoId = $seccion === 'catalogo' ? 'modelo' : 'registro';
            $id = $modo === 'agregar' ? '' : $this->texto($_GET, $campoId);
            $datos = $id !== '' ? $config->obtener($seccion, $id) : [];
            if ($datos === false) {
                $error = 'El registro no está disponible.';
                $datos = [];
                $id = '';
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($modo === 'eliminar' || $seccion !== 'catalogo')) {
                try {
                    $this->validarToken();
                    if ($error !== '') throw new DomainException($error);
                    $accion = $this->texto($_POST, 'accion');
                    if ($modo === 'eliminar' && $id && $accion === 'confirmar') {
                        $clave = $_POST['claveRetiro'] ?? '';
                        if (!is_string($clave) || strlen($clave) > 72 || !password_verify($clave, self::CLAVE_RETIRO)) {
                            throw new DomainException('La contraseña es incorrecta.');
                        }
                        $config->confirmarEliminacion($seccion, $id);
                        $_SESSION['aviso_configuracion'] = $seccion === 'marcos' ? 'Tipo de marco eliminado.' : 'Registro archivado.';
                    } elseif ($modo === 'actualizar' && $id && $seccion === 'proveedores' && $accion === 'activar') {
                        $config->reactivar($seccion, $id);
                        $_SESSION['aviso_configuracion'] = 'Proveedor reactivado.';
                    } elseif ($modo !== 'eliminar' && $accion === 'guardar' && ($modo === 'agregar' || $id)) {
                        $datos = $this->datosRegistro($seccion);
                        $id = $config->guardar($seccion, $id, array_values($datos));
                        $_SESSION['aviso_configuracion'] = 'Registro ' . $id . ' guardado.';
                    } else {
                        throw new DomainException('Selecciona un registro y una acción válida.');
                    }
                    $destino = $modo === 'eliminar' ? 'eliminar' : 'actualizar';
                    $seleccion = $modo === 'eliminar' && $seccion === 'marcos' ? '' : '&' . $campoId . '=' . urlencode($id);
                    header('Location: ' . $url . '&seccion=' . $seccion . '&modo=' . $destino . $seleccion, true, 303);
                    exit;
                } catch (Throwable $excepcion) {
                    $error = $this->mensajeError($excepcion);
                }
            }
            if ($seccion !== 'catalogo' || $modo === 'eliminar') $registros = $config->listar($seccion, $buscar);
        }

        if ($seccion === 'catalogo' && $modo !== 'eliminar') {
            $inventario = new Inventario();
            $categorias = array_column($inventario->obtenerCategorias(), 'NombreCategoria', 'idCategoria');
            $marcos = array_column($inventario->obtenerMarcos(), 'NombreMarco', 'idTipoMarco');
            $proveedores = array_column((new Compra())->obtenerProveedores(), 'NombreProveedor', 'idProveedor');
            if ($id !== '') {
                $datos = $inventario->obtenerModeloConfiguracion($id);
            }

            // Revisar formularios y regresar al modelo después de guardar.
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && $modo !== 'eliminar') {
                $foto = null;
                try {
                    $this->validarToken();
                    if ($error !== '') {
                        throw new DomainException($error);
                    }

                    $accion = $this->texto($_POST, 'accion');
                    if ($id !== '' && $accion === 'activar') {
                        $config->reactivar('catalogo', $id);
                        $_SESSION['aviso_configuracion'] = 'Modelo activado.';
                    } elseif ($accion === 'guardar' && ($modo === 'agregar' || $id)) {
                        foreach (['NombreMaterial', 'idCategoria', 'idTipoMarco', 'Color', 'NivelEducativo', 'Precio',
                            'idProveedor', 'PrecioCompra', 'NombreCatalogo'] as $campo) {
                            $datos[$campo] = $this->texto($_POST, $campo);
                        }
                        $datos['TamañoHorizontal'] = $this->texto($_POST, 'ancho');
                        $datos['TamañoVertical'] = $this->texto($_POST, 'alto');

                        if ($datos['idCategoria'] === 'CAT-001') {
                            $datos['idProveedor'] = 'PRV-001';
                        }
                        $this->validarModelo($datos, $categorias, $marcos, $proveedores);
                        $foto = $this->guardarFoto($_FILES['Imagen'] ?? []);
                        if ($id === '' && $datos['idCategoria'] === 'CAT-002' && $foto === null) {
                            throw new DomainException('Adjunta una imagen para guardar el cuadro.');
                        }
                        $registro = $datos;
                        $registro['Imagen'] = $foto;
                        $id = $inventario->guardarModeloCatalogo($id, $registro);
                        $_SESSION['aviso_configuracion'] = 'Modelo ' . $id . ' guardado.';
                    } else {
                        throw new DomainException('La acción no está disponible.');
                    }

                    header('Location: ' . $url . '&modo=actualizar&modelo=' . urlencode($id), true, 303);
                    exit;
                } catch (Throwable $excepcion) {
                    if ($foto !== null) unlink(__DIR__ . '/../../public/' . $foto);
                    if (!($excepcion instanceof DomainException)) error_log($excepcion->getMessage());
                    $error = $excepcion instanceof DomainException ? $excepcion->getMessage() : 'No se pudo guardar el modelo.';
                }
            }
            $modelos = $inventario->buscarParaConfigurar($buscar);
        }

        $vista = 'configuracion';
        require_once __DIR__ . '/../views/PanelPrincipal.php';
    }

    private function validarToken() {
        if (!hash_equals($_SESSION['token_configuracion'], $this->texto($_POST, 'token'))) {
            throw new DomainException('El formulario venció. Actualiza la página.');
        }
    }

    private function mensajeError($excepcion) {
        if ($excepcion instanceof DomainException) return $excepcion->getMessage();
        error_log($excepcion->getMessage());
        return 'No se pudo completar la operación.';
    }

    private function datosRegistro($seccion) {
        $campos = $seccion === 'proveedores'
            ? ['NombreProveedor' => 50, 'RazonSocial' => 100, 'Ruc' => 11, 'Telefono' => 20, 'Correo' => 100]
            : ['NombreMarco' => 100];
        $datos = [];
        foreach ($campos as $campo => $limite) {
            $valor = $this->texto($_POST, $campo);
            if (mb_strlen($valor) > $limite || ($valor === '' && !in_array($campo, ['Telefono', 'Correo'], true))) {
                throw new DomainException('Revisa los campos obligatorios y la longitud de cada dato.');
            }
            $datos[$campo] = $valor;
        }
        if ($seccion === 'proveedores' && (!preg_match('/^\d{11}$/D', $datos['Ruc'])
            || ($datos['Correo'] !== '' && !filter_var($datos['Correo'], FILTER_VALIDATE_EMAIL)))) {
            throw new DomainException('Ingresa un RUC de 11 dígitos y revisa el correo del proveedor.');
        }
        return $datos;
    }

    private function texto($datos, $campo) {
        return is_string($datos[$campo] ?? null) ? trim($datos[$campo]) : '';
    }

    private function validarModelo($datos, $categorias, $marcos, $proveedores) {
        foreach (['NombreMaterial', 'Color', 'NivelEducativo'] as $campo) {
            if ($datos[$campo] === '' || mb_strlen($datos[$campo], 'UTF-8') > 100) {
                throw new DomainException('Completa el nombre, el color y el nivel con un máximo de 100 caracteres por campo.');
            }
        }
        if (!isset($categorias[$datos['idCategoria']], $marcos[$datos['idTipoMarco']])) {
            throw new DomainException('Selecciona una categoría y un marco válidos.');
        }
        if ($datos['idProveedor'] !== '' && !isset($proveedores[$datos['idProveedor']])) {
            throw new DomainException('Selecciona un proveedor activo.');
        }
        foreach (['Precio', 'PrecioCompra'] as $campo) {
            if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $datos[$campo])) {
                throw new DomainException('El precio y el costo deben ser montos desde 0 con hasta dos decimales.');
            }
        }
        if ($datos['idProveedor'] === '' && (float)$datos['PrecioCompra'] > 0) {
            throw new DomainException('Selecciona un proveedor para guardar su costo de compra.');
        }
        if (mb_strlen($datos['NombreCatalogo']) > 150) {
            throw new DomainException('El nombre en el catálogo del proveedor admite hasta 150 caracteres.');
        }
        if ($datos['idProveedor'] === '' && $datos['NombreCatalogo'] !== '') {
            throw new DomainException('Selecciona el proveedor para guardar el nombre de su catálogo.');
        }
        foreach (['TamañoHorizontal', 'TamañoVertical'] as $campo) {
            if (!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D', $datos[$campo])) {
                throw new DomainException('Las medidas deben estar entre 0 y 999.99 cm.');
            }
        }
    }

    // Guardar fotos con un nombre generado y una extensión de imagen validada.
    private function guardarFoto($archivo) {
        if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if ($archivo['error'] !== UPLOAD_ERR_OK || $archivo['size'] > 2 * 1024 * 1024) {
            throw new DomainException('La imagen debe pesar como máximo 2 MB.');
        }
        $extension = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        $imagen = @getimagesize($archivo['tmp_name']);
        if (!$imagen || !isset($extension[$imagen[2]])) {
            throw new DomainException('La imagen debe ser JPG, PNG o WebP.');
        }
        $ruta = 'img/modelo/catalogo-' . bin2hex(random_bytes(12)) . '.' . $extension[$imagen[2]];
        if (!move_uploaded_file($archivo['tmp_name'], __DIR__ . '/../../public/' . $ruta)) {
            throw new DomainException('No se pudo guardar la imagen.');
        }
        return $ruta;
    }
}
