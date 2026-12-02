-- Historial de pagos posteriores al registro de una compra.
CREATE TABLE IF NOT EXISTS AbonosCompra (
    idAbonoCompra INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    idCompra CHAR(8) NOT NULL,
    FechaAbono DATETIME NOT NULL,
    Monto DECIMAL(10,2) NOT NULL,
    MetodoPago VARCHAR(20) NOT NULL,
    ClaveRegistro CHAR(32) NOT NULL,
    UNIQUE KEY uq_abono_compra_registro (idCompra, ClaveRegistro),
    CONSTRAINT fk_abono_compra FOREIGN KEY (idCompra) REFERENCES Compras(idCompra),
    CONSTRAINT chk_abono_compra_monto CHECK (Monto > 0),
    CONSTRAINT chk_abono_compra_metodo CHECK (MetodoPago IN ('efectivo', 'yape', 'transferencia'))
) ENGINE=InnoDB;
