-- Beneficios de venta. Los valores existentes se pueden administrar desde la base.
INSERT INTO Promociones (idPromocion, NombrePromo, PrecioEspecial, Descripcion, TipoPromocion, Estado)
VALUES ('PROM-001', 'Combo anuario + cuadro', 90.00, 'Un cuadro elegible a precio especial por cada anuario', 'COMBO_ANUARIO_CUADRO', 1)
ON DUPLICATE KEY UPDATE idPromocion = VALUES(idPromocion);

INSERT INTO Descuentos (idDescuento, idProvincia, Nombre, TipoDescuento, ValorDescuento, Estado) VALUES
    ('DSC-0001', 'PRO-0002', 'Descuento de Chincha', 'PROVINCIA_VENTA', 15.00, 1),
    ('DSC-0002', 'PRO-0003', 'Descuento de Pisco', 'PROVINCIA_VENTA', 5.00, 1)
ON DUPLICATE KEY UPDATE idDescuento = VALUES(idDescuento);
