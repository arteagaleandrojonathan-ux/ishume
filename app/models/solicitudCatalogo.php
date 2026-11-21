<?php

class SolicitudCatalogo {
    public function __construct(private PDO $db) {}

    // Agrupar productos para mostrar una tarjeta por solicitud.
    public function solicitudes($id = null) {
        $consulta = $this->db->prepare("SELECT s.*, sc.idContrato, d.idModelo, d.NombreProducto, d.Cantidad,
            COALESCE(dc.PrecioCompra, pm.PrecioCompra, 0) AS Precio,
            m.idCategoria, m.Estado AS ModeloActivo,
            COALESCE(cs.idProveedor, CASE WHEN m.idCategoria = 'CAT-001' THEN 'PRV-001' ELSE pm.idProveedor END) AS idProveedor
            FROM SolicitudesCatalogo s JOIN DetalleSolicitudCatalogo d USING (idSolicitud)
            JOIN modelos m ON m.idModelo = d.idModelo
            LEFT JOIN ContratoSolicitud sc ON sc.idSolicitud = s.idSolicitud
            LEFT JOIN ProveedorModelo pm ON pm.idModelo = m.idModelo
            LEFT JOIN (ComprasSolicitud cs JOIN DetalleCompra dc ON dc.idCompra = cs.idCompra)
                ON cs.idSolicitud = s.idSolicitud AND dc.idModelo = d.idModelo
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

    // Compras guardadas para cada solicitud, incluidas las de importe cero.
    public function comprasRegistradas() {
        return $this->db->query("SELECT idSolicitud, idCompra FROM ComprasSolicitud
            ORDER BY idCompra")->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
    }

    public function resolver($id, $estado) {
        $consulta = $this->db->prepare("UPDATE SolicitudesCatalogo SET Estado = ? WHERE idSolicitud = ?
            AND Estado IN ('PENDIENTE', 'APROBADA')
            AND NOT EXISTS (SELECT 1 FROM ComprasSolicitud cs WHERE cs.idSolicitud = SolicitudesCatalogo.idSolicitud)");
        $consulta->execute([$estado, $id]);
        return $consulta->rowCount() === 1;
    }
}
