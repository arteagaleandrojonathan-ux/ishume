-- Coincidencias visuales entre el inventario y las fichas de los proveedores.
-- El código al final de cada fila identifica la ficha comparada.
-- Los modelos nuevos arrancan con costo cero. Las asignaciones previas se conservan.

INSERT INTO ProveedorModelo (idModelo, idProveedor, PrecioCompra)
VALUES
    -- Lalo
    ('MOD-003', 'PRV-002', 0), -- LALO-16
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
    ('MOD-075', 'PRV-003', 0), -- JOSELITO-29
    ('MOD-085', 'PRV-003', 0), -- JOSELITO-30

    -- Líder Book
    ('MOD-041', 'PRV-001', 0), -- LIDERBOOK-03
    ('MOD-042', 'PRV-001', 0), -- LIDERBOOK-05
    ('MOD-045', 'PRV-001', 0), -- LIDERBOOK-07
    ('MOD-046', 'PRV-001', 0), -- LIDERBOOK-09
    ('MOD-051', 'PRV-001', 0), -- LIDERBOOK-11
    ('MOD-052', 'PRV-001', 0), -- LIDERBOOK-12
    ('MOD-053', 'PRV-001', 0), -- LIDERBOOK-13
    ('MOD-054', 'PRV-001', 0), -- LIDERBOOK-14
    ('MOD-055', 'PRV-001', 0), -- LIDERBOOK-15
    ('MOD-056', 'PRV-001', 0), -- LIDERBOOK-16
    ('MOD-080', 'PRV-001', 0), -- LIDERBOOK-18
    ('MOD-091', 'PRV-001', 0)  -- LIDERBOOK-20
ON DUPLICATE KEY UPDATE idModelo = ProveedorModelo.idModelo;
