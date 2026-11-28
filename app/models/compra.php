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

        $consulta = $this->db->prepare('SELECT pm.idProveedor, pm.PrecioCompra, m.idModelo, m.NombreMaterial,
            m.NivelEducativo, m.Imagen, m.idCategoria
            FROM ProveedorModelo pm JOIN modelos m USING (idModelo)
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
                'precioCompra' => $modelo['PrecioCompra'],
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
                        FROM Compras";

        $consultaIdCompra = $this->db->prepare($sqlIdCompra);
        $consultaIdCompra->execute();

        $ultimo = $consultaIdCompra->fetchColumn();

        $numeroCompra = ($ultimo !== false && $ultimo !== null)
            ? ((int) $ultimo + 1)
            : 1;

        $idCompra = 'CO-' . str_pad($numeroCompra, 5, '0', STR_PAD_LEFT);


        //FECHA DE LA COMPRA
        $fechaCompra = date('Y-m-d H:i:s');


        //INSERTAR CABECERA DE LA COMPRA
        $sqlCompra = "INSERT INTO Compras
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
        $unidades = $pagoCotizado ? array_sum(array_column($productos, 'cantidad')) : 0;
        $unidadesRepartidas = $centavosRepartidos = 0;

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
            $precioCompra = filter_var($producto['precioCompra'] ?? null, FILTER_VALIDATE_FLOAT);


            // Validaciones
            if ($cantidad <= 0) {
                throw new Exception('La cantidad debe ser mayor a cero.');
            }

            $minimo = $desdeSolicitud ? 0 : 0.01;
            if ($precioCompra === false || !is_finite($precioCompra) || $precioCompra < $minimo || round($precioCompra, 2) !== $precioCompra) {
                throw new Exception('El precio de compra debe ser mayor a cero y tener como máximo dos decimales.');
            }


            
            // CALCULAR SUBTOTAL EN EL SERVIDOR
            $subtotal = $cantidad * $precioCompra;
            if ($pagoCotizado) {
                // La cotización es global. Repartir por unidad y conservar hasta el último céntimo.
                $unidadesRepartidas += $cantidad;
                $acumulado = (int)round($pagoCotizado['total'] * ($unidadesRepartidas / $unidades));
                $subtotal = ($acumulado - $centavosRepartidos) / 100;
                $precioCompra = round($subtotal / $cantidad, 2);
                $centavosRepartidos = $acumulado;
            }

            $totalCompra += $subtotal;
            if (($ficha['tipo'] ?? 'cuadro') === 'anuario') {
                $totalAnuarios += (int)round($subtotal * 100);
            }


            //GENERAR ID DEL DETALLE
            $sqlIdDetalle = "SELECT MAX(CAST(SUBSTRING(idDetalleCompra, 4) AS UNSIGNED)) AS ultimo
                             FROM DetalleCompra";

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
            $sqlDetalle = "INSERT INTO DetalleCompra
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

        $sqlTotal = "UPDATE Compras
                     SET TotalCompra = :TotalCompra, MontoPagadoInicial = :pagado,
                         MetodoPago = :metodo, MotivoSinAbono = :motivo
                     WHERE idCompra = :idCompra";

        $consultaTotal = $this->db->prepare($sqlTotal);

        $consultaTotal->execute([
            ':TotalCompra' => $pagoCotizado ? $pagoCotizado['total'] / 100 : $totalCompra,
            ':pagado' => $pagado,
            ':metodo' => $pagado > 0 ? $metodoPago : null,
            ':motivo' => !$pagoCotizado && $totalAnuarios > 0 && $abono === 0 ? trim($motivo) : null,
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
        sort($ids, SORT_NUMERIC);
        $solicitud = new SolicitudCatalogo($this->db);
        $proveedores = array_column($this->obtenerProveedores(), null, 'idProveedor');
        $consulta = $this->db->prepare('SELECT 1 FROM ComprasSolicitud WHERE idSolicitud = ? LIMIT 1');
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
                if ($error === '') {
                    $error = $problema;
                    if ($error === '' && $producto['Precio'] <= 0) {
                        $error = "Configura el costo de {$producto['NombreProducto']} antes de pagar.";
                    }
                }

                $grupos[$proveedor][$modelo] ??= [
                    'idModelo' => $modelo,
                    'nombre' => $producto['NombreProveedorProducto'] ?: $producto['NombreProducto'],
                    'imagen' => $producto['Imagen'],
                    'cantidad' => 0,
                    'precioCompra' => $producto['Precio'],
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
    public function pagarProveedorConsolidado(array $ids, string $lote, string $proveedor, string $revision, array $pago): array {
        require_once __DIR__ . '/solicitudCatalogo.php';
        $solicitudes = new SolicitudCatalogo($this->db);
        $ids = $lote !== '' ? $solicitudes->solicitudesPendientesDelLote($lote) : $ids;
        sort($ids, SORT_NUMERIC);
        if (!$ids || ($lote === '' && count($ids) < 2)) {
            throw new DomainException('Selecciona al menos dos contratos o vuelve a abrir el lote pendiente.');
        }

        $this->db->beginTransaction();
        try {
            $bloqueo = $this->db->prepare('SELECT Estado FROM SolicitudesCatalogo WHERE idSolicitud = ? FOR UPDATE');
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

            $total = $this->importeCotizado($pago['total'] ?? null);
            $pagado = $this->importeCotizado($pago['pagado'] ?? null);
            if ($pagado > $total) {
                throw new DomainException('El pago no puede superar el total cotizado.');
            }
            $metodo = $pago['metodo'] ?? '';
            $confirmado = ($pago['confirmado'] ?? '') === '1';
            if (!$confirmado || !in_array($metodo, ['yape', 'transferencia', 'efectivo'], true)) {
                throw new DomainException('Selecciona el método y confirma que realizaste el pago.');
            }
            $seguridad = $metodo === 'yape' ? ($pago['seguridad'] ?? '') : '';
            $compra = $this->registrarCompra($proveedor, 'Compra consolidada', $productos, $metodo,
                '', '', $confirmado, $seguridad, true, ['total' => $total, 'pagado' => $pagado]);

            if ($lote === '') {
                $lote = $compra;
                $vincular = $this->db->prepare('INSERT INTO ComprasSolicitud
                    (idSolicitud, idProveedor, idCompra, AvisoPendiente, idLote, Cantidades) VALUES (?, ?, ?, ?, ?, ?)');
                foreach ($pedido['reparto'] as $idProveedor => $reparto) {
                    $sePago = $idProveedor === $proveedor;
                    foreach ($reparto as $id => $cantidades) {
                        $vincular->execute([$id, $idProveedor, $sePago ? $compra : null, (int)!$sePago,
                            $lote, json_encode($cantidades, JSON_THROW_ON_ERROR)]);
                    }
                }
            } else {
                $vincular = $this->db->prepare('UPDATE ComprasSolicitud SET idCompra = ?, AvisoPendiente = 0
                    WHERE idLote = ? AND idProveedor = ? AND idCompra IS NULL');
                $vincular->execute([$compra, $lote, $proveedor]);
                if ($vincular->rowCount() !== count($pedido['reparto'][$proveedor])) {
                    throw new DomainException('El pedido cambió. Vuelve a abrir la compra consolidada.');
                }
            }

            $this->db->commit();
            return ['lote' => $lote, 'compra' => $compra, 'saldo' => $total - $pagado];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    private function importeCotizado($importe): int {
        if (!is_string($importe) || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $importe) || (float)$importe <= 0) {
            throw new DomainException('Ingresa un total y un pago mayores que S/ 0.00, con hasta dos decimales.');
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

    public function registrarSolicitud($id, $pagos) {
        if (!is_array($pagos)) {
            throw new DomainException('Revisa la solicitud y los pagos por proveedor.');
        }

        $id = (int)$id;
        $this->db->beginTransaction();
        try {
            $bloqueo = $this->db->prepare('SELECT Estado FROM SolicitudesCatalogo WHERE idSolicitud = ? FOR UPDATE');
            $bloqueo->execute([$id]);
            if ($bloqueo->fetchColumn() !== 'APROBADA') {
                throw new DomainException('Registra el pedido antes de pagar a los proveedores.');
            }

            $preparacion = $this->prepararSolicitudes([$id], true);
            if ($preparacion['error'] !== '') {
                throw new DomainException($preparacion['error']);
            }

            $vincular = $this->db->prepare('INSERT INTO ComprasSolicitud
                (idSolicitud, idProveedor, idCompra, AvisoPendiente, CodigoSeguridadYape)
                VALUES (?, ?, ?, 1, ?)');
            $descripcion = 'Solicitud COT-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT);

            foreach ($preparacion['grupos'] as $proveedor => $productos) {
                $pago = $pagos[$proveedor] ?? [];
                $total = 0;
                $anuarios = 0;
                foreach ($productos as $producto) {
                    $subtotal = (int)round($producto['precioCompra'] * 100) * $producto['cantidad'];
                    $total += $subtotal;
                    if ($producto['tipo'] === 'anuario') $anuarios += $subtotal;
                }

                if (!is_array($pago) || (string)$total !== ($pago['total'] ?? null)
                    || (string)$anuarios !== ($pago['totalAnuarios'] ?? null)) {
                    throw new DomainException('Los importes cambiaron. Revisa los precios antes de confirmar.');
                }
                if ($total > 9999999999) {
                    throw new DomainException('El total supera el máximo permitido por compra.');
                }

                $abono = $anuarios > 0 ? ($pago['abono'] ?? '') : '0';
                $abono = $abono === '' ? '0' : $abono;
                if (!is_string($abono) || !preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $abono)) {
                    throw new DomainException('Ingresa un abono válido para los anuarios.');
                }
                $pagado = $total - $anuarios + (int)round((float)$abono * 100);
                if ($pagado <= 0) {
                    throw new DomainException('Registra un pago mayor a S/ 0.00 para cada proveedor.');
                }
                $metodo = $pago['metodo'] ?? '';
                $confirmado = ($pago['confirmado'] ?? '') === '1';
                if (!$confirmado || !in_array($metodo, ['yape', 'transferencia'], true)) {
                    throw new DomainException('Confirma el pago por Yape o transferencia de cada proveedor.');
                }
                $seguridad = $metodo === 'yape' ? ($pago['seguridad'] ?? '') : '';
                $motivo = $pago['motivo'] ?? '';
                $compra = $this->registrarCompra($proveedor, $descripcion, $productos,
                    $metodo, $abono, $motivo, $confirmado, $seguridad, true);

                $vincular->execute([$id, $proveedor, $compra, $seguridad === '' ? null : $seguridad]);
            }

            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function obtenerCompras( $fechaDesde, $fechaHasta, $proveedor, $inicio, $porPagina){
        $sql = "SELECT 
                C.idCompra,
                DATE(C.FechaCompra) as Fecha,
                C.TotalCompra,
                C.MontoPagadoInicial,
                C.Observacion,
                C.Estado,
                P.RazonSocial,

            COALESCE((
                SELECT SUM(D.SubTotal)
                FROM DetalleCompra D
                WHERE D.idCompra = C.idCompra AND D.Estado = false), 0) AS TotalAnulado,

            COALESCE((
                SELECT SUM(D.SubTotal)
                FROM DetalleCompra D
                WHERE D.idCompra = C.idCompra AND D.Estado = true), 0) AS TotalVigente,

                (SELECT COUNT(*) FROM DetalleCompra D
                 WHERE D.idCompra = C.idCompra AND D.Estado = false) AS Cancelados
            FROM Compras C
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
                    FROM DetalleCompra D2
                    WHERE D2.idCompra = C.idCompra
                    AND D2.Estado = false
                ), 0) AS TotalAnulado,

                COALESCE((
                    SELECT SUM(D2.SubTotal)
                    FROM DetalleCompra D2
                    WHERE D2.idCompra = C.idCompra
                    AND D2.Estado = true
                ), 0) AS TotalVigente,
        
                    DC.idDetalleCompra,
                    DC.idModelo, DC.Cantidad, DC.PrecioCompra, DC.SubTotal, DC.Estado AS EstadoDetalle, 
                    COALESCE(DC.NombreCatalogo, M.NombreMaterial) AS NombreMaterial, M.Color, M.NivelEducativo, C.Observacion


            FROM Compras C
            INNER JOIN Proveedores P
                ON C.idProveedor = P.idProveedor
            INNER JOIN DetalleCompra DC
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
            FROM Compras C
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
