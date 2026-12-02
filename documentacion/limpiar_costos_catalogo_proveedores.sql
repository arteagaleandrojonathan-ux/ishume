-- Las cotizaciones se guardan con cada compra. Conservar las asignaciones y el historial de Compras.
UPDATE ProveedorModelo SET PrecioCompra = 0.00 WHERE PrecioCompra <> 0.00;
