<?php

class VencimientoBeneficios {
    public function __construct(private PDO $db) {}

    public static function hoy(): string {
        return (new DateTimeImmutable('today', new DateTimeZone('America/Lima')))->format('Y-m-d');
    }

    public static function permiteCambios(array $venta): bool {
        return empty($venta['BeneficiosVencidosEn'])
            && (empty($venta['FechaLimitePago']) || $venta['FechaLimitePago'] >= self::hoy());
    }

    // La fecha límite es inclusiva. Los productos agregados después quedan fuera del saldo de ese día.
    private function ventasPorAjustar(string $hoy, ?string $idVenta): array {
        $sql = "SELECT v.idVenta, v.PrecioTotal, v.idContrato
            FROM ventas v JOIN contratos c USING (idContrato)
            WHERE v.Estado <> 'ANULADA' AND c.Estado <> 'CANCELADO'
                AND v.FechaLimitePago < ? AND v.BeneficiosVencidosEn IS NULL
                AND EXISTS (SELECT 1 FROM detalleventa d WHERE d.idVenta = v.idVenta
                    AND (d.idDescuento IS NOT NULL OR d.idPromocion IS NOT NULL))
                AND v.PrecioTotal >
                    (SELECT COALESCE(SUM(p.Monto), 0) FROM pago p
                        WHERE p.idContrato = v.idContrato AND p.Estado = 1
                            AND p.FechaPago < DATE_ADD(v.FechaLimitePago, INTERVAL 1 DAY))
                    + (SELECT COALESCE(SUM(d.SubTotal), 0) FROM ventaalumnoadicional a
                        JOIN detalleventa d USING (idDetalleVenta) JOIN solicitudescatalogo s USING (idSolicitud)
                        WHERE d.idVenta = v.idVenta AND s.Fecha >= DATE_ADD(v.FechaLimitePago, INTERVAL 1 DAY))";
        $parametros = [$hoy];
        if ($idVenta !== null) {
            $sql .= ' AND v.idVenta = ?';
            $parametros[] = $idVenta;
        }
        $consulta = $this->db->prepare($sql);
        $consulta->execute($parametros);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    public function aplicar(?string $idVenta = null): void {
        $hoy = self::hoy();
        foreach ($this->ventasPorAjustar($hoy, $idVenta) as $pendiente) {
            $this->db->beginTransaction();
            try {
                // Compartir el bloqueo de la venta con los pagos y los cambios de productos.
                $consulta = $this->db->prepare('SELECT idVenta FROM ventas WHERE idVenta = ? FOR UPDATE');
                $consulta->execute([$pendiente['idVenta']]);
                $venta = $this->ventasPorAjustar($hoy, $pendiente['idVenta'])[0] ?? null;
                if ($venta) $this->restaurarPrecios($venta, $hoy);
                $this->db->commit();
            } catch (Throwable $error) {
                $this->db->rollBack();
                throw $error;
            }
        }
    }

    private function restaurarPrecios(array $venta, string $hoy): void {
        $idVenta = $venta['idVenta'];
        $filtro = 'idVenta = ? AND (idDescuento IS NOT NULL OR idPromocion IS NOT NULL)';
        $consulta = $this->db->prepare("SELECT SUM(COALESCE(PrecioLista, PrecioUnitario) * Cantidad - SubTotal)
            FROM detalleventa WHERE $filtro");
        $consulta->execute([$idVenta]);
        $ajuste = (int)round((float)$consulta->fetchColumn() * 100);
        $total = (int)round((float)$venta['PrecioTotal'] * 100) + $ajuste;

        // Restaurar el precio registrado en la venta, aunque el catálogo haya cambiado desde entonces.
        $this->db->prepare("UPDATE detalleventa
            SET PrecioUnitario = COALESCE(PrecioLista, PrecioUnitario), SubTotal = COALESCE(PrecioLista, PrecioUnitario) * Cantidad,
                Descuento = 0, idDescuento = NULL, idPromocion = NULL WHERE $filtro")->execute([$idVenta]);
        $this->db->prepare("UPDATE alumnoventa SET Beneficio = 'ninguno' WHERE idVenta = ?")->execute([$idVenta]);

        $consulta = $this->db->prepare('SELECT COALESCE(SUM(Monto), 0) FROM pago WHERE idContrato = ? AND Estado = 1');
        $consulta->execute([$venta['idContrato']]);
        $pagado = (int)round((float)$consulta->fetchColumn() * 100);
        $this->db->prepare('UPDATE ventas SET PrecioTotal = ?, Estado = ?, BeneficiosVencidosEn = ?, AjustePorVencimiento = ? WHERE idVenta = ?')
            ->execute([$total / 100, $pagado >= $total ? 'FINALIZADA' : 'PENDIENTE', $hoy, $ajuste / 100, $idVenta]);
    }
}
