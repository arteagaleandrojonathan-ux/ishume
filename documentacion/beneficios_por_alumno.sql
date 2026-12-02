-- Guardar los alumnos y el precio de lista usado al registrar cada venta.
CREATE TABLE IF NOT EXISTS AlumnoVenta (
    idAlumnoVenta INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    idVenta CHAR(8) NOT NULL,
    NombreCompleto VARCHAR(201) NOT NULL,
    Beneficio ENUM('ninguno', 'provincia', 'combo') NOT NULL DEFAULT 'ninguno',
    CONSTRAINT fk_alumno_venta FOREIGN KEY (idVenta) REFERENCES Ventas(idVenta)
) ENGINE=InnoDB;

ALTER TABLE DetalleVenta
    ADD COLUMN IF NOT EXISTS idAlumnoVenta INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS PrecioLista DECIMAL(10,2) NULL;

ALTER TABLE DetalleVenta
    ADD CONSTRAINT fk_detalleventa_alumno FOREIGN KEY IF NOT EXISTS (idAlumnoVenta) REFERENCES AlumnoVenta(idAlumnoVenta);
