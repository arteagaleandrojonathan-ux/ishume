-- Ejecutar después de importar BD_ISHUME.sql en la base de ISHUME.
-- Asignaciones del catálogo según las fichas, el historial y las confirmaciones.
-- Los modelos nuevos arrancan con costo cero. Las asignaciones previas se conservan.
START TRANSACTION;

INSERT IGNORE INTO proveedores
    (idProveedor, NombreProveedor, RazonSocial, Ruc, Telefono, Correo, Estado)
VALUES
    ('PRV-005', 'Bianca', '', '', NULL, NULL, 1);

INSERT INTO ProveedorModelo (idModelo, idProveedor, PrecioCompra)
VALUES
    -- Lalo
    ('MOD-003', 'PRV-002', 0), -- LALO-16
    ('MOD-004', 'PRV-002', 0), -- Mi Principe azul confirmado por el usuario
    ('MOD-028', 'PRV-002', 0), -- LALO-12
    ('MOD-029', 'PRV-002', 0), -- LALO-13
    ('MOD-030', 'PRV-002', 0), -- LALO-10
    ('MOD-031', 'PRV-002', 0), -- LALO-11
    ('MOD-032', 'PRV-002', 0), -- LALO-06
    ('MOD-033', 'PRV-002', 0), -- LALO-07
    ('MOD-035', 'PRV-002', 0), -- LALO-05
    ('MOD-036', 'PRV-002', 0), -- LALO-04
    ('MOD-068', 'PRV-002', 0), -- LALO-35
    ('MOD-069', 'PRV-002', 0), -- LALO-34
    ('MOD-070', 'PRV-002', 0), -- LALO-31
    ('MOD-071', 'PRV-002', 0), -- LALO-30
    ('MOD-072', 'PRV-002', 0), -- LALO-26
    ('MOD-073', 'PRV-002', 0), -- LALO-28
    ('MOD-081', 'PRV-002', 0), -- LALO-23
    ('MOD-082', 'PRV-002', 0), -- LALO-21

    -- Joselito
    ('MOD-001', 'PRV-003', 0), -- JOSELITO-19
    ('MOD-002', 'PRV-003', 0), -- JOSELITO-18
    ('MOD-005', 'PRV-003', 0), -- JOSELITO-15
    ('MOD-006', 'PRV-003', 0), -- JOSELITO-14
    ('MOD-007', 'PRV-003', 0), -- JOSELITO-05
    ('MOD-008', 'PRV-003', 0), -- JOSELITO-04
    ('MOD-037', 'PRV-003', 0), -- JOSELITO-12
    ('MOD-038', 'PRV-003', 0), -- JOSELITO-11
    ('MOD-039', 'PRV-003', 0), -- JOSELITO-13
    ('MOD-040', 'PRV-003', 0), -- JOSELITO-10
    ('MOD-057', 'PRV-003', 0), -- JOSELITO-36
    ('MOD-058', 'PRV-003', 0), -- JOSELITO-33
    ('MOD-059', 'PRV-003', 0), -- JOSELITO-34
    ('MOD-060', 'PRV-003', 0), -- JOSELITO-24
    ('MOD-064', 'PRV-003', 0), -- Class Off, asignación del catálogo anterior
    ('MOD-075', 'PRV-003', 0), -- JOSELITO-29
    ('MOD-076', 'PRV-003', 0), -- variante negra de Encajonado Reflex
    ('MOD-077', 'PRV-003', 0), -- variante blanca de Encajonado Reflex
    ('MOD-085', 'PRV-003', 0), -- JOSELITO-30

    -- Líder Book
    ('MOD-034', 'PRV-001', 0), -- familia Cuadro Box Reflex, compra C-0002
    ('MOD-041', 'PRV-001', 0), -- LIDERBOOK-03
    ('MOD-042', 'PRV-001', 0), -- LIDERBOOK-05
    ('MOD-043', 'PRV-001', 0), -- Dúo Mármol Blue, compra C-0002
    ('MOD-044', 'PRV-001', 0), -- Dúo Mármol Pink, compra C-0002
    ('MOD-045', 'PRV-001', 0), -- LIDERBOOK-07
    ('MOD-046', 'PRV-001', 0), -- LIDERBOOK-09
    ('MOD-051', 'PRV-001', 0), -- LIDERBOOK-11
    ('MOD-052', 'PRV-001', 0), -- LIDERBOOK-12
    ('MOD-053', 'PRV-001', 0), -- LIDERBOOK-13
    ('MOD-054', 'PRV-001', 0), -- LIDERBOOK-14
    ('MOD-055', 'PRV-001', 0), -- LIDERBOOK-15
    ('MOD-056', 'PRV-001', 0), -- LIDERBOOK-16
    ('MOD-074', 'PRV-001', 0), -- familia Cuadro Box Reflex, compra C-0002
    ('MOD-078', 'PRV-001', 0), -- variante roja de Cuadro Diagon Reflex, LIDERBOOK-18
    ('MOD-079', 'PRV-001', 0), -- variante verde de Cuadro Diagon Reflex, LIDERBOOK-18
    ('MOD-080', 'PRV-001', 0), -- LIDERBOOK-18
    ('MOD-083', 'PRV-001', 0), -- Dúo Mármol White, compra C-0002
    ('MOD-084', 'PRV-001', 0), -- Dúo Mármol Black, compra C-0002
    ('MOD-091', 'PRV-001', 0)  -- LIDERBOOK-20
ON DUPLICATE KEY UPDATE idModelo = ProveedorModelo.idModelo;

-- Líder Book es el único proveedor de los anuarios del catálogo.
INSERT INTO ProveedorModelo (idModelo, idProveedor, PrecioCompra)
SELECT idModelo, 'PRV-001', 0
FROM modelos
WHERE idCategoria = 'CAT-001' AND Estado = 1
ON DUPLICATE KEY UPDATE idModelo = ProveedorModelo.idModelo;

-- Los 25 cuadros asignados a Bianca van en la Fase 4.
INSERT INTO ProveedorModelo (idModelo, idProveedor, PrecioCompra)
SELECT m.idModelo, p.idProveedor, 0
FROM modelos m
JOIN proveedores p ON p.idProveedor = 'PRV-005'
    AND p.NombreProveedor = 'Bianca' AND p.Estado = 1
LEFT JOIN ProveedorModelo pm ON pm.idModelo = m.idModelo
WHERE m.idCategoria = 'CAT-002'
    AND m.Estado = 1
    AND pm.idModelo IS NULL
    AND m.idModelo IN (
        'MOD-009', 'MOD-010', 'MOD-011', 'MOD-012', 'MOD-013', 'MOD-014',
        'MOD-015', 'MOD-016', 'MOD-017', 'MOD-018', 'MOD-019', 'MOD-020',
        'MOD-021', 'MOD-022', 'MOD-023', 'MOD-024', 'MOD-025', 'MOD-026',
        'MOD-027', 'MOD-061', 'MOD-062', 'MOD-063', 'MOD-065', 'MOD-066',
        'MOD-067'
    )
ON DUPLICATE KEY UPDATE idModelo = ProveedorModelo.idModelo;

COMMIT;
