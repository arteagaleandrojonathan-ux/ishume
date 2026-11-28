-- Guarda los detalles que el representante añade a su solicitud de cotización.
ALTER TABLE SolicitudesCatalogo
    ADD COLUMN IF NOT EXISTS Observacion VARCHAR(500) NULL AFTER GradoSeccion;
