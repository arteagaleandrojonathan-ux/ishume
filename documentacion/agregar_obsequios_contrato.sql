-- Una confirmación de obsequios por contrato de colegio.
CREATE TABLE IF NOT EXISTS ObsequiosContrato (
    idContrato CHAR(8) PRIMARY KEY,
    CantidadAlumnos INT UNSIGNED NOT NULL,
    ObsequioGrupo ENUM('FOTO_FIRMA', 'DOS_FOTOS_FIRMA', 'FOTO_FIRMA_Y_PLACA', 'DOS_PLACAS') NULL,
    Estado ENUM('PENDIENTE', 'CONFIRMADO') NOT NULL DEFAULT 'PENDIENTE',
    CONSTRAINT fk_obsequios_contrato FOREIGN KEY (idContrato) REFERENCES Contratos(idContrato),
    CONSTRAINT chk_obsequios_alumnos CHECK (CantidadAlumnos > 0),
    CONSTRAINT chk_obsequios_grupo_desde_21 CHECK (CantidadAlumnos < 21 OR ObsequioGrupo IS NOT NULL),
    CONSTRAINT chk_obsequios_confirmados CHECK (Estado <> 'CONFIRMADO' OR CantidadAlumnos >= 10)
) ENGINE=InnoDB;
