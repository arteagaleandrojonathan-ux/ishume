<?php

require_once __DIR__ . '/../config/conection.php';

class DashboardModelo {
    private PDO $db;

    public function __construct() {
        $this->db = (new DataBase())->getConnection();
    }

    // Las ventas se agrupan por fecha de contrato y las compras por su fecha de registro.
    public function movimientoMensual($inicio, $fin) {
        $sql = "SELECT DATE_FORMAT(c.FechaContrato, '%Y-%m') AS Mes, 'ventas' AS Tipo, SUM(v.PrecioTotal) AS Total
                FROM Ventas v JOIN Contratos c USING (idContrato)
                WHERE v.Estado IN ('PENDIENTE', 'FINALIZADA') AND c.FechaContrato >= ? AND c.FechaContrato < ?
                GROUP BY Mes
                UNION ALL
                SELECT DATE_FORMAT(FechaCompra, '%Y-%m'), 'compras', SUM(TotalCompra)
                FROM Compras WHERE Estado = 1 AND FechaCompra >= ? AND FechaCompra < ?
                GROUP BY DATE_FORMAT(FechaCompra, '%Y-%m')";
        $consulta = $this->db->prepare($sql);
        $consulta->execute([$inicio, $fin, $inicio, $fin]);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    // El margen usa los costos de las compras asociadas al mismo pedido y modelo.
    public function rendimientoProductos($inicio, $fin) {
        $sql = "SELECT m.NombreMaterial, m.idModelo, m.idCategoria, d.Cantidad,
                    d.SubTotal, CASE
                        WHEN costo.Unidades >= d.Cantidad AND costo.SinCosto = 0
                        THEN ROUND(costo.Total * d.Cantidad / costo.Unidades, 2)
                    END AS Costo
                FROM (
                    SELECT idVenta, idModelo, SUM(Cantidad) AS Cantidad, SUM(SubTotal) AS SubTotal
                    FROM DetalleVenta GROUP BY idVenta, idModelo
                ) d
                JOIN Ventas v USING (idVenta)
                JOIN Contratos c USING (idContrato)
                JOIN modelos m USING (idModelo)
                LEFT JOIN (
                    SELECT sc.idContrato, dc.idModelo, SUM(dc.Cantidad) AS Unidades,
                        SUM(dc.SubTotal) AS Total, SUM(dc.PrecioCompra <= 0) AS SinCosto
                    FROM ContratoSolicitud sc
                    JOIN ComprasSolicitud cs USING (idSolicitud)
                    JOIN Compras co USING (idCompra)
                    JOIN DetalleCompra dc USING (idCompra)
                    WHERE co.Estado = 1 AND dc.Estado = 1 AND dc.idModelo IS NOT NULL
                    GROUP BY sc.idContrato, dc.idModelo
                ) costo ON costo.idContrato = c.idContrato AND costo.idModelo = d.idModelo
                WHERE v.Estado IN ('PENDIENTE', 'FINALIZADA') AND c.FechaContrato >= ? AND c.FechaContrato < ?";
        $consulta = $this->db->prepare($sql);
        $consulta->execute([$inicio, $fin]);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    // Los pedidos aprobados con el flujo anterior también cuentan si falta su compra.
    public function pedidosPorComprar() {
        return $this->db->query("SELECT s.idSolicitud, s.Nombre, s.Colegio, s.Fecha, pedido.Unidades,
                    COUNT(*) OVER () AS TotalPendientes
                FROM SolicitudesCatalogo s
                JOIN (SELECT idSolicitud, SUM(Cantidad) AS Unidades FROM DetalleSolicitudCatalogo GROUP BY idSolicitud) pedido
                    USING (idSolicitud)
                WHERE s.Estado IN ('PENDIENTE', 'APROBADA')
                    AND NOT EXISTS (SELECT 1 FROM ComprasSolicitud cs WHERE cs.idSolicitud = s.idSolicitud)
                ORDER BY s.Fecha ASC, s.idSolicitud ASC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    }
}
