-- Ejecutar una vez sobre la base de pruebas con AnularCompras y Ventas.MotivoAnulacion.
USE BD_ISHUME_1;

START TRANSACTION;

DELETE FROM AnularCompras;
SELECT ROW_COUNT() AS HistorialComprasEliminado;

-- El stock de estas líneas ya fue revertido cuando se anularon.
DELETE d FROM DetalleCompra d
INNER JOIN Compras c ON c.idCompra = d.idCompra
WHERE c.Estado = 0 OR d.Estado = 0;
SELECT ROW_COUNT() AS DetallesEliminados;

DELETE FROM Compras WHERE Estado = 0;
SELECT ROW_COUNT() AS ComprasEliminadas;

COMMIT;

ALTER TABLE AnularCompras
    DROP FOREIGN KEY fk_anularcompras_detalle,
    DROP FOREIGN KEY fk_anularcompras_compra,
    DROP PRIMARY KEY,
    DROP COLUMN idAnulacion,
    DROP COLUMN idCompra,
    DROP COLUMN idDetalleCompra,
    ADD COLUMN idVenta CHAR(8) PRIMARY KEY FIRST,
    MODIFY COLUMN FechaAnulacion DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
    MODIFY COLUMN Motivo VARCHAR(255) NULL,
    ADD CONSTRAINT fk_anularventas_venta FOREIGN KEY (idVenta) REFERENCES Ventas(idVenta);

RENAME TABLE AnularCompras TO AnularVentas;

-- La fecha de anulaciones antiguas nunca se guardó.
INSERT INTO AnularVentas (idVenta, FechaAnulacion, Motivo)
SELECT idVenta, NULL, MotivoAnulacion FROM Ventas WHERE Estado = 'ANULADA';
SELECT ROW_COUNT() AS AnulacionesVentasMigradas;

ALTER TABLE Ventas DROP COLUMN MotivoAnulacion;
