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

    public function registrarCompra($idProveedor, $observacion, $productos, $metodoPago = null, $abonoAnuarios = '', $motivo = '', $yapeVerificado = false, $codigoSeguridad = '', $desdeSolicitud = false){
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


        $catalogos = require __DIR__ . '/../config/catalogosProveedores.php';
        $productosProveedor = $catalogos[$idProveedor]['productos'] ?? [];

        //PREPARAR DETALLE
        $totalCompra = 0;
        $totalAnuarios = 0;


        foreach ($productos as $producto) {

            $codigo = $producto['codigoCatalogo'] ?? '';
            $ficha = $desdeSolicitud ? $producto : (is_string($codigo) ? ($productosProveedor[$codigo] ?? null) : null);
            if (!$ficha) {
                throw new Exception('Selecciona un producto del catálogo del proveedor.');
            }

            $nombreCatalogo = $desdeSolicitud ? null : $ficha['nombre'] . ' · ' . $ficha['serie'];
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
                ':idModelo' => $desdeSolicitud ? $producto['idModelo'] : null,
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
        if ($totalAnuarios > 0) {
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

        $pagado = ((int)round($totalCompra * 100) - $totalAnuarios + $abono) / 100;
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
            ':TotalCompra' => $totalCompra,
            ':pagado' => $pagado,
            ':metodo' => $pagado > 0 ? $metodoPago : null,
            ':motivo' => $totalAnuarios > 0 && $abono === 0 ? trim($motivo) : null,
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

    // Registrar juntas las compras de una solicitud. Si una falla, se revierten todas.
    public function registrarSolicitud($id, $pagos) {
        require_once __DIR__ . '/solicitudCatalogo.php';
        $this->db->beginTransaction();

        try {
            $bloqueo = $this->db->prepare('SELECT Estado FROM SolicitudesCatalogo WHERE idSolicitud = ? FOR UPDATE');
            $bloqueo->execute([$id]);
            if (!in_array($bloqueo->fetchColumn(), ['PENDIENTE', 'APROBADA'], true)) {
                throw new DomainException('Esta solicitud ya no está disponible para comprar.');
            }

            $consulta = $this->db->prepare('SELECT 1 FROM ComprasSolicitud WHERE idSolicitud = ? LIMIT 1');
            $consulta->execute([$id]);
            if ($consulta->fetchColumn()) {
                throw new DomainException('Las compras de esta solicitud ya fueron registradas.');
            }

            $solicitud = (new SolicitudCatalogo($this->db))->solicitudes($id)[$id] ?? null;
            if (!$solicitud) {
                throw new DomainException('La solicitud no tiene productos.');
            }

            $proveedores = array_column($this->obtenerProveedores(), null, 'idProveedor');
            $grupos = [];

            // Cantidades, proveedores y costos se consultan en la base antes de registrar.
            foreach ($solicitud['productos'] as $producto) {
                $modelo = $producto['idModelo'];
                $proveedor = $producto['idProveedor'];
                if (!is_string($proveedor) || !isset($proveedores[$proveedor])) {
                    throw new DomainException('Falta un proveedor activo para ' . $producto['NombreProducto'] . '.');
                }
                if (!$producto['ModeloActivo']) {
                    throw new DomainException('El modelo ' . $producto['NombreProducto'] . ' está inactivo en inventario.');
                }
                $tipo = $producto['idCategoria'] === 'CAT-001' ? 'anuario' : 'cuadro';
                if ($tipo === 'anuario' && $proveedor !== 'PRV-001') {
                    throw new DomainException('Los anuarios deben comprarse a Líder Book.');
                }
                $grupos[$proveedor][] = [
                    'idModelo' => $modelo,
                    'nombre' => $producto['NombreProducto'],
                    'cantidad' => $producto['Cantidad'],
                    'precioCompra' => $producto['Precio'],
                    'tipo' => $tipo
                ];
            }

            ksort($grupos);
            $vincular = $this->db->prepare('INSERT INTO ComprasSolicitud (idSolicitud, idProveedor, idCompra) VALUES (?, ?, ?)');
            $mensajes = [];
            $codigo = 'COT-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT);

            foreach ($grupos as $proveedor => $productos) {
                $pago = $pagos[$proveedor] ?? [];
                $total = 0;
                $anuarios = 0;
                foreach ($productos as $producto) {
                    $subtotal = (int)round($producto['precioCompra'] * 100) * $producto['cantidad'];
                    $total += $subtotal;
                    if ($producto['tipo'] === 'anuario') $anuarios += $subtotal;
                }

                if ((string)$total !== ($pago['total'] ?? null) || (string)$anuarios !== ($pago['totalAnuarios'] ?? null)) {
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
                $metodo = $pagado > 0 ? ($pago['metodo'] ?? '') : null;
                $confirmado = ($pago['confirmado'] ?? '') === '1';
                if ($pagado > 0 && (!$confirmado || !in_array($metodo, ['yape', 'transferencia'], true))) {
                    throw new DomainException('Confirma el pago por Yape o transferencia de cada proveedor.');
                }
                $seguridad = $metodo === 'yape' ? ($pago['seguridad'] ?? '') : '';
                $motivo = $pago['motivo'] ?? '';

                $compra = $this->registrarCompra($proveedor, 'Solicitud ' . $codigo, $productos,
                    $metodo, $abono, $motivo, $confirmado, $seguridad, true);
                $vincular->execute([$id, $proveedor, $compra]);

                $mensajes[] = [
                    'compra' => $compra,
                    'proveedor' => $proveedores[$proveedor],
                    'productos' => $productos,
                    'total' => $total,
                    'pagado' => $pagado,
                    'metodo' => $metodo,
                    'seguridad' => $seguridad,
                    'motivo' => $anuarios > 0 && (float)$abono === 0.0 ? trim($motivo) : ''
                ];
            }

            $this->db->prepare("UPDATE SolicitudesCatalogo SET Estado = 'APROBADA' WHERE idSolicitud = ?")->execute([$id]);
            $this->db->commit();
            return $mensajes;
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
