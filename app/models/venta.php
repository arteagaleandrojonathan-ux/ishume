<?php
require_once __DIR__ . "/../config/conection.php";
require_once __DIR__ . "/preciosVenta.php";
class Venta{
    private PDO $db;

    public function __construct() {
        $conexion = new Database();
        $this->db = $conexion->getConnection();
    }

    //Obtener todos los modelos de la base de datos que esten activos
    public function obtenerProductosActivos() {
    

        $sql = " SELECT modelos.idModelo, modelos.NombreMaterial, modelos.idCategoria,
            categorias.NombreCategoria, TipoMarco.NombreMarco, modelos.Precio, 
            modelos.NivelEducativo, modelos.Imagen
            FROM modelos 
            INNER JOIN categorias 
                ON modelos.idCategoria = categorias.idCategoria 
            INNER JOIN TipoMarco 
                ON modelos.idTipoMarco = TipoMarco.idTipoMarco 
            WHERE modelos.Estado =  1 
            ORDER BY modelos.NombreMaterial ASC";

            $consulta = $this->db->prepare($sql);
            $consulta->execute();
            return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    
    // Recuperar las cantidades del pedido para iniciar la venta del contrato.
    public function cantidadesDelPedido($idContrato) {
        $consulta = $this->db->prepare('SELECT d.idModelo, d.Cantidad
            FROM ContratoSolicitud sc JOIN DetalleSolicitudCatalogo d USING (idSolicitud)
            WHERE sc.idContrato = ?');
        $consulta->execute([$idContrato]);
        return $consulta->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    // Obtener todas las ventas registradas
    public function obtenerVentas(string $colegio = '') {

    $sql = "SELECT
                v.idVenta,
                v.idContrato,
                c.idColegio,
                v.CantidadPedidos,
                v.PrecioTotal,
                v.Estado,
                c.FechaContrato,
                c.FechaEvento,
                c.Evento,
                COALESCE(col.NombreColegio, 'Evento particular') AS NombreColegio,
                CONVERT(col.NombreColegio USING utf8mb4) COLLATE utf8mb4_general_ci LIKE ? ESCAPE '!' AS CoincideColegio,
                cli.Nombre,
                cli.Apellidos
            FROM Ventas v
            INNER JOIN Contratos c
                ON v.idContrato = c.idContrato
            INNER JOIN Cliente cli
                ON c.idCliente = cli.idCliente
            LEFT JOIN Colegios col
                ON c.idColegio = col.idColegio
            ORDER BY CASE v.Estado
                WHEN 'FINALIZADA' THEN 1
                WHEN 'PENDIENTE' THEN 2
                ELSE 3
            END, c.FechaContrato DESC";

        $consulta = $this->db->prepare($sql);
        $busqueda = strtr($colegio, ['!' => '!!', '%' => '!%', '_' => '!_']);
        $consulta->execute(['%' . $busqueda . '%']);

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    public function beneficiosVenta(string $idContrato): array {
        return (new PreciosVenta($this->db))->beneficios($idContrato);
    }

    public function cotizarVenta(string $idContrato, array $productos, bool $aplicarDescuento): array {
        return (new PreciosVenta($this->db))->calcular($idContrato, $productos, $aplicarDescuento);
    }

    // El alumno se suma a la venta vigente y genera un pedido nuevo de una unidad.
    public function agregarAlumno(string $idVenta, string $idModelo, string $nombre, string $clave): int {
        $this->db->beginTransaction();
        try {
            $consulta = $this->db->prepare("SELECT v.idContrato, c.GradoSeccion, co.NombreColegio,
                    cl.Nombre, cl.Apellidos, cl.Telefono
                FROM Ventas v JOIN Contratos c USING (idContrato) JOIN Colegios co USING (idColegio)
                JOIN Cliente cl USING (idCliente)
                WHERE v.idVenta = ? AND v.Estado <> 'ANULADA' AND c.Estado <> 'CANCELADO'
                    AND co.TipoEntidad = 'COLEGIO' FOR UPDATE");
            $consulta->execute([$idVenta]);
            $venta = $consulta->fetch(PDO::FETCH_ASSOC);
            if (!$venta) throw new DomainException('Selecciona una venta de colegio vigente.');

            $guardado = $this->db->prepare('SELECT a.idSolicitud FROM VentaAlumnoAdicional a
                JOIN DetalleVenta d USING (idDetalleVenta) WHERE a.Clave = ? AND d.idVenta = ?');
            $guardado->execute([$clave, $idVenta]);
            $idSolicitud = $guardado->fetchColumn();
            if ($idSolicitud) {
                $this->db->commit();
                return (int)$idSolicitud;
            }

            $consulta = $this->db->prepare("SELECT NombreMaterial, Precio FROM modelos
                WHERE idModelo = ? AND idCategoria = 'CAT-002' AND Estado = 1 AND Precio >= 0");
            $consulta->execute([$idModelo]);
            $modelo = $consulta->fetch(PDO::FETCH_ASSOC);
            if (!$modelo) throw new DomainException('Elige un modelo de cuadro disponible.');

            $consulta = $this->db->prepare("INSERT INTO SolicitudesCatalogo
                (Nombre, Apellidos, Telefono, Colegio, GradoSeccion, Estado, RelacionAlumnos)
                VALUES (?, ?, ?, ?, ?, 'APROBADA', ?)");
            $consulta->execute([$venta['Nombre'], $venta['Apellidos'], $venta['Telefono'], $venta['NombreColegio'],
                $venta['GradoSeccion'], json_encode([$idModelo => [$nombre]], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
            $idSolicitud = (int)$this->db->lastInsertId();
            $this->db->prepare('INSERT INTO DetalleSolicitudCatalogo (idSolicitud, idModelo, NombreProducto, Cantidad)
                VALUES (?, ?, ?, 1)')->execute([$idSolicitud, $idModelo, $modelo['NombreMaterial']]);

            $idDetalle = 'DV-' . str_pad($this->ultimoNumeroDetalle() + 1, 5, '0', STR_PAD_LEFT);
            $this->db->prepare('INSERT INTO DetalleVenta (idDetalleVenta, idVenta, idModelo, Cantidad, PrecioUnitario, SubTotal)
                VALUES (?, ?, ?, 1, ?, ?)')->execute([$idDetalle, $idVenta, $idModelo, $modelo['Precio'], $modelo['Precio']]);
            $this->db->prepare('INSERT INTO VentaAlumnoAdicional (idDetalleVenta, idSolicitud, Clave) VALUES (?, ?, ?)')
                ->execute([$idDetalle, $idSolicitud, $clave]);

            $this->db->prepare("UPDATE Ventas SET PrecioTotal = PrecioTotal + ?, CantidadPedidos = CantidadPedidos + 1,
                Estado = CASE WHEN ? > 0 THEN 'PENDIENTE' ELSE Estado END WHERE idVenta = ?")
                ->execute([$modelo['Precio'], $modelo['Precio'], $idVenta]);
            $this->db->commit();
            return $idSolicitud;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    private function ultimoNumeroDetalle(): int {
        return (int)$this->db->query("SELECT MAX(CAST(SUBSTRING(idDetalleVenta, 4) AS UNSIGNED))
            FROM DetalleVenta WHERE idDetalleVenta LIKE 'DV-%'")->fetchColumn();
    }

    // Registrar una venta y sus detalles.
    public function registrarVenta($idContrato, $productos, $pagos, bool $aplicarDescuento = false, ?string $revision = null) {

        try {

            $this->db->beginTransaction();

            // 1. Verificar que el contrato exista
            $sqlContrato = "SELECT idContrato, idColegio, Estado
                            FROM Contratos
                            WHERE idContrato = :idContrato
                            LIMIT 1 FOR UPDATE";

            $consultaContrato = $this->db->prepare($sqlContrato);
            $consultaContrato->execute([
                ':idContrato' => $idContrato
            ]);
            $contrato = $consultaContrato->fetch(PDO::FETCH_ASSOC);


            if (!$contrato) {
                throw new Exception("El contrato indicado no existe.");
            }
            if ($contrato['idColegio'] === null) {
                throw new Exception('El precio del evento se registra en el contrato.');
            }
            if ($contrato['Estado'] === 'CANCELADO') {
                throw new Exception("No se puede registrar una venta para un contrato cancelado.");
            }

            // 2. Verificar que el contrato no tenga una venta registrada
            $sqlExiste = "SELECT idVenta
                          FROM Ventas
                          WHERE idContrato = :idContrato
                          LIMIT 1";

            $consultaExiste = $this->db->prepare($sqlExiste);
            $consultaExiste->execute([
                ':idContrato' => $idContrato
            ]);

            if ($consultaExiste->fetch(PDO::FETCH_ASSOC)) {
                throw new Exception("Este contrato ya tiene una venta registrada.");
            }

            // 3. Validar que existan productos
            if (!is_array($productos) || empty($productos)) {
                throw new Exception("Agrega al menos un producto.");
            }

            // Validar que existan pagos
            if (!is_array($pagos) || empty($pagos)) {
                throw new Exception("Agrega al menos un pago.");
            }

            $totalPagado = 0;
            $metodosPago = array_column($this->obtenerMetodosPago(), null, 'idMetodoPago');

            foreach ($pagos as $pago) {

                $idMetodoPago = trim($pago['idMetodoPago'] ?? '');
                $monto = $pago['monto'] ?? null;

                if ($idMetodoPago === '' || !is_numeric($monto) || !is_finite((float)$monto) ||(float)$monto <= 0) {
                    throw new Exception("Los datos de uno de los pagos no son válidos.");
                }

                $this->validarMetodoPago(
                    $metodosPago[$idMetodoPago] ?? null,
                    $pago['codigoSeguridad'] ?? '',
                    ($pago['abonoVerificado'] ?? false) === true
                );

                $totalPagado += (int)round((float)$monto * 100);
            }

            $calculo = $this->cotizarVenta($idContrato, $productos, $aplicarDescuento);
            if ($revision !== null && !hash_equals($calculo['revision'], $revision)) {
                throw new DomainException('Cambiaron los precios o beneficios. Revisa el total actualizado antes de cobrar.');
            }

            $totalVenta = $calculo['total'];
            if ($totalPagado > $totalVenta) {
                throw new DomainException('La suma de los pagos no puede superar el total de la venta.');
            }

            // El adelanto se calcula sobre el total con sus beneficios.
            $montoMinimo = intdiv($totalVenta + 1, 2);
            if ($totalPagado < $montoMinimo) {
                throw new DomainException('El pago inicial debe ser como mínimo del 50 % de la venta. Registra al menos S/ '
                    . number_format($montoMinimo / 100, 2, '.', '') . '.');
            }

            // 5. Generar el siguiente código de venta
            $sqlUltimaVenta = "SELECT MAX(CAST(SUBSTRING(idVenta, 4) AS UNSIGNED))
                               AS ultimo
                               FROM Ventas
                               WHERE idVenta LIKE 'VT-%'";

            $consultaUltimaVenta = $this->db->query($sqlUltimaVenta);
            $ultimoNumeroVenta = (int) $consultaUltimaVenta->fetchColumn();

            $idVenta = 'VT-' . str_pad(
                $ultimoNumeroVenta + 1,
                5,
                '0',
                STR_PAD_LEFT
            );

            // 6. Registrar la venta principal
            $sqlVenta = "INSERT INTO Ventas (idVenta,idContrato, CantidadPedidos,FechaEntrega,
                            FechaLimitePago,PrecioTotal,Estado) 
                        VALUES (:idVenta,:idContrato,:cantidadPedidos,NULL,NULL,:precioTotal,'PENDIENTE')";

            $consultaVenta = $this->db->prepare($sqlVenta);

            $consultaVenta->execute([
                ':idVenta' => $idVenta,
                ':idContrato' => $idContrato,
                ':cantidadPedidos' => $calculo['cantidad'],
                ':precioTotal' => $totalVenta / 100
            ]);

            // 7. Preparar el registro de los detalles
            $ultimoNumeroDetalle = $this->ultimoNumeroDetalle();

            $sqlDetalle = "INSERT INTO DetalleVenta
                (idDetalleVenta, idVenta, idModelo, idDescuento, idPromocion, Cantidad, PrecioUnitario, Descuento, SubTotal)
                VALUES (:idDetalleVenta, :idVenta, :idModelo, :idDescuento, :idPromocion, :cantidad, :precioUnitario, :descuento, :subtotal)";

            $consultaDetalle = $this->db->prepare($sqlDetalle);

            // 8. Registrar cada producto de la venta
            foreach ($calculo['detalles'] as $detalle) {

                $ultimoNumeroDetalle++;

                $idDetalleVenta = 'DV-' . str_pad(
                    $ultimoNumeroDetalle,
                    5,
                    '0',
                    STR_PAD_LEFT
                );

                $consultaDetalle->execute([
                    ':idDetalleVenta' => $idDetalleVenta,
                    ':idVenta' => $idVenta,
                    ':idModelo' => $detalle['idModelo'],
                    ':cantidad' => $detalle['cantidad'],
                    ':precioUnitario' => $detalle['precioUnitario'] / 100,
                    ':idPromocion' => $detalle['idPromocion'],
                    ':idDescuento' => $detalle['idDescuento'],
                    ':descuento' => $detalle['descuento'] / 100,
                    ':subtotal' => $detalle['subtotal'] / 100
                ]);
            }

            // 9. Registrar los pagos
            $sqlUltimoPago = "SELECT MAX(CAST(SUBSTRING(idPago, 5) AS UNSIGNED))
                  FROM Pago
                  WHERE idPago LIKE 'PAG-%'";

            $ultimoNumeroPago = (int) $this->db->query($sqlUltimoPago)->fetchColumn();

            // Preparar inserción
            $sqlPago = "INSERT INTO Pago (idPago,idContrato,idMetodoPago,Monto,FechaPago,
                CodigoSeguridadYape, Observacion, Estado)
            VALUES
                (:idPago,:idContrato,:idMetodoPago,:monto,NOW(),:codigoSeguridad,:observacion,1)";

            $consultaPago = $this->db->prepare($sqlPago);

            foreach ($pagos as $pago) {

                $idMetodoPago = trim($pago['idMetodoPago']);
                $monto = round((float)$pago['monto'], 2);

                $codigoSeguridad = $metodosPago[$idMetodoPago]['RequiereCodigo'] ? $pago['codigoSeguridad'] : null;
                $observacion = trim($pago['observacion'] ?? '');

                $ultimoNumeroPago++;

                $idPago = 'PAG-' . str_pad(
                    $ultimoNumeroPago,
                    4,
                    '0',
                    STR_PAD_LEFT
                );

                $consultaPago->execute([
                    ':idPago' => $idPago,
                    ':idContrato' => $idContrato,
                    ':idMetodoPago' => $idMetodoPago,
                    ':monto' => $monto,
                    ':codigoSeguridad' => $codigoSeguridad,
                    ':observacion' => $observacion !== '' ? $observacion : null
                ]);
            }

            // 10. Cambiar el estado del contrato a FINALIZADO
            $sqlContratoEstado = "UPDATE Contratos
                                SET Estado = 'FINALIZADO'
                                WHERE idContrato = :idContrato
                                AND Estado <> 'CANCELADO'";

            $consultaContratoEstado = $this->db->prepare($sqlContratoEstado);

            $consultaContratoEstado->execute([
                ':idContrato' => $idContrato
            ]);

            // 11. Confirmar todos los registros

            $this->db->commit();

            return $idVenta;

        } catch (Throwable $e) {

            // Si algo falla, deshacer todos los cambios
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw new Exception($e->getMessage());
        }
    }

    // Obtener los datos principales de una venta
    public function obtenerVentaPorId($idVenta) {

        $sql = "SELECT
                v.idVenta,
                v.idContrato,
                v.CantidadPedidos,
                v.FechaEntrega,
                v.FechaLimitePago,
                a.Motivo AS MotivoAnulacion,
                a.FechaAnulacion,
                v.PrecioTotal,
                v.Estado AS EstadoVenta,
                col.TipoEntidad,
                EXISTS (SELECT 1 FROM VentaAlumnoAdicional a JOIN DetalleVenta d USING (idDetalleVenta)
                    WHERE d.idVenta = v.idVenta) OR s.RelacionAlumnos IS NOT NULL AS TieneRelacionAlumnos,
                CASE WHEN s.Estado = 'APROBADA' AND (
                    NOT EXISTS (SELECT 1 FROM ComprasSolicitud cs WHERE cs.idSolicitud = s.idSolicitud)
                    OR EXISTS (SELECT 1 FROM ComprasSolicitud cs WHERE cs.idSolicitud = s.idSolicitud AND cs.AvisoPendiente = 1)
                ) THEN s.idSolicitud END AS SolicitudPorPedir,

                c.Evento,
                c.Servicio,
                c.Direccion,
                c.FechaContrato,
                c.FechaEvento,
                c.Condiciones,
                c.Estado AS EstadoContrato,

                COALESCE(col.NombreColegio, 'Evento particular') AS NombreColegio,

                cli.Nombre,
                cli.Apellidos,
                cli.Telefono,
                cli.Correo,
                cli.TipoDOI,
                cli.NumDOI

            FROM Ventas v

            INNER JOIN Contratos c
                ON v.idContrato = c.idContrato

            INNER JOIN Cliente cli
                ON c.idCliente = cli.idCliente

            LEFT JOIN Colegios col
                ON c.idColegio = col.idColegio

            LEFT JOIN AnularVentas a ON a.idVenta = v.idVenta
            LEFT JOIN ContratoSolicitud sc ON sc.idContrato = v.idContrato
            LEFT JOIN SolicitudesCatalogo s ON s.idSolicitud = sc.idSolicitud

            WHERE v.idVenta = :idVenta
            LIMIT 1";

        $consulta = $this->db->prepare($sql);

        $consulta->execute([
            ':idVenta' => $idVenta
        ]);

        return $consulta->fetch(PDO::FETCH_ASSOC);
    }


    // Obtener los productos registrados en una venta
    public function obtenerDetallesVenta($idVenta) {

        $sql = "SELECT
                dv.idDetalleVenta,
                dv.idModelo,
                m.NombreMaterial,
                m.Imagen,
                dv.Cantidad,
                dv.PrecioUnitario,
                dv.Descuento,
                dv.SubTotal,
                dv.idDescuento,
                dv.idPromocion,
                COALESCE(pr.NombrePromo, de.Nombre) AS NombreBeneficio,
                a.idSolicitud AS SolicitudAdicional

            FROM DetalleVenta dv
            INNER JOIN modelos m ON dv.idModelo = m.idModelo
            LEFT JOIN Promociones pr USING (idPromocion)
            LEFT JOIN Descuentos de USING (idDescuento)
            LEFT JOIN VentaAlumnoAdicional a USING (idDetalleVenta)

            WHERE dv.idVenta = :idVenta

            ORDER BY m.NombreMaterial ASC, dv.idDetalleVenta ASC";

        $consulta = $this->db->prepare($sql);

        $consulta->execute([
            ':idVenta' => $idVenta
        ]);

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

     // Obtener los pagos realizados en una venta
    public function obtenerPagosVenta($idVenta) {

        $sql = "SELECT
                p.idPago,
                mp.NombreMetodo,
                p.Monto,
                p.FechaPago,
                p.NumOperacion,
                p.CodigoSeguridadYape,
                p.Observacion

            FROM Pago p

            INNER JOIN MetodoPago mp
                ON p.idMetodoPago = mp.idMetodoPago

            INNER JOIN Ventas v
                ON p.idContrato = v.idContrato

            WHERE v.idVenta = :idVenta
            AND p.Estado = 1

            ORDER BY p.FechaPago ASC";

        $consulta = $this->db->prepare($sql);

        $consulta->execute([
            ':idVenta' => $idVenta
        ]);

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Métodos disponibles para el pago inicial y los abonos del cliente.
    public function obtenerMetodosPago() {
        $sql = "SELECT idMetodoPago, NombreMetodo, LOWER(NombreMetodo) = 'yape' AS RequiereCodigo,
                    LOWER(NombreMetodo) IN ('transferencia', 'transferencia bancaria') AS EsTransferencia
                FROM MetodoPago
                WHERE Estado = 1 AND LOWER(NombreMetodo) IN ('yape', 'efectivo', 'transferencia', 'transferencia bancaria')
                ORDER BY NombreMetodo ASC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    private function validarMetodoPago(?array $metodo, mixed $codigoSeguridad, bool $abonoVerificado): void {
        if (!$metodo) {
            throw new Exception('Selecciona un método de pago disponible.');
        }
        if ($metodo['RequiereCodigo'] && (!is_string($codigoSeguridad) || !preg_match('/^[0-9]{3}$/D', $codigoSeguridad))) {
            throw new Exception('Ingresa los 3 dígitos del código de seguridad de Yape.');
        }
        if ($metodo['EsTransferencia'] && !$abonoVerificado) {
            throw new Exception('Confirma que el abono figura en la cuenta bancaria receptora.');
        }
    }


    // Actualizar las fechas de una venta
    public function actualizarFechasVenta($idVenta, $fechaEntrega, $fechaLimitePago) {

        $sql = "UPDATE Ventas
                SET FechaEntrega = :fechaEntrega,
                    FechaLimitePago = :fechaLimitePago
                WHERE idVenta = :idVenta AND Estado <> 'ANULADA'";

        $consulta = $this->db->prepare($sql);
        $consulta->execute([
            ':fechaEntrega' => $fechaEntrega,
            ':fechaLimitePago' => $fechaLimitePago,
            ':idVenta' => $idVenta,
        ]);
        return $consulta->rowCount() > 0;
    }

    //para los registros de pago
    
    // Registrar un pago adicional en una venta existente
    public function registrarPagoAdicional($idVenta, $idMetodoPago, $monto, $codigoSeguridad, $observacion, bool $abonoVerificado) {

        try {

            // Iniciar una transacción
            $this->db->beginTransaction();

            // 1. Buscar la venta y bloquear su registro durante la operación
            $sqlVenta = "SELECT
                        idVenta,
                        idContrato,
                        PrecioTotal,
                        Estado
                     FROM Ventas
                     WHERE idVenta = :idVenta
                     LIMIT 1
                     FOR UPDATE";

            $consultaVenta = $this->db->prepare($sqlVenta);

            $consultaVenta->execute([
                ':idVenta' => $idVenta
            ]);

            $venta = $consultaVenta->fetch(PDO::FETCH_ASSOC);

            if (!$venta) {
                throw new Exception("La venta no existe.");
            }

            // 2. Comprobar que la venta no esté anulada
            if (strtoupper(trim($venta['Estado'])) === 'ANULADA') {
                throw new Exception("No se pueden registrar pagos en una venta anulada.");
            }   

            // 3. Validar el monto recibido
            if (!is_numeric($monto) || !is_finite((float)$monto) || (float)$monto < 0.01) {
                throw new Exception("El monto del pago no es válido.");
            }

            $monto = round((float) $monto, 2);

            // 4. Obtener el total pagado anteriormente
            $sqlPagado = "SELECT COALESCE(SUM(Monto), 0)
                      FROM Pago
                      WHERE idContrato = :idContrato
                      AND Estado = 1";

            $consultaPagado = $this->db->prepare($sqlPagado);

            $consultaPagado->execute([
                ':idContrato' => $venta['idContrato']
            ]);

            $totalPagado = round((float) $consultaPagado->fetchColumn(), 2);

            // 5. Calcular cuánto falta pagar
            $totalVenta = round((float) $venta['PrecioTotal'], 2);

            $saldoPendiente = round($totalVenta - $totalPagado, 2);

            if ($saldoPendiente <= 0) {
                throw new Exception("Esta venta ya está completamente pagada.");
            }

            // 6. Comprobar que el nuevo pago no supere el saldo pendiente
            if ($monto > $saldoPendiente) {
                throw new Exception( "El pago supera el saldo pendiente. Solo falta pagar S/ " .number_format($saldoPendiente, 2, '.', ''));
            }

            $metodosPago = array_column($this->obtenerMetodosPago(), null, 'idMetodoPago');
            $metodo = $metodosPago[$idMetodoPago] ?? null;
            $this->validarMetodoPago($metodo, $codigoSeguridad, $abonoVerificado);
            if (mb_strlen($observacion) > 500) {
                throw new Exception('La observación admite hasta 500 caracteres.');
            }

            // 9. Generar el siguiente código de pago
            $sqlUltimoPago = "SELECT MAX(CAST(SUBSTRING(idPago, 5) AS UNSIGNED))
                          FROM Pago
                          WHERE idPago LIKE 'PAG-%'";

            $ultimoNumeroPago = (int) $this->db->query($sqlUltimoPago)->fetchColumn();

            $idPago = 'PAG-' . str_pad($ultimoNumeroPago + 1,4, '0', STR_PAD_LEFT);

            // 10. Registrar el nuevo pago
            $sqlPago = "INSERT INTO Pago (idPago, idContrato,idMetodoPago,Monto,FechaPago,
                                        CodigoSeguridadYape,Observacion,Estado)
                    VALUES (:idPago,:idContrato,:idMetodoPago,:monto,NOW(),:codigoSeguridad,:observacion,1)";

            $consultaPago = $this->db->prepare($sqlPago);

            $consultaPago->execute([
                ':idPago' => $idPago,
                ':idContrato' => $venta['idContrato'],
                ':idMetodoPago' => $idMetodoPago,
                ':monto' => $monto,
                ':codigoSeguridad' => $metodo['RequiereCodigo'] ? $codigoSeguridad : null,
                ':observacion' => trim($observacion ?? '') !== ''
                    ? trim($observacion)
                    : null
            ]);

            // 11. Actualizar el estado de la venta
            $nuevoTotalPagado = round($totalPagado + $monto, 2);

            $nuevoEstado = $nuevoTotalPagado >= $totalVenta
                ? 'FINALIZADA'
                : 'PENDIENTE';

            $sqlEstado = "UPDATE Ventas
                      SET Estado = :estado
                      WHERE idVenta = :idVenta";

            $consultaEstado = $this->db->prepare($sqlEstado);

            $consultaEstado->execute([
                ':estado' => $nuevoEstado,
                ':idVenta' => $idVenta
            ]);

            // 12. Confirmar todos los cambios
            $this->db->commit();

            return [
                'idPago' => $idPago,
                'totalPagado' => $nuevoTotalPagado,
                'saldoPendiente' => round($totalVenta - $nuevoTotalPagado, 2),
                'estado' => $nuevoEstado
            ];

        } catch (Throwable $e) {

            // Si ocurre un error, deshacer los cambios
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw new Exception($e->getMessage());
        }
    }


    // Anular una venta sin eliminar sus detalles ni sus pagos
    public function anularVenta($idVenta, $motivo) {

        try {

            $this->db->beginTransaction();

            // 1. Buscar y bloquear la venta
            $sql = "SELECT idVenta, idContrato, Estado
                FROM Ventas
                WHERE idVenta = :idVenta
                LIMIT 1
                FOR UPDATE";

            $consulta = $this->db->prepare($sql);

            $consulta->execute([
                ':idVenta' => $idVenta
            ]);

            $venta = $consulta->fetch(PDO::FETCH_ASSOC);

            if (!$venta) {
                throw new Exception("La venta no existe.");
            }

            // 2. Comprobar si ya está anulada
            if (strtoupper(trim($venta['Estado'])) === 'ANULADA') {
                throw new Exception("Esta venta ya se encuentra anulada.");
            }
            // 2.1. No permitir anular ventas finalizadas
            if (strtoupper(trim($venta['Estado'])) === 'FINALIZADA') {
                throw new Exception("No se puede anular una venta que ya está finalizada.");
            }

            // 3. Anular la venta y guardar el motivo
            $sqlAnular = "UPDATE Ventas
                      SET Estado = 'ANULADA'
                      WHERE idVenta = :idVenta";

            $consultaAnular = $this->db->prepare($sqlAnular);

            $consultaAnular->execute([
                ':idVenta' => $idVenta
            ]);

            $consultaMotivo = $this->db->prepare('INSERT INTO AnularVentas (idVenta, Motivo) VALUES (:idVenta, :motivo)');
            $consultaMotivo->execute([':idVenta' => $idVenta, ':motivo' => $motivo]);

            // 4. Cancelar el contrato asociado
            $sqlContrato = "UPDATE Contratos
                            SET Estado = 'CANCELADO'
                            WHERE idContrato = :idContrato
                            AND Estado <> 'CANCELADO'";

            $consultaContrato = $this->db->prepare($sqlContrato);

            $consultaContrato->execute([
                ':idContrato' => $venta['idContrato']
            ]);

            // 5. Confirmar la operación
            $this->db->commit();

            return true;

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw new Exception($e->getMessage());
        }
    }

}
