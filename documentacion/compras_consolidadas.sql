-- Una compra puede abastecer varias solicitudes. Las cantidades de cada una se conservan por modelo.
ALTER TABLE ComprasSolicitud
    ADD COLUMN IF NOT EXISTS idLote CHAR(8) NULL,
    ADD COLUMN IF NOT EXISTS Cantidades JSON NULL,
    ADD INDEX IF NOT EXISTS idx_compras_solicitud_compra (idCompra),
    ADD INDEX IF NOT EXISTS idx_compras_solicitud_lote (idLote, idCompra);

ALTER TABLE ComprasSolicitud DROP INDEX IF EXISTS idCompra;
