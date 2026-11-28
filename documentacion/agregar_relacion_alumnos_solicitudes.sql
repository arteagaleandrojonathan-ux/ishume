-- Ejecutar sobre la base que comparten ISHUME y Solicitudes.
ALTER TABLE SolicitudesCatalogo
    ADD COLUMN IF NOT EXISTS RelacionAlumnos JSON NULL AFTER Observacion;
