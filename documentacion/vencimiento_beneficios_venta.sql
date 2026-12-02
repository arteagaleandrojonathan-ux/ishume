-- Registra la fecha del ajuste y la diferencia aplicada al total de la venta.
ALTER TABLE Ventas
    ADD COLUMN IF NOT EXISTS BeneficiosVencidosEn DATE NULL,
    ADD COLUMN IF NOT EXISTS AjustePorVencimiento DECIMAL(10,2) NULL;
