-- Ejecutar sobre la base de ISHUME, también después de recrearla.
-- Los 10 colegios se eligieron con la matrícula publicada por nivel como referencia.
-- Se respetan los IDs existentes y solo se insertan nombres nuevos de cada tipo.
SET NAMES utf8mb4;

ALTER TABLE Colegios ADD COLUMN IF NOT EXISTS
    TipoEntidad ENUM('COLEGIO', 'INSTITUCION') NOT NULL DEFAULT 'COLEGIO';

START TRANSACTION;

SET @ultimo_centro = (SELECT COALESCE(MAX(CAST(SUBSTRING(idColegio, 4) AS UNSIGNED)), 0) FROM Colegios);

INSERT INTO Colegios (idColegio, NombreColegio, TipoEntidad)
SELECT CONCAT('CO-', LPAD(CAST(@ultimo_centro + ROW_NUMBER() OVER (ORDER BY nuevos.orden) AS UNSIGNED), 5, '0')),
       nuevos.nombre, nuevos.tipo
FROM (
    SELECT 1 AS orden, 'José Pardo y Barreda' AS nombre, 'COLEGIO' AS tipo
    UNION ALL SELECT 2, 'Andrés Avelino Cáceres', 'COLEGIO'
    UNION ALL SELECT 3, 'Santa Ana', 'COLEGIO'
    UNION ALL SELECT 4, 'John F. Kennedy', 'COLEGIO'
    UNION ALL SELECT 5, 'Melchorita Saravia', 'COLEGIO'
    UNION ALL SELECT 6, '22240 Francisco Corbetto Rocca', 'COLEGIO'
    UNION ALL SELECT 7, 'San Vicente de Paúl', 'COLEGIO'
    UNION ALL SELECT 8, 'Chinchaysuyo', 'COLEGIO'
    UNION ALL SELECT 9, '22256 San Antonio de Padua', 'COLEGIO'
    UNION ALL SELECT 10, '22237 Aurelio Moisés Flores Gonzales', 'COLEGIO'
    UNION ALL SELECT 11, 'Instituto Tecnológico Público Chincha', 'INSTITUCION'
    UNION ALL SELECT 12, 'Escuela Pedagógica San Francisco de Asís', 'INSTITUCION'
    UNION ALL SELECT 13, 'SENATI Chincha', 'INSTITUCION'
    UNION ALL SELECT 14, 'Instituto Federico Villarreal - Chincha', 'INSTITUCION'
    UNION ALL SELECT 15, 'Instituto Divina Misericordia', 'INSTITUCION'
    UNION ALL SELECT 16, 'Instituto Perú', 'INSTITUCION'
    UNION ALL SELECT 17, 'Instituto Tecnología e Informática del Sur', 'INSTITUCION'
) nuevos
WHERE NOT EXISTS (
    SELECT 1 FROM Colegios c WHERE c.NombreColegio = nuevos.nombre AND c.TipoEntidad = nuevos.tipo
);

COMMIT;
