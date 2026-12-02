<?php

class SolicitudCatalogo {
    public function __construct(private PDO $db) {}

    public static function vinculosPedidos(): string {
        return '(SELECT idSolicitud, idContrato, 0 AS EsAdicional FROM contratosolicitud
            UNION ALL
            SELECT a.idSolicitud, v.idContrato, 1 FROM ventaalumnoadicional a
            JOIN detalleventa d USING (idDetalleVenta) JOIN ventas v USING (idVenta))';
    }

    // Agrupar productos para mostrar una tarjeta por solicitud.
    public function solicitudes($id = null) {
        $vinculos = self::vinculosPedidos();
        $consulta = $this->db->prepare("SELECT s.idSolicitud, s.Nombre, s.Apellidos, s.Telefono, s.TipoSolicitud,
            s.Colegio, s.GradoSeccion, s.Observacion, s.Fecha, s.Estado, s.RelacionAlumnos IS NOT NULL AS TieneRelacion,
            sc.idContrato, sc.EsAdicional, v.idVenta, c.Estado AS EstadoContrato, v.Estado AS EstadoVenta,
            d.idModelo, d.NombreProducto, d.Cantidad
            FROM solicitudescatalogo s JOIN detallesolicitudcatalogo d USING (idSolicitud)
            LEFT JOIN $vinculos sc ON sc.idSolicitud = s.idSolicitud
            LEFT JOIN contratos c ON c.idContrato = sc.idContrato
            LEFT JOIN ventas v ON v.idContrato = sc.idContrato
            WHERE (? IS NULL OR s.idSolicitud = ?)
            ORDER BY FIELD(s.Estado, 'PENDIENTE', 'APROBADA', 'DESCARTADA'), s.idSolicitud DESC, d.NombreProducto");
        $consulta->execute([$id, $id]);
        $filas = $consulta->fetchAll(PDO::FETCH_ASSOC);
        $solicitudes = [];
        foreach ($filas as $fila) {
            $id = $fila['idSolicitud'];
            $solicitudes[$id] ??= $fila;
            $solicitudes[$id]['productos'][] = $fila;
        }
        return $solicitudes;
    }

    // Los nombres se consultan únicamente al abrir la relación interna.
    public function relacionAlumnos(int $id): array {
        $consulta = $this->db->prepare('SELECT Nombre, Apellidos, Colegio, GradoSeccion, RelacionAlumnos
            FROM solicitudescatalogo WHERE idSolicitud = ? AND RelacionAlumnos IS NOT NULL');
        $consulta->execute([$id]);
        $solicitud = $consulta->fetch(PDO::FETCH_ASSOC);
        if (!$solicitud) {
            return [];
        }

        $productos = $this->db->prepare('SELECT d.idModelo, d.NombreProducto, d.Cantidad, m.Imagen, m.Precio AS PrecioUnitario
            FROM detallesolicitudcatalogo d JOIN modelos m ON m.idModelo = d.idModelo
            WHERE d.idSolicitud = ? ORDER BY d.NombreProducto, d.idModelo');
        $productos->execute([$id]);
        $solicitud['productos'] = $productos->fetchAll(PDO::FETCH_ASSOC);
        $solicitud['alumnos'] = json_decode($solicitud['RelacionAlumnos'], true, 512, JSON_THROW_ON_ERROR);
        return $solicitud;
    }

    public function relacionDeVenta(string $idVenta, int $idSolicitud): array {
        $vinculos = self::vinculosPedidos();
        $consulta = $this->db->prepare("SELECT v.idVenta, v.idContrato, v.PrecioTotal, co.NombreColegio AS Colegio,
                    c.GradoSeccion, cl.Nombre, cl.Apellidos
                FROM ventas v JOIN contratos c USING (idContrato) JOIN colegios co USING (idColegio)
                JOIN cliente cl USING (idCliente)
                WHERE v.idVenta = ? OR v.idContrato = (SELECT sc.idContrato FROM $vinculos sc WHERE sc.idSolicitud = ?)");
        $consulta->execute([$idVenta, $idSolicitud]);
        $venta = $consulta->fetch(PDO::FETCH_ASSOC);
        if (!$venta) return [];

        // La relación reúne los alumnos originales y los agregados después de la venta.
        $consulta = $this->db->prepare('SELECT d.idModelo, a.NombreCompleto FROM alumnoventa a
            JOIN detalleventa d ON d.idAlumnoVenta = a.idAlumnoVenta AND d.idVenta = a.idVenta
            WHERE a.idVenta = ? ORDER BY a.idAlumnoVenta');
        $consulta->execute([$venta['idVenta']]);
        $venta['alumnos'] = $consulta->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
        $consulta = $this->db->prepare("SELECT s.RelacionAlumnos FROM $vinculos sc
            JOIN solicitudescatalogo s USING (idSolicitud) WHERE sc.idContrato = ? AND s.RelacionAlumnos IS NOT NULL
                AND (sc.EsAdicional = 1 OR ? = 1)
            ORDER BY sc.EsAdicional, s.idSolicitud");
        // Las ventas anteriores al registro por alumno conservan la relación de la solicitud.
        $originalRegistrado = $this->db->prepare('SELECT 1 FROM detalleventa d LEFT JOIN ventaalumnoadicional a USING (idDetalleVenta)
            WHERE d.idVenta = ? AND d.PrecioLista IS NOT NULL AND a.idSolicitud IS NULL LIMIT 1');
        $originalRegistrado->execute([$venta['idVenta']]);
        $consulta->execute([$venta['idContrato'], (int)!$originalRegistrado->fetchColumn()]);
        foreach ($consulta->fetchAll(PDO::FETCH_COLUMN) as $relacion) {
            foreach (json_decode($relacion, true, 512, JSON_THROW_ON_ERROR) as $modelo => $nombres) {
                $venta['alumnos'][$modelo] = array_values(array_unique(array_merge($venta['alumnos'][$modelo] ?? [], $nombres)));
            }
        }
        $consulta = $this->db->prepare('SELECT m.idModelo, m.NombreMaterial AS NombreProducto, m.Imagen, SUM(d.Cantidad) AS Cantidad
            FROM detalleventa d JOIN modelos m USING (idModelo) WHERE d.idVenta = ?
            GROUP BY m.idModelo, m.NombreMaterial, m.Imagen ORDER BY m.NombreMaterial');
        $consulta->execute([$venta['idVenta']]);
        $venta['productos'] = $consulta->fetchAll(PDO::FETCH_ASSOC);
        $consulta = $this->db->prepare('SELECT d.idModelo, d.Cantidad, d.SubTotal, a.NombreCompleto
            FROM detalleventa d LEFT JOIN alumnoventa a ON a.idAlumnoVenta = d.idAlumnoVenta AND a.idVenta = d.idVenta
            WHERE d.idVenta = ? ORDER BY d.idDetalleVenta');
        $consulta->execute([$venta['idVenta']]);
        $venta['importes'] = $consulta->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
        return $venta;
    }

    // El pedido original usa el adelanto sobre su importe. El adicional puede pedirse antes del abono.
    public static function condicionAdelanto(): string {
        return '(sc.EsAdicional = 1 OR (SELECT COALESCE(SUM(p.Monto), 0) FROM pago p
                  WHERE p.idContrato = v.idContrato AND p.Estado = 1)
                >= GREATEST(0.01, ROUND((v.PrecioTotal - (SELECT COALESCE(SUM(d.SubTotal), 0)
                    FROM detalleventa d JOIN ventaalumnoadicional a USING (idDetalleVenta)
                    WHERE d.idVenta = v.idVenta)) / 2, 2)))';
    }

    private function ventasParaPedir(bool $exigirAdelanto = true): string {
        $vinculos = self::vinculosPedidos();
        return "FROM $vinculos sc
            JOIN solicitudescatalogo s USING (idSolicitud)
            JOIN contratos c ON c.idContrato = sc.idContrato
            JOIN ventas v ON v.idContrato = sc.idContrato
            WHERE s.Estado = 'APROBADA' AND v.Estado <> 'ANULADA' AND c.Estado <> 'CANCELADO'"
            . ($exigirAdelanto ? ' AND ' . self::condicionAdelanto() : '');
    }

    public function ventaVigentePedido(int $id) {
        $consulta = $this->db->prepare('SELECT v.idVenta ' . $this->ventasParaPedir(false) . ' AND sc.idSolicitud = ?');
        $consulta->execute([$id]);
        return $consulta->fetchColumn();
    }

    public function ventaPagada($id, $bloquear = false) {
        if ($bloquear) {
            // Bloquear la solicitud evita que dos compras procesen el mismo pedido.
            $consulta = $this->db->prepare('SELECT idSolicitud FROM solicitudescatalogo WHERE idSolicitud = ? FOR UPDATE');
            $consulta->execute([$id]);
            $consulta->fetchColumn();
        }
        $sql = 'SELECT v.idVenta ' . $this->ventasParaPedir() . ' AND sc.idSolicitud = ?';
        $consulta = $this->db->prepare($sql . ($bloquear ? ' FOR UPDATE' : ''));
        $consulta->execute([$id]);
        return $consulta->fetchColumn();
    }

    public function disponiblesParaConsolidar(): array {
        return $this->db->query("SELECT s.idSolicitud, sc.idContrato, sc.EsAdicional, s.Colegio,
            CONCAT_WS(' ', s.Nombre, s.Apellidos) AS Representante "
            . $this->ventasParaPedir() . " AND NOT EXISTS (
                SELECT 1 FROM comprassolicitud cs WHERE cs.idSolicitud = s.idSolicitud
            ) ORDER BY s.Fecha, s.idSolicitud")->fetchAll(PDO::FETCH_ASSOC);
    }

    // Una compra aún abierta reúne las solicitudes sin compra de la misma venta.
    public function pedidosSinCompra(): array {
        $vinculos = self::vinculosPedidos();
        $filas = $this->db->query("SELECT sc.idContrato, sc.idSolicitud FROM $vinculos sc
            JOIN solicitudescatalogo s USING (idSolicitud)
            JOIN ventas v ON v.idContrato = sc.idContrato JOIN contratos c ON c.idContrato = sc.idContrato
            WHERE s.Estado = 'APROBADA' AND v.Estado <> 'ANULADA' AND c.Estado <> 'CANCELADO'
                AND NOT EXISTS (SELECT 1 FROM comprassolicitud cs WHERE cs.idSolicitud = sc.idSolicitud)
            ORDER BY sc.idContrato, sc.EsAdicional, sc.idSolicitud")->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
        $pedidos = [];
        foreach ($filas as $solicitudes) {
            $solicitudes = array_map('intval', $solicitudes);
            foreach ($solicitudes as $id) $pedidos[$id] = $solicitudes;
        }
        return $pedidos;
    }

    public function expandirPedidos(array $ids): array {
        $pedidos = $this->pedidosSinCompra();
        $resultado = [];
        foreach ($ids as $id) {
            foreach ($pedidos[$id] ?? [$id] as $miembro) $resultado[$miembro] = $miembro;
        }
        return array_values($resultado);
    }

    // Los proveedores pendientes ya tienen sus cantidades reservadas en el lote.
    public function solicitudesPendientesDelLote(string $lote): array {
        $consulta = $this->db->prepare('SELECT DISTINCT idSolicitud FROM comprassolicitud
            WHERE idLote = ? AND idCompra IS NULL ORDER BY idSolicitud');
        $consulta->execute([$lote]);
        return array_map('intval', $consulta->fetchAll(PDO::FETCH_COLUMN));
    }

    public function loteDeUnaVenta(string $lote, int $idSolicitud): bool {
        $vinculos = self::vinculosPedidos();
        $consulta = $this->db->prepare("SELECT COUNT(DISTINCT sc.idContrato) = 1 AND MAX(cs.idSolicitud = ?)
            FROM comprassolicitud cs JOIN $vinculos sc USING (idSolicitud) WHERE cs.idLote = ?");
        $consulta->execute([$idSolicitud, $lote]);
        return (bool)$consulta->fetchColumn();
    }

    public function productosReservados(string $lote, int $id): array {
        $cantidad = "JSON_VALUE(cs.Cantidades, CONCAT('$.', JSON_QUOTE(m.idModelo)))";
        $consulta = $this->db->prepare("SELECT m.idModelo, m.NombreMaterial AS NombreProducto, m.Imagen,
            $cantidad AS Cantidad, m.idCategoria, m.Estado AS ModeloActivo, cs.idProveedor,
            COALESCE(pm.NombreCatalogo, m.NombreMaterial) AS NombreProveedorProducto
            FROM comprassolicitud cs JOIN modelos m ON $cantidad IS NOT NULL
            LEFT JOIN proveedormodelo pm ON pm.idModelo = m.idModelo AND pm.idProveedor = cs.idProveedor
            WHERE cs.idLote = ? AND cs.idSolicitud = ? AND cs.idCompra IS NULL
            ORDER BY m.NombreMaterial, m.idModelo");
        $consulta->execute([$lote, $id]);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    // Preparar las líneas originales o el cuadro adicional según la solicitud elegida.
    public function productosDeVenta($idVenta, $idSolicitud) {
        $consulta = $this->db->prepare("SELECT m.idModelo, m.NombreMaterial AS NombreProducto, m.Imagen, dv.Cantidad,
            m.idCategoria, m.Estado AS ModeloActivo, pm.idProveedor, p.NombreProveedor, pm.NombreCatalogo AS NombreProveedorProducto
            FROM (SELECT d.idModelo, SUM(d.Cantidad) AS Cantidad FROM detalleventa d
                LEFT JOIN ventaalumnoadicional a USING (idDetalleVenta)
                WHERE d.idVenta = ? AND (a.idSolicitud = ? OR (a.idSolicitud IS NULL AND EXISTS (
                    SELECT 1 FROM contratosolicitud sc JOIN ventas origen USING (idContrato)
                    WHERE sc.idSolicitud = ? AND origen.idVenta = d.idVenta))) GROUP BY d.idModelo) dv
            JOIN modelos m USING (idModelo)
            LEFT JOIN proveedormodelo pm ON pm.idModelo = m.idModelo
                AND (m.idCategoria <> 'CAT-001' OR pm.idProveedor = 'PRV-001')
            LEFT JOIN proveedores p ON p.idProveedor = pm.idProveedor
            ORDER BY m.NombreMaterial, m.idModelo");
        $consulta->execute([$idVenta, $idSolicitud, $idSolicitud]);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    // Conservar en el aviso los nombres y cantidades que quedaron en la compra.
    public function productosComprados($id) {
        $cantidad = "COALESCE(JSON_VALUE(cs.Cantidades, CONCAT('$.', JSON_QUOTE(dc.idModelo))), dc.Cantidad)";
        $consulta = $this->db->prepare("SELECT dc.idModelo, m.NombreMaterial AS NombreProducto,
            COALESCE(dc.NombreCatalogo, pm.NombreCatalogo) AS NombreProveedorProducto,
            $cantidad AS Cantidad, ROUND(dc.SubTotal * $cantidad / dc.Cantidad, 2) AS SubtotalCompra,
            dc.PrecioCompra AS Precio,
            m.idCategoria, cs.idProveedor, cs.idCompra AS CompraProducto
            FROM comprassolicitud cs JOIN detallecompra dc USING (idCompra)
            JOIN modelos m USING (idModelo)
            LEFT JOIN proveedormodelo pm ON pm.idModelo = dc.idModelo AND pm.idProveedor = cs.idProveedor
            WHERE cs.idSolicitud = ? AND (cs.Cantidades IS NULL
                OR JSON_VALUE(cs.Cantidades, CONCAT('$.', JSON_QUOTE(dc.idModelo))) IS NOT NULL)
            ORDER BY m.NombreMaterial, m.idModelo");
        $consulta->execute([$id]);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    // Un vínculo sin compra indica que ese proveedor aún está pendiente de pago.
    public function comprasRegistradas() {
        return $this->db->query("SELECT idSolicitud, idCompra, AvisoPendiente, idLote FROM comprassolicitud
            ORDER BY idCompra")->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
    }

    // Listar cada proveedor de la compra, aunque su envío ya esté confirmado.
    public function avisosDeCompra($id) {
        $vinculos = 'SELECT idCompra, idProveedor, idSolicitud, AvisoPendiente, CodigoSeguridadYape
            FROM comprassolicitud WHERE idSolicitud = ?';
        return $this->consultarAvisos($vinculos, $id);
    }

    public function productosParaAviso(string $compra): array {
        $consulta = $this->db->prepare('SELECT dc.Cantidad, dc.NombreCatalogo AS NombreProveedorProducto,
            m.NombreMaterial AS NombreProducto FROM detallecompra dc LEFT JOIN modelos m USING (idModelo)
            WHERE dc.idCompra = ? AND dc.Estado = 1 ORDER BY dc.NombreCatalogo, dc.idModelo');
        $consulta->execute([$compra]);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    public function avisosDeLote(string $lote): array {
        $vinculos = 'SELECT idCompra, idProveedor, MIN(idSolicitud) AS idSolicitud,
            MAX(AvisoPendiente) AS AvisoPendiente, MAX(CodigoSeguridadYape) AS CodigoSeguridadYape
            FROM comprassolicitud WHERE idLote = ? GROUP BY idCompra, idProveedor';
        return $this->consultarAvisos($vinculos, $lote);
    }

    public function productosDelLote(string $lote): array {
        $consulta = $this->db->prepare('SELECT dc.idCompra, dc.Cantidad,
            dc.NombreCatalogo AS NombreProveedorProducto, m.NombreMaterial AS NombreProducto
            FROM detallecompra dc LEFT JOIN modelos m USING (idModelo)
            WHERE dc.Estado = 1 AND EXISTS (
                SELECT 1 FROM comprassolicitud cs WHERE cs.idCompra = dc.idCompra AND cs.idLote = ?
            ) ORDER BY dc.NombreCatalogo, dc.idModelo');
        $consulta->execute([$lote]);
        return $consulta->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
    }

    private function consultarAvisos(string $vinculos, $referencia): array {
        $consulta = $this->db->prepare("SELECT cs.idCompra AS compra, cs.AvisoPendiente, cs.idSolicitud,
            p.idProveedor, p.NombreProveedor, p.Telefono,
            ROUND(c.TotalCompra * 100) AS total, ROUND(c.MontoPagadoInicial * 100) AS pagado,
            c.MetodoPago AS metodo, c.MotivoSinAbono AS motivo, cs.CodigoSeguridadYape AS seguridad
            FROM ($vinculos) cs
            JOIN compras c USING (idCompra)
            JOIN proveedores p ON p.idProveedor = cs.idProveedor
            WHERE c.MontoPagadoInicial > 0
            ORDER BY p.NombreProveedor");
        $consulta->execute([$referencia]);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    public function confirmarAviso($id, $compra) {
        $consulta = $this->db->prepare("UPDATE comprassolicitud cs
            JOIN compras c ON c.idCompra = cs.idCompra
            JOIN comprassolicitud miembro ON miembro.idSolicitud = ? AND miembro.idCompra = cs.idCompra
            SET cs.AvisoPendiente = 0, cs.CodigoSeguridadYape = NULL
            WHERE cs.idCompra = ? AND cs.AvisoPendiente = 1 AND c.MontoPagadoInicial > 0");
        $consulta->execute([$id, $compra]);
        return $consulta->rowCount() > 0;
    }

    public function resolver($id, $estado) {
        $consulta = $this->db->prepare("UPDATE solicitudescatalogo SET Estado = ? WHERE idSolicitud = ?
            AND Estado IN ('PENDIENTE', 'APROBADA')
            AND NOT EXISTS (SELECT 1 FROM contratosolicitud sc WHERE sc.idSolicitud = solicitudescatalogo.idSolicitud)
            AND NOT EXISTS (SELECT 1 FROM ventaalumnoadicional a WHERE a.idSolicitud = solicitudescatalogo.idSolicitud)
            AND NOT EXISTS (SELECT 1 FROM comprassolicitud cs WHERE cs.idSolicitud = solicitudescatalogo.idSolicitud)");
        $consulta->execute([$estado, $id]);
        return $consulta->rowCount() === 1;
    }
}
