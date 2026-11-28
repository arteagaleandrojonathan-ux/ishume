-- Ejecutar después de las asignaciones de proveedor del catálogo.
-- Carga los nombres de las fichas identificadas. Conserva los nombres ya editados.
SET NAMES utf8mb4;

ALTER TABLE ProveedorModelo ADD COLUMN IF NOT EXISTS NombreCatalogo VARCHAR(150) NULL;

UPDATE ProveedorModelo pm
JOIN (
    SELECT 'MOD-003' AS modelo, 'PRV-002' AS proveedor, 'Mi dulce princesa' AS nombre
    UNION ALL SELECT 'MOD-028', 'PRV-002', 'Rosado perlado'
    UNION ALL SELECT 'MOD-029', 'PRV-002', 'Azul acero'
    UNION ALL SELECT 'MOD-030', 'PRV-002', 'Lila princesa'
    UNION ALL SELECT 'MOD-031', 'PRV-002', 'Azul príncipe'
    UNION ALL SELECT 'MOD-032', 'PRV-002', 'Mi princesa Kpop (pág. 6)'
    UNION ALL SELECT 'MOD-033', 'PRV-002', 'Mi príncipe Roblox (pág. 7)'
    UNION ALL SELECT 'MOD-035', 'PRV-002', 'Piedra sinterizada azul'
    UNION ALL SELECT 'MOD-036', 'PRV-002', 'Piedra sinterizada rosada'
    UNION ALL SELECT 'MOD-068', 'PRV-002', 'Dorado (pág. 35)'
    UNION ALL SELECT 'MOD-069', 'PRV-002', 'Textura cuero azul (pág. 34)'
    UNION ALL SELECT 'MOD-070', 'PRV-002', 'Textura cuero beige (pág. 31)'
    UNION ALL SELECT 'MOD-071', 'PRV-002', 'Madera gold (pág. 30)'
    UNION ALL SELECT 'MOD-072', 'PRV-002', 'Sinterizado blanco (pág. 26)'
    UNION ALL SELECT 'MOD-073', 'PRV-002', 'Sinterizado negro (pág. 28)'
    UNION ALL SELECT 'MOD-081', 'PRV-002', 'Piedra sinterizada negro (pág. 23)'
    UNION ALL SELECT 'MOD-082', 'PRV-002', 'Piedra sinterizada blanca (pág. 21)'
    UNION ALL SELECT 'MOD-001', 'PRV-003', 'Unicornio (pág. 19)'
    UNION ALL SELECT 'MOD-002', 'PRV-003', 'Príncipes (pág. 18)'
    UNION ALL SELECT 'MOD-005', 'PRV-003', 'Unicornio (pág. 15)'
    UNION ALL SELECT 'MOD-006', 'PRV-003', 'Príncipes (pág. 14)'
    UNION ALL SELECT 'MOD-007', 'PRV-003', 'Unicornio (pág. 5)'
    UNION ALL SELECT 'MOD-008', 'PRV-003', 'Avengers (pág. 4)'
    UNION ALL SELECT 'MOD-037', 'PRV-003', 'Roblox caballeros'
    UNION ALL SELECT 'MOD-038', 'PRV-003', 'Princesas Disney'
    UNION ALL SELECT 'MOD-039', 'PRV-003', 'Guerreras K-pop (pág. 13)'
    UNION ALL SELECT 'MOD-040', 'PRV-003', 'Avengers (pág. 10)'
    UNION ALL SELECT 'MOD-057', 'PRV-003', 'Mi graduación (pág. 36)'
    UNION ALL SELECT 'MOD-058', 'PRV-003', 'Académico'
    UNION ALL SELECT 'MOD-059', 'PRV-003', 'Mi promo (pág. 34)'
    UNION ALL SELECT 'MOD-060', 'PRV-003', 'Mi promo (pág. 24)'
    UNION ALL SELECT 'MOD-075', 'PRV-003', 'Reflex blue'
    UNION ALL SELECT 'MOD-085', 'PRV-003', 'Reflex white'
    UNION ALL SELECT 'MOD-041', 'PRV-001', 'Cuadro Diagon Reflex (pág. 3)'
    UNION ALL SELECT 'MOD-042', 'PRV-001', 'Cuadro Diagon Reflex (pág. 5)'
    UNION ALL SELECT 'MOD-045', 'PRV-001', 'Cuadro Book Secret (pág. 7)'
    UNION ALL SELECT 'MOD-046', 'PRV-001', 'Cuadro Book Secret (pág. 9)'
    UNION ALL SELECT 'MOD-051', 'PRV-001', 'Book Diagon Premium (pág. 11)'
    UNION ALL SELECT 'MOD-052', 'PRV-001', 'Book Diagon Premium (pág. 12)'
    UNION ALL SELECT 'MOD-053', 'PRV-001', 'Book White Holografiado (pág. 13)'
    UNION ALL SELECT 'MOD-054', 'PRV-001', 'Book White Holografiado (pág. 14)'
    UNION ALL SELECT 'MOD-055', 'PRV-001', 'Book Premium Holografiado (pág. 15)'
    UNION ALL SELECT 'MOD-056', 'PRV-001', 'Book Premium Holografiado (pág. 16)'
    UNION ALL SELECT 'MOD-078', 'PRV-001', 'Cuadro Diagon Reflex (pág. 18) · rojo'
    UNION ALL SELECT 'MOD-079', 'PRV-001', 'Cuadro Diagon Reflex (pág. 18) · verde'
    UNION ALL SELECT 'MOD-080', 'PRV-001', 'Cuadro Diagon Reflex (pág. 18)'
    UNION ALL SELECT 'MOD-091', 'PRV-001', 'Cuadro Book Secret (pág. 20)'
) fichas ON fichas.modelo = pm.idModelo AND fichas.proveedor = pm.idProveedor
SET pm.NombreCatalogo = fichas.nombre
WHERE pm.NombreCatalogo IS NULL OR pm.NombreCatalogo = '';

-- Completar los nombres que siguen vacíos con el nombre del catálogo de ISHUME.
UPDATE ProveedorModelo pm
JOIN modelos m USING (idModelo)
SET pm.NombreCatalogo = m.NombreMaterial
WHERE COALESCE(pm.NombreCatalogo, '') REGEXP '^[[:space:]]*$'
  AND m.NombreMaterial NOT REGEXP '^[[:space:]]*$';
