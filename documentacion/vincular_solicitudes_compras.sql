-- Relaciona cada modelo del catálogo de clientes con su proveedor habitual.
CREATE TABLE IF NOT EXISTS ProveedorModelo (
    idModelo CHAR(7) PRIMARY KEY,
    idProveedor CHAR(8) NOT NULL,
    PrecioCompra DECIMAL(10,2) NOT NULL DEFAULT 0 CHECK (PrecioCompra >= 0),
    FOREIGN KEY (idModelo) REFERENCES modelos(idModelo),
    FOREIGN KEY (idProveedor) REFERENCES proveedores(idProveedor)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Guarda una compra por proveedor y evita volver a registrar la misma solicitud.
CREATE TABLE IF NOT EXISTS ComprasSolicitud (
    idSolicitud INT UNSIGNED NOT NULL,
    idProveedor CHAR(8) NOT NULL,
    idCompra CHAR(8) NOT NULL,
    idLote CHAR(8) NULL,
    Cantidades JSON NULL,
    PRIMARY KEY (idSolicitud, idProveedor),
    KEY idx_compras_solicitud_compra (idCompra),
    KEY idx_compras_solicitud_lote (idLote, idCompra),
    FOREIGN KEY (idSolicitud) REFERENCES SolicitudesCatalogo(idSolicitud),
    FOREIGN KEY (idProveedor) REFERENCES proveedores(idProveedor),
    FOREIGN KEY (idCompra) REFERENCES Compras(idCompra)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
