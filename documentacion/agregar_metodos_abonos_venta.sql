-- El código del abono de Yape se guarda aparte del número de operación histórico.
ALTER TABLE Pago ADD COLUMN IF NOT EXISTS CodigoSeguridadYape CHAR(3) NULL AFTER NumOperacion;

INSERT INTO MetodoPago (idMetodoPago, NombreMetodo)
SELECT CONCAT('MET-', LPAD(COALESCE(MAX(CAST(SUBSTRING(idMetodoPago, 5) AS UNSIGNED)), 0) + 1, 4, '0')),
    'Transferencia bancaria'
FROM MetodoPago
HAVING COUNT(CASE WHEN LOWER(NombreMetodo) IN ('transferencia', 'transferencia bancaria') THEN 1 END) = 0;
