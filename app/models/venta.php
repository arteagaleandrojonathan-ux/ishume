<?php
require_once __DIR__ . "/../config/conection.php";
require_once __DIR__ . "/preciosVenta.php";
require_once __DIR__ . "/vencimientoBeneficios.php";
class Venta{
    private PDO $db;

    public function __construct() {
        $conexion = new Database();
        $this->db = $conexion->getConnection();
    }

    //Obtener todos los modelos de la base de datos que esten activos
    public function obtenerProductosActivos() {
    

        $sql = " SELECT modelos.idModelo, modelos.NombreMaterial, modelos.idCategoria,
            categorias.NombreCategoria, tipomarco.NombreMarco, modelos.Precio,
            modelos.NivelEducativo, modelos.Imagen
            FROM modelos 
            INNER JOIN categorias 
                ON modelos.idCategoria = categorias.idCategoria 
            INNER JOIN tipomarco
                ON modelos.idTipoMarco = tipomarco.idTipoMarco
            WHERE modelos.Estado =  1 
            ORDER BY modelos.NombreMaterial ASC";

            $consulta = $this->db->prepare($sql);
            $consulta->execute();
            return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    
    // Recuperar las cantidades del pedido para iniciar la venta del contrato.
    public function cantidadesDelPedido($idContrato) {
        $consulta = $this->db->prepare('SELECT d.idModelo, d.Cantidad
            FROM contratosolicitud sc JOIN detallesolicitudcatalogo d USING (idSolicitud)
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
            FROM ventas v
            INNER JOIN contratos c
                ON v.idContrato = c.idContrato
            INNER JOIN cliente cli
                ON c.idCliente = cli.idCliente
            LEFT JOIN colegios col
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

    public function cotizarVenta(string $idContrato, array $productos, array $alumnos): array {
        return (new PreciosVenta($this->db))->calcular($idContrato, $productos, $alumnos);
    }

    // Cada producto adicional genera un pedido de una unidad para Abastecimiento.
    public function agregarAlumno(string $idVenta, string $idModelo, string $nombre, string $clave, string $beneficio = 'ninguno',
        ?int $idAlumno = null, string $tipo = 'cuadro', string $motivo = '', ?array $pago = null): int {
        (new VencimientoBeneficios($this->db))->aplicar($idVenta);
        $this->db->beginTransaction();
        try {
            $consulta = $this->db->prepare("SELECT v.idContrato, c.GradoSeccion, co.NombreColegio,
                    cl.Nombre, cl.Apellidos, cl.Telefono, v.FechaLimitePago, v.BeneficiosVencidosEn
                FROM ventas v JOIN contratos c USING (idContrato) JOIN colegios co USING (idColegio)
                JOIN cliente cl USING (idCliente)
                WHERE v.idVenta = ? AND v.Estado <> 'ANULADA' AND c.Estado <> 'CANCELADO'
                    AND co.TipoEntidad = 'COLEGIO' FOR UPDATE");
            $consulta->execute([$idVenta]);
            $venta = $consulta->fetch(PDO::FETCH_ASSOC);
            if (!$venta) throw new DomainException('Selecciona una venta de colegio vigente.');

            $guardado = $this->db->prepare('SELECT a.idSolicitud FROM ventaalumnoadicional a
                JOIN detalleventa d USING (idDetalleVenta) WHERE a.Clave = ? AND d.idVenta = ?');
            $guardado->execute([$clave, $idVenta]);
            $idSolicitud = $guardado->fetchColumn();
            if ($idSolicitud) {
                $this->db->commit();
                return (int)$idSolicitud;
            }
            if (!in_array($tipo, ['cuadro', 'anuario'], true)) throw new DomainException('Elige un tipo de producto válido.');
            $categoria = $tipo === 'cuadro' ? 'CAT-002' : 'CAT-001';
            if ($idAlumno !== null) {
                $alumno = $this->alumnosConBeneficio($idVenta)[$idAlumno] ?? null;
                if (!$alumno || isset($alumno['productos'][$tipo])) throw new DomainException('El alumno ya tiene ese tipo de producto o no pertenece a la venta.');
                if ($motivo === '' || mb_strlen($motivo) > 255) throw new DomainException('Indica el motivo en un máximo de 255 caracteres.');
                $nombre = $alumno['nombre'];
                $beneficio = 'ninguno'; // La elección guardada se puede cambiar desde el detalle.
            } else {
                $repetido = $this->db->prepare('SELECT 1 FROM alumnoventa WHERE idVenta = ? AND LOWER(NombreCompleto) = LOWER(?)');
                $repetido->execute([$idVenta, $nombre]);
                if ($repetido->fetchColumn()) throw new DomainException('Este alumno ya está registrado en la venta.');
            }
            if ($beneficio !== 'ninguno' && !VencimientoBeneficios::permiteCambios($venta)) {
                throw new DomainException('La fecha límite de pago pasó. Agrega el producto a precio de lista.');
            }

            $consulta = $this->db->prepare('SELECT NombreMaterial, Precio FROM modelos
                WHERE idModelo = ? AND idCategoria = ? AND Estado = 1 AND Precio >= 0');
            $consulta->execute([$idModelo, $categoria]);
            $modelo = $consulta->fetch(PDO::FETCH_ASSOC);
            if (!$modelo) throw new DomainException('Elige un modelo disponible del tipo solicitado.');
            $precios = new PreciosVenta($this->db);
            $precioLista = (int)round((float)$modelo['Precio'] * 100);
            $detalle = $precios->calcularAlumno([$tipo => ['idModelo' => $idModelo, 'precio' => $precioLista]],
                $beneficio, $precios->beneficios($venta['idContrato']))[$tipo];

            $consulta = $this->db->prepare("INSERT INTO solicitudescatalogo
                (Nombre, Apellidos, Telefono, Colegio, GradoSeccion, Estado, RelacionAlumnos)
                VALUES (?, ?, ?, ?, ?, 'APROBADA', ?)");
            $consulta->execute([$venta['Nombre'], $venta['Apellidos'], $venta['Telefono'], $venta['NombreColegio'],
                $venta['GradoSeccion'], json_encode([$idModelo => [$nombre]], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
            $idSolicitud = (int)$this->db->lastInsertId();
            $this->db->prepare('INSERT INTO detallesolicitudcatalogo (idSolicitud, idModelo, NombreProducto, Cantidad)
                VALUES (?, ?, ?, 1)')->execute([$idSolicitud, $idModelo, $modelo['NombreMaterial']]);

            $idDetalle = 'DV-' . str_pad($this->ultimoNumeroDetalle() + 1, 5, '0', STR_PAD_LEFT);
            if ($idAlumno === null) {
                $this->db->prepare('INSERT INTO alumnoventa (idVenta, NombreCompleto, Beneficio) VALUES (?, ?, ?)')
                    ->execute([$idVenta, $nombre, $beneficio]);
                $idAlumno = (int)$this->db->lastInsertId();
            }
            $this->db->prepare('INSERT INTO detalleventa (idDetalleVenta, idVenta, idModelo, idAlumnoVenta, PrecioLista,
                idDescuento, Cantidad, PrecioUnitario, Descuento, SubTotal, MotivoAdicion) VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?)')
                ->execute([$idDetalle, $idVenta, $idModelo, $idAlumno, $modelo['Precio'], $detalle['idDescuento'],
                    $detalle['precioUnitario'] / 100, $detalle['descuento'] / 100, $detalle['subtotal'] / 100, $motivo ?: null]);
            $this->db->prepare('INSERT INTO ventaalumnoadicional (idDetalleVenta, idSolicitud, Clave) VALUES (?, ?, ?)')
                ->execute([$idDetalle, $idSolicitud, $clave]);

            // Si el proveedor aún no cobra su parte del lote, el adicional se incluye con esa compra.
            $vinculos = '(SELECT sc.idSolicitud FROM contratosolicitud sc WHERE sc.idContrato = ?
                UNION ALL SELECT a.idSolicitud FROM ventaalumnoadicional a JOIN detalleventa d USING (idDetalleVenta)
                    WHERE d.idVenta = ?)';
            $this->db->prepare("INSERT INTO comprassolicitud (idSolicitud, idProveedor, idCompra, AvisoPendiente, idLote, Cantidades)
                SELECT ?, cs.idProveedor, NULL, 1, cs.idLote, JSON_OBJECT(?, 1)
                FROM $vinculos pedidos JOIN comprassolicitud cs USING (idSolicitud)
                JOIN proveedormodelo pm ON pm.idProveedor = cs.idProveedor AND pm.idModelo = ?
                JOIN proveedores p ON p.idProveedor = pm.idProveedor AND p.Estado = 1
                WHERE cs.idCompra IS NULL AND cs.idLote IS NOT NULL AND (? <> 'CAT-001' OR pm.idProveedor = 'PRV-001')
                ORDER BY cs.idLote DESC LIMIT 1")
                ->execute([$idSolicitud, $idModelo, $venta['idContrato'], $idVenta, $idModelo, $categoria]);

            $this->db->prepare("UPDATE ventas SET PrecioTotal = PrecioTotal + ?, CantidadPedidos = CantidadPedidos + 1,
                Estado = CASE WHEN ? > 0 THEN 'PENDIENTE' ELSE Estado END WHERE idVenta = ?")
                ->execute([$detalle['subtotal'] / 100, $detalle['subtotal'] / 100, $idVenta]);
            if ($pago !== null) {
                $this->registrarPagoAdicional($idVenta, $pago['metodo'], $detalle['subtotal'] / 100,
                    $pago['codigo'], 'Producto adicional: ' . $motivo, $pago['verificado']);
            }
            $this->db->commit();
            return $idSolicitud;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    private function ultimoNumeroDetalle(): int {
        return (int)$this->db->query("SELECT MAX(CAST(SUBSTRING(idDetalleVenta, 4) AS UNSIGNED))
            FROM detalleventa WHERE idDetalleVenta LIKE 'DV-%'")->fetchColumn();
    }

    // Registrar una venta y sus detalles.
    public function registrarVenta($idContrato, $productos, $pagos, array $alumnos = [], ?string $revision = null) {

        try {

            $this->db->beginTransaction();

            // 1. Verificar que el contrato exista
            $sqlContrato = "SELECT idContrato, idColegio, Estado
                            FROM contratos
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
                          FROM ventas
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

            $calculo = $this->cotizarVenta($idContrato, $productos, $alumnos);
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
                               FROM ventas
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
            $sqlVenta = "INSERT INTO ventas (idVenta,idContrato, CantidadPedidos,FechaEntrega,
                            FechaLimitePago,PrecioTotal,Estado) 
                        VALUES (:idVenta,:idContrato,:cantidadPedidos,NULL,NULL,:precioTotal,:estado)";

            $consultaVenta = $this->db->prepare($sqlVenta);

            $consultaVenta->execute([
                ':idVenta' => $idVenta,
                ':idContrato' => $idContrato,
                ':cantidadPedidos' => $calculo['cantidad'],
                ':precioTotal' => $totalVenta / 100,
                ':estado' => $totalPagado >= $totalVenta ? 'FINALIZADA' : 'PENDIENTE'
            ]);

            // 7. Guardar un beneficio por alumno y vincular sus productos.
            $guardarAlumno = $this->db->prepare('INSERT INTO alumnoventa (idVenta, NombreCompleto, Beneficio) VALUES (?, ?, ?)');
            $idsAlumnos = [];
            foreach ($calculo['alumnos'] as $indice => $alumno) {
                $guardarAlumno->execute([$idVenta, $alumno['nombre'], $alumno['beneficio']]);
                $idsAlumnos[$indice] = (int)$this->db->lastInsertId();
            }
            $ultimoNumeroDetalle = $this->ultimoNumeroDetalle();

            $sqlDetalle = "INSERT INTO detalleventa
                (idDetalleVenta, idVenta, idModelo, idAlumnoVenta, PrecioLista, idDescuento, idPromocion, Cantidad, PrecioUnitario, Descuento, SubTotal)
                VALUES (:idDetalleVenta, :idVenta, :idModelo, :alumno, :precioLista, :idDescuento, :idPromocion, :cantidad, :precioUnitario, :descuento, :subtotal)";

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
                    ':alumno' => isset($detalle['alumno']) ? $idsAlumnos[$detalle['alumno']] : null,
                    ':precioLista' => $detalle['precioLista'] / 100,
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
                  FROM pago
                  WHERE idPago LIKE 'PAG-%'";

            $ultimoNumeroPago = (int) $this->db->query($sqlUltimoPago)->fetchColumn();

            // Preparar inserción
            $sqlPago = "INSERT INTO pago (idPago,idContrato,idMetodoPago,Monto,FechaPago,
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
            $sqlContratoEstado = "UPDATE contratos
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

            throw $e;
        }
    }

    public function alumnosConBeneficio(string $idVenta): array {
        $consulta = $this->db->prepare('SELECT a.idAlumnoVenta, a.NombreCompleto, a.Beneficio, d.idModelo,
            d.idDetalleVenta, COALESCE(d.PrecioLista, d.PrecioUnitario) AS PrecioLista, d.SubTotal, m.idCategoria, m.NombreMaterial
            FROM alumnoventa a JOIN detalleventa d ON d.idAlumnoVenta = a.idAlumnoVenta AND d.idVenta = a.idVenta
            JOIN modelos m ON m.idModelo = d.idModelo WHERE a.idVenta = ? ORDER BY a.idAlumnoVenta, d.idDetalleVenta');
        $consulta->execute([$idVenta]);
        $alumnos = [];
        foreach ($consulta->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $id = (int)$fila['idAlumnoVenta'];
            $tipo = $fila['idCategoria'] === 'CAT-002' ? 'cuadro' : 'anuario';
            $alumnos[$id] ??= ['nombre' => $fila['NombreCompleto'], 'beneficio' => $fila['Beneficio'], 'total' => 0];
            $alumnos[$id]['productos'][$tipo] = $fila + ['precio' => (int)round((float)$fila['PrecioLista'] * 100)];
            $alumnos[$id]['total'] += (int)round((float)$fila['SubTotal'] * 100);
        }
        return $alumnos;
    }

    public function actualizarBeneficiosAlumnos(string $idVenta, array $opciones, string $revision): void {
        (new VencimientoBeneficios($this->db))->aplicar($idVenta);
        $this->db->beginTransaction();
        try {
            // Compartir el bloqueo de la venta con el registro de pagos y de alumnos adicionales.
            $consulta = $this->db->prepare("SELECT v.idContrato, v.PrecioTotal, v.FechaLimitePago, v.BeneficiosVencidosEn
                FROM ventas v JOIN contratos c USING (idContrato)
                WHERE v.idVenta = ? AND v.Estado <> 'ANULADA' AND c.Estado <> 'CANCELADO' FOR UPDATE");
            $consulta->execute([$idVenta]);
            $venta = $consulta->fetch(PDO::FETCH_ASSOC);
            if (!$venta) throw new DomainException('La venta ya no está vigente.');
            if (!VencimientoBeneficios::permiteCambios($venta)) {
                throw new DomainException('La fecha límite de pago pasó. Ya no se pueden cambiar los beneficios de esta venta.');
            }

            $alumnos = $this->alumnosConBeneficio($idVenta);
            if (!$alumnos || !hash_equals(hash('sha256', serialize($alumnos)), $revision)) {
                throw new DomainException('La relación cambió. Revisa los beneficios actuales.');
            }
            $precios = new PreciosVenta($this->db);
            $beneficios = $precios->beneficios($venta['idContrato']);
            $total = (int)round((float)$venta['PrecioTotal'] * 100);
            $guardar = $this->db->prepare('UPDATE detalleventa SET PrecioUnitario = ?, Descuento = ?, SubTotal = ?,
                idPromocion = ?, idDescuento = ? WHERE idVenta = ? AND idDetalleVenta = ?');
            $guardarAlumno = $this->db->prepare('UPDATE alumnoventa SET Beneficio = ? WHERE idVenta = ? AND idAlumnoVenta = ?');
            foreach ($opciones as $id => $opcion) {
                if (!isset($alumnos[$id])) throw new DomainException('El alumno indicado no pertenece a esta venta.');
                $alumno = $alumnos[$id];
                if ($alumno['beneficio'] === $opcion) continue;
                $filas = $precios->calcularAlumno($alumno['productos'], $opcion, $beneficios);
                $total += array_sum(array_column($filas, 'subtotal')) - $alumno['total'];
                foreach ($filas as $tipo => $fila) {
                    $guardar->execute([$fila['precioUnitario'] / 100, $fila['descuento'] / 100, $fila['subtotal'] / 100,
                        $fila['idPromocion'], $fila['idDescuento'], $idVenta, $alumno['productos'][$tipo]['idDetalleVenta']]);
                }
                $guardarAlumno->execute([$opcion, $idVenta, $id]);
            }
            $consulta = $this->db->prepare('SELECT COALESCE(SUM(Monto), 0) FROM pago WHERE idContrato = ? AND Estado = 1');
            $consulta->execute([$venta['idContrato']]);
            $pagado = (int)round((float)$consulta->fetchColumn() * 100);
            if ($total > 9999999999) throw new DomainException('El importe supera el máximo de una venta.');
            if ($total < $pagado) throw new DomainException('El nuevo total quedaría por debajo de lo ya cobrado. Revisa los pagos antes de cambiar el beneficio.');

            $this->db->prepare('UPDATE ventas SET PrecioTotal = ?, Estado = ? WHERE idVenta = ?')
                ->execute([$total / 100, $pagado >= $total ? 'FINALIZADA' : 'PENDIENTE', $idVenta]);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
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
                v.BeneficiosVencidosEn,
                v.AjustePorVencimiento,
                a.Motivo AS MotivoAnulacion,
                a.FechaAnulacion,
                v.PrecioTotal,
                v.Estado AS EstadoVenta,
                col.TipoEntidad,
                EXISTS (SELECT 1 FROM ventaalumnoadicional a JOIN detalleventa d USING (idDetalleVenta)
                    WHERE d.idVenta = v.idVenta) OR s.RelacionAlumnos IS NOT NULL
                    OR EXISTS (SELECT 1 FROM alumnoventa alumno WHERE alumno.idVenta = v.idVenta) AS TieneRelacionAlumnos,
                CASE WHEN s.Estado = 'APROBADA' AND (
                    NOT EXISTS (SELECT 1 FROM comprassolicitud cs WHERE cs.idSolicitud = s.idSolicitud)
                    OR EXISTS (SELECT 1 FROM comprassolicitud cs WHERE cs.idSolicitud = s.idSolicitud AND cs.AvisoPendiente = 1)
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

            FROM ventas v

            INNER JOIN contratos c
                ON v.idContrato = c.idContrato

            INNER JOIN cliente cli
                ON c.idCliente = cli.idCliente

            LEFT JOIN colegios col
                ON c.idColegio = col.idColegio

            LEFT JOIN anularventas a ON a.idVenta = v.idVenta
            LEFT JOIN contratosolicitud sc ON sc.idContrato = v.idContrato
            LEFT JOIN solicitudescatalogo s ON s.idSolicitud = sc.idSolicitud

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
                dv.MotivoAdicion,
                dv.idDescuento,
                dv.idPromocion,
                COALESCE(pr.NombrePromo, de.Nombre) AS NombreBeneficio,
                alumno.NombreCompleto AS NombreAlumno,
                a.idSolicitud AS SolicitudAdicional

            FROM detalleventa dv
            INNER JOIN modelos m ON dv.idModelo = m.idModelo
            LEFT JOIN promociones pr USING (idPromocion)
            LEFT JOIN descuentos de USING (idDescuento)
            LEFT JOIN ventaalumnoadicional a USING (idDetalleVenta)
            LEFT JOIN alumnoventa alumno ON alumno.idAlumnoVenta = dv.idAlumnoVenta AND alumno.idVenta = dv.idVenta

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

            FROM pago p

            INNER JOIN metodopago mp
                ON p.idMetodoPago = mp.idMetodoPago

            INNER JOIN ventas v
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
                FROM metodopago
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

        (new VencimientoBeneficios($this->db))->aplicar($idVenta);
        $sql = "UPDATE ventas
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
        $transaccionPropia = !$this->db->inTransaction();
        try {

            // Iniciar una transacción
            if ($transaccionPropia) {
                (new VencimientoBeneficios($this->db))->aplicar($idVenta);
                $this->db->beginTransaction();
            }

            // 1. Buscar la venta y bloquear su registro durante la operación
            $sqlVenta = "SELECT
                        idVenta,
                        idContrato,
                        PrecioTotal,
                        Estado
                     FROM ventas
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
                      FROM pago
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
                          FROM pago
                          WHERE idPago LIKE 'PAG-%'";

            $ultimoNumeroPago = (int) $this->db->query($sqlUltimoPago)->fetchColumn();

            $idPago = 'PAG-' . str_pad($ultimoNumeroPago + 1,4, '0', STR_PAD_LEFT);

            // 10. Registrar el nuevo pago
            $sqlPago = "INSERT INTO pago (idPago, idContrato,idMetodoPago,Monto,FechaPago,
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

            $sqlEstado = "UPDATE ventas
                      SET Estado = :estado
                      WHERE idVenta = :idVenta";

            $consultaEstado = $this->db->prepare($sqlEstado);

            $consultaEstado->execute([
                ':estado' => $nuevoEstado,
                ':idVenta' => $idVenta
            ]);

            // 12. Confirmar todos los cambios
            if ($transaccionPropia) $this->db->commit();

            return [
                'idPago' => $idPago,
                'totalPagado' => $nuevoTotalPagado,
                'saldoPendiente' => round($totalVenta - $nuevoTotalPagado, 2),
                'estado' => $nuevoEstado
            ];

        } catch (Throwable $e) {

            // Si ocurre un error, deshacer los cambios
            if ($transaccionPropia && $this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }


    // Anular una venta sin eliminar sus detalles ni sus pagos
    public function anularVenta($idVenta, $motivo) {

        try {

            $this->db->beginTransaction();

            // 1. Buscar y bloquear la venta
            $sql = "SELECT idVenta, idContrato, Estado
                FROM ventas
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
            $sqlAnular = "UPDATE ventas
                      SET Estado = 'ANULADA'
                      WHERE idVenta = :idVenta";

            $consultaAnular = $this->db->prepare($sqlAnular);

            $consultaAnular->execute([
                ':idVenta' => $idVenta
            ]);

            $consultaMotivo = $this->db->prepare('INSERT INTO anularventas (idVenta, Motivo) VALUES (:idVenta, :motivo)');
            $consultaMotivo->execute([':idVenta' => $idVenta, ':motivo' => $motivo]);

            // 4. Cancelar el contrato asociado
            $sqlContrato = "UPDATE contratos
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
