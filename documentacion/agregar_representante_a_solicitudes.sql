-- Ejecutar sobre la base compartida por Solicitudes e ISHUME.
ALTER TABLE SolicitudesCatalogo
    ADD COLUMN IF NOT EXISTS Apellidos VARCHAR(100) NULL AFTER Nombre,
    ADD COLUMN IF NOT EXISTS Telefono VARCHAR(20) NULL AFTER Apellidos,
    ADD COLUMN IF NOT EXISTS TipoSolicitud ENUM('COLEGIO', 'INSTITUCION') NOT NULL DEFAULT 'COLEGIO' AFTER Telefono,
    MODIFY COLUMN Colegio VARCHAR(150) NULL;
