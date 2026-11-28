<?php

class SolicitudCatalogo {
    public function __construct(private PDO $db) {}

    public static function vinculosPedidos(): string {
        return '(SELECT idSolicitud, idContrato, 0 AS EsAdicional FROM ContratoSolicitud
            UNION ALL
            SELECT a.idSolicitud, v.idContrato, 1 FROM VentaAlumnoAdicional a
            JOIN DetalleVenta d USING (idDetalleVenta) JOIN Ventas v USING (idVenta))';
    }

    // Agrupar productos para mostrar una tarjeta por solicitud.
    public function solicitudes($id = null) {
        $vinculos = self::vinculosPedidos();
        $consulta = $this->db->prepare("SELECT s.idSolicitud, s.Nombre, s.Apellidos, s.Telefono, s.TipoSolicitud,
            s.Colegio, s.GradoSeccion, s.Observacion, s.Fecha, s.Estado, s.RelacionAlumnos IS NOT NULL AS TieneRelacion,
            sc.idContrato, sc.EsAdicional, v.idVenta, c.Estado AS EstadoContrato, v.Estado AS EstadoVenta,
            d.idModelo, d.NombreProducto, d.Cantidad
            FROM SolicitudesCatalogo s JOIN DetalleSolicitudCatalogo d USING (idSolicitud)
            LEFT JOIN $vinculos sc ON sc.idSolicitud = s.idSolicitud
            LEFT JOIN Contratos c ON c.idContrato = sc.idContrato
            LEFT JOIN Ventas v ON v.idContrato = sc.idContrato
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
            FROM SolicitudesCatalogo WHERE idSolicitud = ? AND RelacionAlumnos IS NOT NULL');
        $consulta->execute([$id]);
        $solicitud = $consulta->fetch(PDO::FETCH_ASSOC);
        if (!$solicitud) {
            return [];
        }

        $productos = $this->db->prepare('SELECT d.idModelo, d.NombreProducto, d.Cantidad, m.Imagen
            FROM DetalleSolicitudCatalogo d JOIN modelos m ON m.idModelo = d.idModelo
            WHERE d.idSolicitud = ? ORDER BY d.NombreProducto, d.idModelo');
        $productos->execute([$id]);
        $solicitud['productos'] = $productos->fetchAll(PDO::FETCH_ASSOC);
        $solicitud['alumnos'] = json_decode($solicitud['RelacionAlumnos'], true, 512, JSON_THROW_ON_ERROR);
        return $solicitud;
    }

    public function relacionDeVenta(string $idVenta, int $idSolicitud): array {
        $vinculos = self::vinculosPedidos();
        $consulta = $this->db->prepare("SELECT v.idVenta, v.idContrato, co.NombreColegio AS Colegio,
                    c.GradoSeccion, cl.Nombre, cl.Apellidos
                FROM Ventas v JOIN Contratos c USING (idContrato) JOIN Colegios co USING (idColegio)
                JOIN Cliente cl USING (idCliente)
                WHERE v.idVenta = ? OR v.idContrato = (SELECT sc.idContrato FROM $vinculos sc WHERE sc.idSolicitud = ?)");
        $consulta->execute([$idVenta, $idSolicitud]);
        $venta = $consulta->fetch(PDO::FETCH_ASSOC);
        if (!$venta) return [];

        // La relación reúne los alumnos originales y los agregados después de la venta.
        $consulta = $this->db->prepare("SELECT s.RelacionAlumnos FROM $vinculos sc
            JOIN SolicitudesCatalogo s USING (idSolicitud) WHERE sc.idContrato = ? AND s.RelacionAlumnos IS NOT NULL
            ORDER BY sc.EsAdicional, s.idSolicitud");
        $consulta->execute([$venta['idContrato']]);
        $venta['alumnos'] = [];
        foreach ($consulta->fetchAll(PDO::FETCH_COLUMN) as $relacion) {
            foreach (json_decode($relacion, true, 512, JSON_THROW_ON_ERROR) as $modelo => $nombres) {
                $venta['alumnos'][$modelo] = array_merge($venta['alumnos'][$modelo] ?? [], $nombres);
            }
        }
        if (!$venta['alumnos']) return [];

        $consulta = $this->db->prepare('SELECT m.idModelo, m.NombreMaterial AS NombreProducto, m.Imagen, SUM(d.Cantidad) AS Cantidad
            FROM DetalleVenta d JOIN modelos m USING (idModelo) WHERE d.idVenta = ?
            GROUP BY m.idModelo, m.NombreMaterial, m.Imagen ORDER BY m.NombreMaterial');
        $consulta->execute([$venta['idVenta']]);
        $venta['productos'] = $consulta->fetchAll(PDO::FETCH_ASSOC);
        return $venta;
    }

    // El pedido original usa el adelanto sobre su importe. El adicional puede pedirse antes del abono.
    public static function condicionAdelanto(): string {
        return '(sc.EsAdicional = 1 OR (SELECT COALESCE(SUM(p.Monto), 0) FROM Pago p
                  WHERE p.idContrato = v.idContrato AND p.Estado = 1)
                >= GREATEST(0.01, ROUND((v.PrecioTotal - (SELECT COALESCE(SUM(d.SubTotal), 0)
                    FROM DetalleVenta d JOIN VentaAlumnoAdicional a USING (idDetalleVenta)
                    WHERE d.idVenta = v.idVenta)) / 2, 2)))';
    }

    private function ventasParaPedir(): string {
        $vinculos = self::vinculosPedidos();
        return "FROM $vinculos sc
            JOIN SolicitudesCatalogo s USING (idSolicitud)
            JOIN Contratos c ON c.idContrato = sc.idContrato
            JOIN Ventas v ON v.idContrato = sc.idContrato
            WHERE s.Estado = 'APROBADA' AND v.Estado <> 'ANULADA' AND c.Estado <> 'CANCELADO' AND "
            . self::condicionAdelanto();
    }

    public function ventaPagada($id, $bloquear = false) {
        if ($bloquear) {
            // Bloquear la solicitud evita que dos compras procesen el mismo pedido.
            $consulta = $this->db->prepare('SELECT idSolicitud FROM SolicitudesCatalogo WHERE idSolicitud = ? FOR UPDATE');
            $consulta->execute([$id]);
            $consulta->fetchColumn();
        }
        $sql = 'SELECT v.idVenta ' . $this->ventasParaPedir() . ' AND sc.idSolicitud = ?';
        $consulta = $this->db->prepare($sql . ($bloquear ? ' FOR UPDATE' : ''));
        $consulta->execute([$id]);
        return $consulta->fetchColumn();
    }

    public function disponiblesParaConsolidar(): array {
        return $this->db->query("SELECT s.idSolicitud, sc.idContrato, s.Colegio,
            CONCAT_WS(' ', s.Nombre, s.Apellidos) AS Representante "
            . $this->ventasParaPedir() . " AND NOT EXISTS (
                SELECT 1 FROM ComprasSolicitud cs WHERE cs.idSolicitud = s.idSolicitud
            ) ORDER BY s.Fecha, s.idSolicitud")->fetchAll(PDO::FETCH_ASSOC);
    }

    // Los proveedores pendientes ya tienen sus cantidades reservadas en el lote.
    public function solicitudesPendientesDelLote(string $lote): array {
        $consulta = $this->db->prepare('SELECT DISTINCT idSolicitud FROM ComprasSolicitud
            WHERE idLote = ? AND idCompra IS NULL ORDER BY idSolicitud');
        $consulta->execute([$lote]);
        return array_map('intval', $consulta->fetchAll(PDO::FETCH_COLUMN));
    }

    public function productosReservados(string $lote, int $id): array {
        $cantidad = "JSON_VALUE(cs.Cantidades, CONCAT('$.', JSON_QUOTE(m.idModelo)))";
        $consulta = $this->db->prepare("SELECT m.idModelo, m.NombreMaterial AS NombreProducto, m.Imagen,
            $cantidad AS Cantidad, m.idCategoria, m.Estado AS ModeloActivo, cs.idProveedor,
            COALESCE(pm.NombreCatalogo, m.NombreMaterial) AS NombreProveedorProducto,
            COALESCE(pm.PrecioCompra, 0) AS Precio
            FROM ComprasSolicitud cs JOIN modelos m ON $cantidad IS NOT NULL
            LEFT JOIN ProveedorModelo pm ON pm.idModelo = m.idModelo AND pm.idProveedor = cs.idProveedor
            WHERE cs.idLote = ? AND cs.idSolicitud = ? AND cs.idCompra IS NULL
            ORDER BY m.NombreMaterial, m.idModelo");
        $consulta->execute([$lote, $id]);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    // Preparar las líneas originales o el cuadro adicional según la solicitud elegida.
    public function productosDeVenta($idVenta, $idSolicitud) {
        $consulta = $this->db->prepare("SELECT m.idModelo, m.NombreMaterial AS NombreProducto, m.Imagen, dv.Cantidad,
            m.idCategoria, m.Estado AS ModeloActivo, pm.idProveedor, p.NombreProveedor, pm.NombreCatalogo AS NombreProveedorProducto,
            COALESCE(pm.PrecioCompra, 0) AS Precio
            FROM (SELECT d.idModelo, SUM(d.Cantidad) AS Cantidad FROM DetalleVenta d
                LEFT JOIN VentaAlumnoAdicional a USING (idDetalleVenta)
                WHERE d.idVenta = ? AND (a.idSolicitud = ? OR (a.idSolicitud IS NULL AND EXISTS (
                    SELECT 1 FROM ContratoSolicitud sc JOIN Ventas origen USING (idContrato)
                    WHERE sc.idSolicitud = ? AND origen.idVenta = d.idVenta))) GROUP BY d.idModelo) dv
            JOIN modelos m USING (idModelo)
            LEFT JOIN ProveedorModelo pm ON pm.idModelo = m.idModelo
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
            FROM ComprasSolicitud cs JOIN DetalleCompra dc USING (idCompra)
            JOIN modelos m USING (idModelo)
            LEFT JOIN ProveedorModelo pm ON pm.idModelo = dc.idModelo AND pm.idProveedor = cs.idProveedor
            WHERE cs.idSolicitud = ? AND (cs.Cantidades IS NULL
                OR JSON_VALUE(cs.Cantidades, CONCAT('$.', JSON_QUOTE(dc.idModelo))) IS NOT NULL)
            ORDER BY m.NombreMaterial, m.idModelo");
        $consulta->execute([$id]);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    // Una compra con aviso pendiente mantiene su pedido en «Falta pedir».
    public function comprasRegistradas() {
        return $this->db->query("SELECT idSolicitud, idCompra, AvisoPendiente, idLote FROM ComprasSolicitud
            ORDER BY idCompra")->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
    }

    // Listar cada proveedor de la compra, aunque su envío ya esté confirmado.
    public function avisosDeCompra($id) {
        $vinculos = 'SELECT idCompra, idProveedor, idSolicitud, AvisoPendiente, CodigoSeguridadYape
            FROM ComprasSolicitud WHERE idSolicitud = ?';
        return $this->consultarAvisos($vinculos, $id);
    }

    public function avisosDeLote(string $lote): array {
        $vinculos = 'SELECT idCompra, idProveedor, MIN(idSolicitud) AS idSolicitud,
            MAX(AvisoPendiente) AS AvisoPendiente, MAX(CodigoSeguridadYape) AS CodigoSeguridadYape
            FROM ComprasSolicitud WHERE idLote = ? GROUP BY idCompra, idProveedor';
        return $this->consultarAvisos($vinculos, $lote);
    }

    public function productosDelLote(string $lote): array {
        $consulta = $this->db->prepare('SELECT dc.idCompra, dc.Cantidad,
            dc.NombreCatalogo AS NombreProveedorProducto, m.NombreMaterial AS NombreProducto
            FROM DetalleCompra dc LEFT JOIN modelos m USING (idModelo)
            WHERE dc.Estado = 1 AND EXISTS (
                SELECT 1 FROM ComprasSolicitud cs WHERE cs.idCompra = dc.idCompra AND cs.idLote = ?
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
            JOIN Compras c USING (idCompra)
            JOIN proveedores p ON p.idProveedor = cs.idProveedor
            WHERE c.MontoPagadoInicial > 0
            ORDER BY p.NombreProveedor");
        $consulta->execute([$referencia]);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    public function confirmarAviso($id, $compra) {
        $consulta = $this->db->prepare("UPDATE ComprasSolicitud cs
            JOIN Compras c ON c.idCompra = cs.idCompra
            JOIN ComprasSolicitud miembro ON miembro.idSolicitud = ? AND miembro.idCompra = cs.idCompra
            SET cs.AvisoPendiente = 0, cs.CodigoSeguridadYape = NULL
            WHERE cs.idCompra = ? AND cs.AvisoPendiente = 1 AND c.MontoPagadoInicial > 0");
        $consulta->execute([$id, $compra]);
        return $consulta->rowCount() > 0;
    }

    public function resolver($id, $estado) {
        $consulta = $this->db->prepare("UPDATE SolicitudesCatalogo SET Estado = ? WHERE idSolicitud = ?
            AND Estado IN ('PENDIENTE', 'APROBADA')
            AND NOT EXISTS (SELECT 1 FROM ContratoSolicitud sc WHERE sc.idSolicitud = SolicitudesCatalogo.idSolicitud)
            AND NOT EXISTS (SELECT 1 FROM VentaAlumnoAdicional a WHERE a.idSolicitud = SolicitudesCatalogo.idSolicitud)
            AND NOT EXISTS (SELECT 1 FROM ComprasSolicitud cs WHERE cs.idSolicitud = SolicitudesCatalogo.idSolicitud)");
        $consulta->execute([$estado, $id]);
        return $consulta->rowCount() === 1;
    }
}
