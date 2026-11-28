-- Agrega el seguimiento de WhatsApp a las compras de solicitudes.
-- Las compras anteriores conservan su estado. El aviso se habilita al registrar nuevos pagos.
ALTER TABLE ComprasSolicitud
    ADD COLUMN IF NOT EXISTS AvisoPendiente BOOLEAN NOT NULL DEFAULT FALSE,
    ADD COLUMN IF NOT EXISTS CodigoSeguridadYape CHAR(3) NULL;
