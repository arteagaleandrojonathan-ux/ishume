-- Registrar a Bianca y asignarle los cuadros que estaban por confirmar.
-- Los datos fiscales y de contacto quedan pendientes.
START TRANSACTION;

INSERT IGNORE INTO proveedores
    (idProveedor, NombreProveedor, RazonSocial, Ruc, Telefono, Correo, Estado)
VALUES
    ('PRV-005', 'Bianca', '', '', NULL, NULL, 1);

-- Conservar el proveedor y el costo de los modelos que ya tienen una asignación.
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
