<?php

require_once __DIR__ . '/../config/conection.php';
require_once __DIR__ . '/solicitudCatalogo.php';

class DashboardModelo {
    private PDO $db;

    public function __construct() {
        $this->db = (new DataBase())->getConnection();
    }

    // Buscar por palabras del colegio y mostrar los vínculos de cada contrato.
    public function buscarColegios(string $texto): array {
        $palabras = $this->palabrasColegio($texto);
        $terminos = array_diff($palabras, ['colegio', 'de', 'del', 'el', 'la', 'los', 'las', 'y']);
        if (!$terminos) $terminos = $palabras;
        if (mb_strlen(implode('', $terminos)) < 2) return [];

        $colegios = $this->db->query("SELECT idColegio, NombreColegio FROM colegios
            WHERE TipoEntidad = 'COLEGIO' ORDER BY NombreColegio, idColegio")->fetchAll(PDO::FETCH_ASSOC);
        $coincidencias = [];
        $aproximados = [];
        foreach ($colegios as $colegio) {
            $nombre = $this->palabrasColegio($colegio['NombreColegio']);
            $completo = implode(' ', $nombre);
            $faltantes = array_filter($terminos, static fn($termino) => !str_contains($completo, $termino));
            $colegio['contratos'] = [];
            if (!$faltantes) {
                $coincidencias[$colegio['idColegio']] = $colegio;
            } elseif (count($faltantes) === 1 && $this->coincideConErrata(reset($faltantes), $nombre)) {
                $aproximados[$colegio['idColegio']] = $colegio;
            }
        }
        $resultados = $coincidencias ?: $aproximados;
        if (!$resultados) return [];

        // El mismo contrato puede tener compras de varios proveedores o pedidos adicionales.
        $vinculos = SolicitudCatalogo::vinculosPedidos();
        $marcadores = implode(', ', array_fill(0, count($resultados), '?'));
        $consulta = $this->db->prepare("SELECT c.idColegio, c.idContrato, c.GradoSeccion, c.FechaContrato,
                v.idVenta, co.idCompra, p.NombreProveedor
            FROM contratos c
            LEFT JOIN ventas v ON v.idContrato = c.idContrato
            LEFT JOIN $vinculos sc ON sc.idContrato = c.idContrato
            LEFT JOIN comprassolicitud cs ON cs.idSolicitud = sc.idSolicitud
            LEFT JOIN compras co ON co.idCompra = cs.idCompra
            LEFT JOIN proveedores p ON p.idProveedor = co.idProveedor
            WHERE c.idColegio IN ($marcadores)
            ORDER BY c.FechaContrato DESC, c.idContrato DESC, p.NombreProveedor, co.idCompra");
        $consulta->execute(array_keys($resultados));
        while ($fila = $consulta->fetch(PDO::FETCH_ASSOC)) {
            $colegio = $fila['idColegio'];
            $contrato = $fila['idContrato'];
            $resultados[$colegio]['contratos'][$contrato] ??= $fila + ['compras' => []];
            if ($fila['idCompra'] !== null) {
                $resultados[$colegio]['contratos'][$contrato]['compras'][$fila['idCompra']] = $fila['NombreProveedor'];
            }
        }
        return $resultados;
    }

    private function palabrasColegio(string $texto): array {
        $texto = strtr(mb_strtolower($texto, 'UTF-8'), [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
        ]);
        return preg_split('/[^\p{L}\p{N}]+/u', $texto, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    private function coincideConErrata(string $termino, array $palabras): bool {
        if (strlen($termino) < 5 || !ctype_alpha($termino)) return false;

        foreach ($palabras as $palabra) {
            if (levenshtein($termino, $palabra) === 1) return true;
        }
        return false;
    }

    public function aniosConMovimientos() {
        $sql = "SELECT YEAR(c.FechaContrato) AS Anio
                FROM ventas v JOIN contratos c USING (idContrato)
                WHERE v.Estado IN ('PENDIENTE', 'FINALIZADA')
                UNION
                SELECT YEAR(FechaCompra) FROM compras WHERE Estado = 1
                UNION
                SELECT YEAR(a.FechaAbono) FROM abonoscompra a JOIN compras c USING (idCompra)
                WHERE c.Estado = 1
                UNION
                SELECT YEAR(p.FechaPago) FROM pago p JOIN ventas v USING (idContrato)
                WHERE p.Estado = 1
                ORDER BY Anio DESC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN);
    }

    // Los cobros se ubican por fecha de pago, incluso si la venta se anuló después.
    public function movimientoMensual($inicio, $fin) {
        $sql = "SELECT Mes, SUM(ventas) AS ventas, SUM(compras) AS compras,
                    SUM(cobrado) AS cobrado, SUM(retenido) AS retenido,
                    SUM(pagado) AS pagado, SUM(sinImportePagado) AS sinImportePagado
                FROM (
                    SELECT DATE_FORMAT(c.FechaContrato, '%Y-%m') AS Mes, SUM(v.PrecioTotal) AS ventas,
                        0 AS compras, 0 AS cobrado, 0 AS retenido, 0 AS pagado, 0 AS sinImportePagado
                    FROM ventas v JOIN contratos c USING (idContrato)
                    WHERE v.Estado IN ('PENDIENTE', 'FINALIZADA') AND c.FechaContrato >= ? AND c.FechaContrato < ?
                    GROUP BY Mes
                    UNION ALL
                    SELECT DATE_FORMAT(FechaCompra, '%Y-%m'), 0, SUM(TotalCompra), 0, 0,
                        COALESCE(SUM(MontoPagadoInicial), 0), SUM(MontoPagadoInicial IS NULL AND TotalCompra > 0)
                    FROM compras WHERE Estado = 1 AND FechaCompra >= ? AND FechaCompra < ?
                    GROUP BY DATE_FORMAT(FechaCompra, '%Y-%m')
                    UNION ALL
                    SELECT DATE_FORMAT(a.FechaAbono, '%Y-%m'), 0, 0, 0, 0, SUM(a.Monto), 0
                    FROM abonoscompra a JOIN compras c USING (idCompra)
                    WHERE c.Estado = 1 AND a.FechaAbono >= ? AND a.FechaAbono < ?
                    GROUP BY DATE_FORMAT(a.FechaAbono, '%Y-%m')
                    UNION ALL
                    SELECT DATE_FORMAT(p.FechaPago, '%Y-%m'), 0, 0,
                        SUM(CASE WHEN v.Estado <> 'ANULADA' THEN p.Monto ELSE 0 END),
                        SUM(CASE WHEN v.Estado = 'ANULADA' THEN p.Monto ELSE 0 END), 0, 0
                    FROM pago p JOIN ventas v USING (idContrato)
                    WHERE p.Estado = 1 AND p.FechaPago >= ? AND p.FechaPago < ?
                    GROUP BY DATE_FORMAT(p.FechaPago, '%Y-%m')
                ) movimientos
                GROUP BY Mes";
        $consulta = $this->db->prepare($sql);
        $consulta->execute([$inicio, $fin, $inicio, $fin, $inicio, $fin, $inicio, $fin]);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    // El margen usa los costos de las compras asociadas al mismo pedido y modelo.
    public function rendimientoProductos($inicio, $fin) {
        $vinculos = SolicitudCatalogo::vinculosPedidos();
        $sql = "SELECT DATE_FORMAT(c.FechaContrato, '%Y-%m') AS Mes,
                    m.NombreMaterial, m.idModelo, m.idCategoria, d.Cantidad,
                    d.SubTotal, d.AhorroPromociones, d.AhorroDescuentos, CASE
                        WHEN costo.Unidades >= d.Cantidad AND costo.SinCosto = 0
                        THEN ROUND(costo.Total * d.Cantidad / costo.Unidades, 2)
                    END AS Costo
                FROM (
                    SELECT idVenta, idModelo, SUM(Cantidad) AS Cantidad, SUM(SubTotal) AS SubTotal,
                        SUM(CASE WHEN idPromocion IS NOT NULL THEN Descuento ELSE 0 END) AS AhorroPromociones,
                        SUM(CASE WHEN idDescuento IS NOT NULL THEN Descuento ELSE 0 END) AS AhorroDescuentos
                    FROM detalleventa GROUP BY idVenta, idModelo
                ) d
                JOIN ventas v USING (idVenta)
                JOIN contratos c USING (idContrato)
                JOIN modelos m USING (idModelo)
                LEFT JOIN (
                    SELECT sc.idContrato, dc.idModelo,
                        SUM(COALESCE(JSON_VALUE(cs.Cantidades, CONCAT('$.', JSON_QUOTE(dc.idModelo))), dc.Cantidad)) AS Unidades,
                        SUM(CASE WHEN cs.Cantidades IS NULL THEN dc.SubTotal
                            ELSE dc.SubTotal * JSON_VALUE(cs.Cantidades, CONCAT('$.', JSON_QUOTE(dc.idModelo))) / dc.Cantidad END) AS Total,
                        SUM(dc.SubTotal <= 0) AS SinCosto
                    FROM $vinculos sc
                    JOIN comprassolicitud cs USING (idSolicitud)
                    JOIN compras co USING (idCompra)
                    JOIN detallecompra dc USING (idCompra)
                    WHERE co.Estado = 1 AND dc.Estado = 1 AND dc.idModelo IS NOT NULL
                        AND (cs.Cantidades IS NULL OR JSON_VALUE(cs.Cantidades, CONCAT('$.', JSON_QUOTE(dc.idModelo))) IS NOT NULL)
                    GROUP BY sc.idContrato, dc.idModelo
                ) costo ON costo.idContrato = c.idContrato AND costo.idModelo = d.idModelo
                WHERE v.Estado IN ('PENDIENTE', 'FINALIZADA') AND c.FechaContrato >= ? AND c.FechaContrato < ?";
        $consulta = $this->db->prepare($sql);
        $consulta->execute([$inicio, $fin]);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    // El menú y el tablero consultan los mismos pedidos pendientes.
    private function consultaPedidosPendientes() {
        $adelanto = SolicitudCatalogo::condicionAdelanto();
        $vinculos = SolicitudCatalogo::vinculosPedidos();
        return "WITH pedidos AS (
                SELECT s.idSolicitud, CONCAT_WS(' ', s.Nombre, s.Apellidos) AS Nombre,
                    COALESCE(s.Colegio, 'Institución') AS Colegio, s.Fecha, pedido.Unidades, v.idVenta,
                    COALESCE(c.Estado, '') <> 'CANCELADO' AND COALESCE(v.Estado, '') <> 'ANULADA' AS Vigente,
                    EXISTS (SELECT 1 FROM comprassolicitud cs WHERE cs.idSolicitud = s.idSolicitud) AS TieneCompras,
                    (SELECT COUNT(*) FROM comprassolicitud cs WHERE cs.idSolicitud = s.idSolicitud AND cs.AvisoPendiente = 1) AS AvisosPendientes,
                    s.Estado = 'APROBADA' AND v.idVenta IS NOT NULL AND ($adelanto) AS VentaPagada
                FROM solicitudescatalogo s
                JOIN (SELECT idSolicitud, SUM(Cantidad) AS Unidades FROM detallesolicitudcatalogo GROUP BY idSolicitud) pedido
                    USING (idSolicitud)
                LEFT JOIN $vinculos sc ON sc.idSolicitud = s.idSolicitud
                LEFT JOIN contratos c ON c.idContrato = sc.idContrato
                LEFT JOIN ventas v ON v.idContrato = sc.idContrato
                WHERE s.Estado IN ('PENDIENTE', 'APROBADA')
            ), pendientes AS (
                SELECT * FROM pedidos
                WHERE (TieneCompras = 0 AND Vigente = 1) OR AvisosPendientes > 0
            )";
    }

    public function hayPedidosPendientes() {
        return (bool)$this->db->query($this->consultaPedidosPendientes() .
            " SELECT EXISTS (SELECT 1 FROM pendientes)")->fetchColumn();
    }

    // Una venta con el adelanto requerido o una compra con avisos pendientes pasa a mensajes.
    public function pedidosPorComprar(bool $paraMensajes = false) {
        $consulta = $this->db->prepare($this->consultaPedidosPendientes() .
            " SELECT *, COUNT(*) OVER () AS TotalPendientes
            FROM pendientes
            WHERE (VentaPagada = 1 OR AvisosPendientes > 0) = ?
            ORDER BY Fecha ASC, idSolicitud ASC LIMIT 5");
        $consulta->execute([(int)$paraMensajes]);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }
}
