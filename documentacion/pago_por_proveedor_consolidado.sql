-- El vínculo se reserva al iniciar el lote. La compra se asigna al registrar el pago de ese proveedor.
ALTER TABLE ComprasSolicitud MODIFY idCompra CHAR(8) NULL;
