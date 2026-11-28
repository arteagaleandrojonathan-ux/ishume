-- Cada cuadro adicional conserva su propio pedido para el proveedor.
CREATE TABLE IF NOT EXISTS VentaAlumnoAdicional (
    idDetalleVenta CHAR(8) PRIMARY KEY,
    idSolicitud INT UNSIGNED NOT NULL UNIQUE,
    Clave CHAR(32) NOT NULL UNIQUE,
    FOREIGN KEY (idDetalleVenta) REFERENCES DetalleVenta(idDetalleVenta),
    FOREIGN KEY (idSolicitud) REFERENCES SolicitudesCatalogo(idSolicitud)
) ENGINE=InnoDB;
