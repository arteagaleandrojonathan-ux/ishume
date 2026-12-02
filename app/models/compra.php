<?php

require_once __DIR__ . '/../config/conection.php';

class Compra{
    private PDO $db;

    public function __construct(){
        $conexion = new Database();
        $this->db = $conexion->getConnection();
    }

    public function obtenerProveedores(){
        $sql = "SELECT idProveedor, NombreProveedor, RazonSocial, Ruc, Telefono
        FROM proveedores
        WHERE Estado = True
        ORDER BY RazonSocial ASC";

        $consulta = $this->db->prepare($sql);

        $consulta ->execute();
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    // Combinar las fichas del proveedor con los modelos que se le asignaron en Configuración.
    public function catalogosProveedores($proveedores = null, $idProveedor = null) {
        $fichas = require __DIR__ . '/../config/catalogosProveedores.php';
        $catalogos = [];
        foreach ($proveedores ?? $this->obtenerProveedores() as $proveedor) {
            $id = $proveedor['idProveedor'];
            if ($idProveedor !== null && $id !== $idProveedor) continue;
            $catalogos[$id] = $fichas[$id] ?? ['categoria' => '', 'productos' => []];
            $catalogos[$id]['nombre'] = $proveedor['NombreProveedor'];
        }

        $consulta = $this->db->prepare('SELECT pm.idProveedor, m.idModelo, m.NombreMaterial,
            m.NivelEducativo, m.Imagen, m.idCategoria
            FROM proveedormodelo pm JOIN modelos m USING (idModelo)
            WHERE m.Estado = 1 AND (? IS NULL OR pm.idProveedor = ?)
            ORDER BY m.NombreMaterial, m.idModelo');
        $consulta->execute([$idProveedor, $idProveedor]);
        foreach ($consulta->fetchAll(PDO::FETCH_ASSOC) as $modelo) {
            $id = $modelo['idProveedor'];
            if (!isset($catalogos[$id])) continue;
            $catalogos[$id]['productos'][$modelo['idModelo']] = [
                'idModelo' => $modelo['idModelo'],
                'nombre' => $modelo['NombreMaterial'],
                'serie' => 'Modelo de inventario',
                'nivel' => $modelo['NivelEducativo'],
                'imagen' => $modelo['Imagen'] ?: 'img/sin-imagen.svg',
                'tipo' => $modelo['idCategoria'] === 'CAT-001' ? 'anuario' : 'cuadro',
            ];
        }
        return $catalogos;
    }

    public function registrarCompra($idProveedor, $observacion, $productos, $metodoPago = null, $abonoAnuarios = '', $motivo = '', $yapeVerificado = false, $codigoSeguridad = '', $desdeSolicitud = false, ?array $pagoCotizado = null){
        $transaccionPropia = !$this->db->inTransaction();
        try {

        if ($transaccionPropia) {
            $this->db->beginTransaction();
        }

        // VERIFICAR QUE EL PROVEEDOR EXISTA Y ESTÉ ACTIVO
        $sqlProveedor = "SELECT idProveedor
                         FROM proveedores
                         WHERE idProveedor = :idProveedor
                         AND Estado = true
                         FOR UPDATE";

        $consultaProveedor = $this->db->prepare($sqlProveedor);

        $consultaProveedor->execute([
            ':idProveedor' => $idProveedor
        ]);

        $proveedor = $consultaProveedor->fetch(PDO::FETCH_ASSOC);

        if (!$proveedor) {
            throw new Exception('El proveedor no existe o se encuentra inactivo.');
        }


        // GENERAR ID DE LA COMPRA
        $sqlIdCompra = "SELECT MAX(CAST(SUBSTRING(idCompra, 4) AS UNSIGNED)) AS ultimo
                        FROM compras";

        $consultaIdCompra = $this->db->prepare($sqlIdCompra);
        $consultaIdCompra->execute();

        $ultimo = $consultaIdCompra->fetchColumn();

        $numeroCompra = ($ultimo !== false && $ultimo !== null)
            ? ((int) $ultimo + 1)
            : 1;

        $idCompra = 'CO-' . str_pad($numeroCompra, 5, '0', STR_PAD_LEFT);


        //FECHA DE LA COMPRA
        $fechaCompra = (new DateTimeImmutable('now', new DateTimeZone('America/Lima')))->format('Y-m-d H:i:s');


        //INSERTAR CABECERA DE LA COMPRA
        $sqlCompra = "INSERT INTO compras
                      (idCompra, idProveedor, FechaCompra, TotalCompra, MetodoPago, Observacion, Estado)
                      VALUES
                      (:idCompra, :idProveedor, :FechaCompra, 0, :MetodoPago, :Observacion, true)";

        $consultaCompra = $this->db->prepare($sqlCompra);

        $consultaCompra->execute([
            ':idCompra' => $idCompra,
            ':idProveedor' => $idProveedor,
            ':FechaCompra' => $fechaCompra,
            ':MetodoPago' => $metodoPago,
            ':Observacion' => $observacion !== '' ? $observacion : null
        ]);


        $catalogos = $desdeSolicitud ? [] : $this->catalogosProveedores(null, $idProveedor);
        $productosProveedor = $catalogos[$idProveedor]['productos'] ?? [];

        //PREPARAR DETALLE
        $totalCompra = 0;
        $totalAnuarios = 0;
        $unidades = $unidadesRepartidas = $centavosRepartidos = ['cuadro' => 0, 'anuario' => 0];
        if ($pagoCotizado) {
            foreach ($productos as $producto) $unidades[$producto['tipo']] += $producto['cantidad'];
        }

        foreach ($productos as $producto) {

            $codigo = $producto['codigoCatalogo'] ?? '';
            $ficha = $desdeSolicitud ? $producto : (is_string($codigo) ? ($productosProveedor[$codigo] ?? null) : null);
            if (!$ficha) {
                throw new Exception('Selecciona un producto del catálogo del proveedor.');
            }

            $nombreCatalogo = $desdeSolicitud ? $ficha['nombre'] : $ficha['nombre'] . ' · ' . $ficha['serie'];
            if (isset($ficha['pagina'])) {
                $nombreCatalogo .= ' · Pág. ' . $ficha['pagina'];
            }
            $cantidad = filter_var($producto['cantidad'] ?? null, FILTER_VALIDATE_INT);
            if ($cantidad <= 0) {
                throw new Exception('La cantidad debe ser mayor a cero.');
            }

            $tipo = $ficha['tipo'] ?? 'cuadro';
            if ($pagoCotizado) {
                // Repartir el importe de cada tipo entre sus unidades y conservar los céntimos.
                $unidadesRepartidas[$tipo] += $cantidad;
                $acumulado = (int)round($pagoCotizado[$tipo] * ($unidadesRepartidas[$tipo] / $unidades[$tipo]));
                $subtotal = ($acumulado - $centavosRepartidos[$tipo]) / 100;
                $precioCompra = round($subtotal / $cantidad, 2);
                $centavosRepartidos[$tipo] = $acumulado;
            } else {
                $precioCompra = filter_var($producto['precioCompra'] ?? null, FILTER_VALIDATE_FLOAT);
                if ($precioCompra === false || !is_finite($precioCompra) || $precioCompra < 0.01 || round($precioCompra, 2) !== $precioCompra) {
                    throw new Exception('El precio de compra debe ser mayor a cero y tener como máximo dos decimales.');
                }
                $subtotal = $cantidad * $precioCompra;
            }

            $totalCompra += $subtotal;
            if ($tipo === 'anuario') {
                $totalAnuarios += (int)round($subtotal * 100);
            }


            //GENERAR ID DEL DETALLE
            $sqlIdDetalle = "SELECT MAX(CAST(SUBSTRING(idDetalleCompra, 4) AS UNSIGNED)) AS ultimo
                             FROM detallecompra";

            $consultaIdDetalle = $this->db->prepare($sqlIdDetalle);
            $consultaIdDetalle->execute();

            $ultimoDetalle = $consultaIdDetalle->fetchColumn();

            $numeroDetalle = ($ultimoDetalle !== false && $ultimoDetalle !== null)
                ? ((int) $ultimoDetalle + 1)
                : 1;

            $idDetalleCompra = 'DC-' . str_pad(
                $numeroDetalle,
                5,
                '0',
                STR_PAD_LEFT
            );


            // INSERTAR DETALLE
            $sqlDetalle = "INSERT INTO detallecompra
                           (idDetalleCompra, idCompra, idModelo, CodigoCatalogo, NombreCatalogo, Cantidad, PrecioCompra, SubTotal)
                           VALUES
                           (:idDetalleCompra, :idCompra, :idModelo, :CodigoCatalogo, :NombreCatalogo, :Cantidad, :PrecioCompra, :SubTotal)";

            $consultaDetalle = $this->db->prepare($sqlDetalle);

            $consultaDetalle->execute([
                ':idDetalleCompra' => $idDetalleCompra,
                ':idCompra' => $idCompra,
                ':idModelo' => $desdeSolicitud ? $producto['idModelo'] : ($ficha['idModelo'] ?? null),
                ':CodigoCatalogo' => $desdeSolicitud ? null : $codigo,
                ':NombreCatalogo' => $nombreCatalogo,
                ':Cantidad' => $cantidad,
                ':PrecioCompra' => $precioCompra,
                ':SubTotal' => $subtotal
            ]);


        }

        // ACTUALIZAR TOTAL DE LA COMPRA
        if (!$desdeSolicitud && $totalCompra <= 0) {
            throw new Exception('La compra debe tener al menos un producto con un importe válido.');
        }

        $abono = 0;
        if (!$pagoCotizado && $totalAnuarios > 0) {
            $abonoAnuarios = $abonoAnuarios === '' ? '0' : $abonoAnuarios;
            if (!is_string($abonoAnuarios) || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $abonoAnuarios)) {
                throw new Exception('Ingresa un abono válido para los anuarios. Puedes ingresar 0 e indicar el motivo.');
            }
            $abono = (int)round((float)$abonoAnuarios * 100);
            if ($abono > $totalAnuarios) {
                throw new Exception('El abono por anuarios no puede superar S/ ' . number_format($totalAnuarios / 100, 2) . '.');
            }
            if ($abono === 0 && (!is_string($motivo) || trim($motivo) === '' || mb_strlen(trim($motivo)) > 255)) {
                throw new Exception('Indica por qué los anuarios quedan sin abono.');
            }
        }

        $pagado = $pagoCotizado ? $pagoCotizado['pagado'] / 100
            : ((int)round($totalCompra * 100) - $totalAnuarios + $abono) / 100;
        if ($pagado > 0 && $metodoPago === 'yape') {
            if (!is_string($codigoSeguridad) || !preg_match('/^[0-9]{3}$/D', $codigoSeguridad)) {
                throw new Exception('Ingresa los 3 dígitos del código de seguridad del comprobante de Yape.');
            }
            if (!$yapeVerificado) {
                throw new Exception('Verifica el pago en Yape antes de guardar.');
            }
        }

        $sqlTotal = "UPDATE compras
                     SET TotalCompra = :TotalCompra, MontoPagadoInicial = :pagado,
                         MetodoPago = :metodo, MotivoSinAbono = :motivo
                     WHERE idCompra = :idCompra";

        $consultaTotal = $this->db->prepare($sqlTotal);

        $consultaTotal->execute([
            ':TotalCompra' => $pagoCotizado ? $pagoCotizado['total'] / 100 : $totalCompra,
            ':pagado' => $pagado,
            ':metodo' => $pagado > 0 ? $metodoPago : null,
            ':motivo' => $pagoCotizado ? $pagoCotizado['motivo'] : ($totalAnuarios > 0 && $abono === 0 ? trim($motivo) : null),
            ':idCompra' => $idCompra
        ]);


        // CONFIRMAR TODA LA OPERACIÓN
        if ($transaccionPropia) {
            $this->db->commit();
        }

        return $idCompra;
        } catch (Exception $e) {

            if ($transaccionPropia && $this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    // Agrupar por proveedor y sumar las unidades de un mismo modelo.
    public function prepararSolicitudes(array $ids, bool $bloquear = false, string $lote = ''): array {
        require_once __DIR__ . '/solicitudCatalogo.php';
        $solicitud = new SolicitudCatalogo($this->db);
        if ($lote === '' && !$bloquear) $ids = $solicitud->expandirPedidos($ids);
        sort($ids, SORT_NUMERIC);
        $proveedores = array_column($this->obtenerProveedores(), null, 'idProveedor');
        $consulta = $this->db->prepare('SELECT 1 FROM comprassolicitud WHERE idSolicitud = ? LIMIT 1');
        $grupos = $reparto = $erroresPedido = [];
        $error = '';

        foreach ($ids as $id) {
            if ($lote !== '') {
                $productos = $solicitud->productosReservados($lote, $id);
            } else {
                $venta = $solicitud->ventaPagada($id, $bloquear);
                if (!$venta) {
                    throw new DomainException('La solicitud ' . $id . ' necesita una venta vigente con al menos el 50 % pagado.');
                }
                $consulta->execute([$id]);
                if ($consulta->fetchColumn()) {
                    throw new DomainException('Una solicitud seleccionada ya tiene una compra o pertenece a un lote en curso.');
                }
                $productos = $solicitud->productosDeVenta($venta, $id);
            }
            if (!$productos) {
                throw new DomainException('Una de las ventas seleccionadas no tiene productos para pedir.');
            }

            foreach ($productos as $producto) {
                $modelo = $producto['idModelo'];
                $proveedor = $producto['idProveedor'] ?? '';
                $cantidad = (int)$producto['Cantidad'];
                $tipo = $producto['idCategoria'] === 'CAT-001' ? 'anuario' : 'cuadro';
                $problema = $this->problemaPedidoProveedor($producto, isset($proveedores[$proveedor]));
                if ($problema !== '') $erroresPedido[$proveedor] ??= $problema;
                if ($error === '') $error = $problema;

                $grupos[$proveedor][$modelo] ??= [
                    'idModelo' => $modelo,
                    'nombre' => $producto['NombreProveedorProducto'] ?: $producto['NombreProducto'],
                    'imagen' => $producto['Imagen'],
                    'cantidad' => 0,
                    'tipo' => $tipo,
                ];
                $grupos[$proveedor][$modelo]['cantidad'] += $cantidad;
                $reparto[$proveedor][$id][$modelo] = $cantidad;
            }
        }

        ksort($grupos);
        return ['grupos' => $grupos, 'reparto' => $reparto, 'error' => $error, 'erroresPedido' => $erroresPedido];
    }

    public function revisionProveedor(array $pedido, string $proveedor): string {
        return hash('sha256', serialize([$proveedor, $pedido['grupos'][$proveedor], $pedido['reparto'][$proveedor]]));
    }

    // Guardar una compra por proveedor y reservar las demás líneas del mismo lote.
    public function pagarProveedorPedido(array $ids, string $lote, string $proveedor, string $revision, array $pago, bool $normal = false): array {
        require_once __DIR__ . '/solicitudCatalogo.php';
        $solicitudes = new SolicitudCatalogo($this->db);
        $ids = $lote !== '' ? $solicitudes->solicitudesPendientesDelLote($lote) : $ids;
        sort($ids, SORT_NUMERIC);
        if (!$ids) throw new DomainException('Vuelve a abrir el pedido pendiente.');
        if ($lote === '') {
            $pedidos = $solicitudes->pedidosSinCompra();
            $raices = array_unique(array_map(fn($id) => $pedidos[$id][0] ?? $id, $ids));
            if ($normal ? count($raices) !== 1 : count($raices) < 2) {
                throw new DomainException($normal ? 'Selecciona un pedido para la compra normal.' : 'Selecciona al menos dos contratos distintos.');
            }
            $ids = $solicitudes->expandirPedidos($ids);
            sort($ids, SORT_NUMERIC);
        }

        $this->db->beginTransaction();
        try {
            $bloqueo = $this->db->prepare('SELECT Estado FROM solicitudescatalogo WHERE idSolicitud = ? FOR UPDATE');
            foreach ($ids as $id) {
                $bloqueo->execute([$id]);
                if ($bloqueo->fetchColumn() !== 'APROBADA') {
                    throw new DomainException('Revisa el estado de los pedidos antes de pagar.');
                }
            }

            $ids = $lote !== '' ? $solicitudes->solicitudesPendientesDelLote($lote) : $ids;
            $pedido = $this->prepararSolicitudes($ids, true, $lote);
            $productos = $pedido['grupos'][$proveedor] ?? [];
            if (!$productos || !hash_equals($this->revisionProveedor($pedido, $proveedor), $revision)) {
                throw new DomainException('Cambió el pedido o ya se registró el pago. Revisa el resumen.');
            }
            if (isset($pedido['erroresPedido'][$proveedor]) || ($lote === '' && $pedido['erroresPedido'])) {
                throw new DomainException($pedido['erroresPedido'][$proveedor] ?? reset($pedido['erroresPedido']));
            }

            $cotizacion = $this->calcularCotizacion($productos, $pago);
            $metodo = $pago['metodo'] ?? '';
            $confirmado = ($pago['confirmado'] ?? '') === '1';
            if (!$confirmado || !in_array($metodo, ['yape', 'transferencia', 'efectivo'], true)) {
                throw new DomainException('Selecciona el método y confirma que realizaste el pago.');
            }
            $seguridad = $metodo === 'yape' ? ($pago['seguridad'] ?? '') : '';
            $descripcion = $normal ? 'Compra de solicitud' : 'Compra consolidada';
            $compra = $this->registrarCompra($proveedor, $descripcion, $productos, $metodo,
                '', '', $confirmado, $seguridad, true, $cotizacion);

            if ($lote === '') {
                $lote = $compra;
                $vincular = $this->db->prepare('INSERT INTO comprassolicitud
                    (idSolicitud, idProveedor, idCompra, AvisoPendiente, idLote, Cantidades, CodigoSeguridadYape)
                    VALUES (?, ?, ?, ?, ?, ?, ?)');
                foreach ($pedido['reparto'] as $idProveedor => $reparto) {
                    $sePago = $idProveedor === $proveedor;
                    foreach ($reparto as $id => $cantidades) {
                        $vincular->execute([$id, $idProveedor, $sePago ? $compra : null, (int)!$sePago,
                            $lote, json_encode($cantidades, JSON_THROW_ON_ERROR), $sePago && $seguridad !== '' ? $seguridad : null]);
                    }
                }
            } else {
                $vincular = $this->db->prepare('UPDATE comprassolicitud SET idCompra = ?, AvisoPendiente = 0, CodigoSeguridadYape = ?
                    WHERE idLote = ? AND idProveedor = ? AND idCompra IS NULL');
                $vincular->execute([$compra, $seguridad ?: null, $lote, $proveedor]);
                if ($vincular->rowCount() !== count($pedido['reparto'][$proveedor])) {
                    throw new DomainException('El pedido cambió. Vuelve a abrir la compra consolidada.');
                }
            }

            $this->db->commit();
            return ['lote' => $lote, 'compra' => $compra, 'saldo' => $cotizacion['total'] - $cotizacion['pagado']];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    private function calcularCotizacion(array $productos, array $pago): array {
        $tipos = array_column($productos, 'tipo');
        $cuadros = in_array('cuadro', $tipos, true) ? $this->importeCotizado($pago['cuadros'] ?? null, 'el total de cuadros') : 0;
        $anuarios = in_array('anuario', $tipos, true) ? $this->importeCotizado($pago['anuarios'] ?? null, 'el total de anuarios') : 0;
        $abono = $anuarios ? $this->importeCotizado($pago['abono'] ?? null, 'el abono de anuarios', $cuadros > 0) : 0;
        $total = $cuadros + $anuarios;

        if ($total > 9999999999) throw new DomainException('El total supera el máximo permitido por compra.');
        if ($abono > $anuarios) throw new DomainException('El abono por anuarios no puede superar su total cotizado.');
        $motivo = null;
        if ($anuarios && $abono === 0) {
            $motivo = is_string($pago['motivo'] ?? null) ? trim($pago['motivo']) : '';
            if ($motivo === '' || mb_strlen($motivo) > 255) throw new DomainException('Indica por qué los anuarios quedan sin abono.');
        }
        return ['cuadro' => $cuadros, 'anuario' => $anuarios, 'total' => $total, 'pagado' => $cuadros + $abono, 'motivo' => $motivo];
    }

    private function importeCotizado($importe, string $nombre, bool $admiteCero = false): int {
        if (!is_string($importe) || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $importe) || (!$admiteCero && (float)$importe <= 0)) {
            throw new DomainException("Revisa $nombre. Usa un importe " . ($admiteCero ? 'desde cero' : 'mayor a cero') . ' con hasta dos decimales.');
        }
        return (int)round((float)$importe * 100);
    }

    public function problemaPedidoProveedor(array $producto, bool $proveedorActivo): string {
        $nombre = $producto['NombreProducto'];
        if (!$proveedorActivo) return "Falta un proveedor activo para {$nombre}.";
        if (!$producto['ModeloActivo']) return "El modelo {$nombre} está inactivo en inventario.";
        if (!$producto['NombreProveedorProducto']) return "Completa el nombre de catálogo de {$nombre}.";
        if ($producto['idCategoria'] === 'CAT-001' && $producto['idProveedor'] !== 'PRV-001') return 'Los anuarios deben pedirse a Líder Book.';
        return '';
    }

    public static function resumenPago(array $compra): array {
        $total = (float)$compra['TotalCompra'];
        if ($compra['Estado'] && (float)$compra['TotalAnulado'] > 0) {
            $total = min($total, (float)$compra['TotalVigente']);
        }
        $pagado = $compra['MontoPagadoInicial'] === null ? null
            : round((float)$compra['MontoPagadoInicial'] + (float)$compra['TotalAbonos'], 2);
        $saldo = $compra['Estado'] && $pagado !== null ? max(0.0, round($total - $pagado, 2)) : null;
        return compact('total', 'pagado', 'saldo');
    }

    public function obtenerAbonos(string $idCompra): array {
        $consulta = $this->db->prepare('SELECT FechaAbono, Monto, MetodoPago FROM abonoscompra
            WHERE idCompra = ? ORDER BY FechaAbono, idAbonoCompra');
        $consulta->execute([$idCompra]);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    public function registrarAbono(string $idCompra, string $clave, array $pago): bool {
        $monto = $pago['monto'] ?? '';
        if (!is_string($monto) || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $monto) || (float)$monto <= 0) {
            throw new DomainException('Ingresa un abono mayor que S/ 0.00, con hasta dos decimales.');
        }
        $metodo = $pago['metodo'] ?? '';
        if (!in_array($metodo, ['yape', 'transferencia', 'efectivo'], true) || ($pago['confirmado'] ?? '') !== '1') {
            throw new DomainException('Elige el método y confirma que realizaste el abono.');
        }
        $seguridad = $pago['seguridad'] ?? '';
        if ($metodo === 'yape' && (!is_string($seguridad) || !preg_match('/^[0-9]{3}$/D', $seguridad))) {
            throw new DomainException('Ingresa los tres dígitos del código de seguridad de Yape.');
        }

        $this->db->beginTransaction();
        try {
            // Dos abonos simultáneos deben leer el saldo uno después del otro.
            $bloqueo = $this->db->prepare('SELECT TotalCompra, MontoPagadoInicial, Estado FROM compras WHERE idCompra = ? FOR UPDATE');
            $bloqueo->execute([$idCompra]);
            $compra = $bloqueo->fetch(PDO::FETCH_ASSOC);
            if (!$compra || !$compra['Estado'] || $compra['MontoPagadoInicial'] === null) {
                throw new DomainException('La compra no está disponible para recibir abonos.');
            }

            $abonos = $this->db->prepare('SELECT COALESCE(SUM(Monto), 0) AS TotalAbonos,
                MAX(ClaveRegistro = ?) AS Repetido FROM abonoscompra WHERE idCompra = ?');
            $abonos->execute([$clave, $idCompra]);
            $pagos = $abonos->fetch(PDO::FETCH_ASSOC);
            if ($pagos['Repetido']) {
                $this->db->commit();
                return false;
            }

            $detalle = $this->db->prepare('SELECT COALESCE(SUM(CASE WHEN Estado = 1 THEN SubTotal END), 0) AS TotalVigente,
                COALESCE(SUM(CASE WHEN Estado = 0 THEN SubTotal END), 0) AS TotalAnulado FROM detallecompra WHERE idCompra = ?');
            $detalle->execute([$idCompra]);
            $resumen = self::resumenPago($compra + $pagos + $detalle->fetch(PDO::FETCH_ASSOC));
            if ($resumen['saldo'] <= 0) throw new DomainException('Esta compra ya está pagada.');
            if ((float)$monto > $resumen['saldo']) {
                throw new DomainException('El abono supera el saldo pendiente de S/ ' . number_format($resumen['saldo'], 2) . '.');
            }

            $fecha = new DateTimeImmutable('now', new DateTimeZone('America/Lima'));
            $guardar = $this->db->prepare('INSERT INTO abonoscompra (idCompra, FechaAbono, Monto, MetodoPago, ClaveRegistro)
                VALUES (?, ?, ?, ?, ?)');
            $guardar->execute([$idCompra, $fecha->format('Y-m-d H:i:s'), $monto, $metodo, $clave]);
            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function obtenerCompras( $fechaDesde, $fechaHasta, $proveedor, $inicio, $porPagina){
        $sql = "SELECT 
                C.idCompra,
                DATE(C.FechaCompra) as Fecha,
                C.TotalCompra,
                C.MontoPagadoInicial,
                COALESCE((SELECT SUM(Monto) FROM abonoscompra WHERE idCompra = C.idCompra), 0) AS TotalAbonos,
                C.Observacion,
                C.Estado,
                P.RazonSocial,

            COALESCE((
                SELECT SUM(D.SubTotal)
                FROM detallecompra D
                WHERE D.idCompra = C.idCompra AND D.Estado = false), 0) AS TotalAnulado,

            COALESCE((
                SELECT SUM(D.SubTotal)
                FROM detallecompra D
                WHERE D.idCompra = C.idCompra AND D.Estado = true), 0) AS TotalVigente,

                (SELECT COUNT(*) FROM detallecompra D
                 WHERE D.idCompra = C.idCompra AND D.Estado = false) AS Cancelados
            FROM compras C
            INNER JOIN proveedores P
            ON C.idProveedor = P.idProveedor
            WHERE 1 = 1";

        $parametros = [];

        if ($fechaDesde !== '') {
            $sql .= " AND C.FechaCompra >= :fechaDesde";
            $parametros[':fechaDesde'] = $fechaDesde . ' 00:00:00';
        }

        if ($fechaHasta !== '') {
            $sql .= " AND C.FechaCompra < DATE_ADD(:fechaHasta, INTERVAL 1 DAY)";
             $parametros[':fechaHasta'] = $fechaHasta;
        }

        if ($proveedor !== '') {
            $sql .= " AND C.idProveedor = :proveedor";
            $parametros[':proveedor'] = $proveedor;
        }

        $inicio = (int) $inicio;
        $porPagina = (int) $porPagina;

        $sql .= " ORDER BY C.FechaCompra DESC
              LIMIT $inicio, $porPagina";

        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }


    public function obtenerDetalleCompra($idCompra){
        $sql = " SELECT C.idCompra, 
                    C.FechaCompra,
                    C.TotalCompra,
                    C.MetodoPago,
                    C.MontoPagadoInicial, C.MotivoSinAbono, C.idProveedor,
                    C.Estado, 
                    P.RazonSocial, P.Telefono,
                COALESCE((
                    SELECT SUM(D2.SubTotal)
                    FROM detallecompra D2
                    WHERE D2.idCompra = C.idCompra
                    AND D2.Estado = false
                ), 0) AS TotalAnulado,

                COALESCE((
                    SELECT SUM(D2.SubTotal)
                    FROM detallecompra D2
                    WHERE D2.idCompra = C.idCompra
                    AND D2.Estado = true
                ), 0) AS TotalVigente,
        
                    DC.idDetalleCompra,
                    DC.idModelo, DC.Cantidad, DC.PrecioCompra, DC.SubTotal, DC.Estado AS EstadoDetalle, 
                    COALESCE(DC.NombreCatalogo, M.NombreMaterial) AS NombreMaterial, M.Color, M.NivelEducativo, C.Observacion


            FROM compras C
            INNER JOIN proveedores P
                ON C.idProveedor = P.idProveedor
            INNER JOIN detallecompra DC
                ON C.idCompra = DC.idCompra
            LEFT JOIN modelos M
                ON DC.idModelo = M.idModelo
            WHERE C.idCompra = :idCompra ORDER BY DC.idDetalleCompra ASC ";

        $consulta = $this->db->prepare($sql);
        $consulta->execute([
            ':idCompra' => $idCompra
        ]);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }




    public function contarCompras($fechaDesde, $fechaHasta, $proveedor){
        $sql = "SELECT COUNT(*)
            FROM compras C
            INNER JOIN proveedores P
            ON C.idProveedor = P.idProveedor
            WHERE 1 = 1";
            $parametros = [];

        if ($fechaDesde !== '') {
            $sql .= " AND C.FechaCompra >= :fechaDesde";
            $parametros[':fechaDesde'] = $fechaDesde . ' 00:00:00';
        }

        if ($fechaHasta !== '') {
            $sql .= " AND C.FechaCompra < DATE_ADD(:fechaHasta, INTERVAL 1 DAY)";
            $parametros[':fechaHasta'] = $fechaHasta;
        }

        if ($proveedor !== '') {
            $sql .= " AND C.idProveedor = :proveedor";
            $parametros[':proveedor'] = $proveedor;
        }

        $consulta = $this->db->prepare($sql);

        $consulta->execute($parametros);

        return $consulta->fetchColumn();

    }

}
