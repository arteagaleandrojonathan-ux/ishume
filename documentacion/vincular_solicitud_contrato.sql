-- Relación entre un pedido de catálogo y su contrato escolar.
CREATE TABLE IF NOT EXISTS ContratoSolicitud (
    idSolicitud INT UNSIGNED PRIMARY KEY,
    idContrato CHAR(8) NOT NULL UNIQUE,
    FOREIGN KEY (idSolicitud) REFERENCES SolicitudesCatalogo(idSolicitud),
    FOREIGN KEY (idContrato) REFERENCES Contratos(idContrato)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
