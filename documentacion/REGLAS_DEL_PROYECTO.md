# Reglas del proyecto ISHUME

## 1. Reglas técnicas

- Mantener la separación actual: rutas → controlador → modelo → vista.
- Usar PDO y consultas preparadas para valores recibidos del usuario.
- No colocar consultas SQL dentro de las vistas.
- No confiar en cálculos enviados por JavaScript: recalcular importes en PHP.
- Usar transacciones cuando una operación inserte/actualice varias tablas que deban mantenerse consistentes.
- No modificar archivos fuera del alcance solicitado.
- Antes de cambiar una regla de negocio, explicar qué otros módulos puede afectar.
- No inventar nombres de tablas, columnas, funciones, IDs o rutas.
- No guardar contraseñas, tokens ni credenciales en estos documentos.
- Probar cada cambio y anotar el resultado real.

## 2. Inventario y stock

- `modelos.Cantidad` representa el stock actual del modelo.
- Las bajas de inventario registran motivo y cantidad en `BajasInventario` y descuentan esa cantidad del stock.
- El listado principal de inventario muestra modelos activos (`Estado = true`).
- Las operaciones que descuenten stock deben impedir que la cantidad resulte negativa.
- Las compras aumentan stock; las ventas/entregas y anulaciones deben aplicar movimientos coherentes y trazables.

## 3. Compras

- Una compra pertenece a un proveedor.
- Una compra consolidada puede abastecer varias solicitudes. Conserva las unidades por solicitud y se confirma un solo aviso por proveedor.
- En Abastecimiento, abrir el chat habilita el pago de ese proveedor en compra normal y consolidada. Se registran los totales cotizados de los tipos presentes. Se paga el total de cuadros y se admite un abono hasta el total de anuarios. El saldo se consulta en Compras.
- Las compras con importe inicial registrado y saldo admiten nuevos abonos. Cada abono debe ser positivo y no superar el saldo vigente. El dashboard lo cuenta en el mes en que se registra.
- El pedido original requiere pagos vigentes por al menos el 50 % de su importe para pagar al proveedor. Los adicionales comparten la compra pendiente de la misma venta y conservan su vínculo individual. Tras el pago al proveedor, los nuevos adicionales generan otro pedido.
- Los modelos del proveedor conservan la asignación y el nombre de catálogo. El costo se registra con la compra, según la cotización. Los subtotales distribuyen cada importe cotizado entre las unidades de su tipo.
- En Abastecimiento, el pedido se considera realizado al registrar el pago de todos sus proveedores. Un aviso de WhatsApp puede quedar pendiente de enviar después de ese pago.
- Una compra puede tener varios detalles/productos.
- El subtotal se calcula con cantidad × precio de compra en el servidor.
- Al registrar una compra, el stock aumenta según las cantidades de sus detalles.
- La anulación puede ser parcial o total, por líneas de detalle.
- Para anular, se requiere motivo y se debe verificar que el stock disponible permita revertir las unidades que ingresaron.
- La anulación debe conservar el importe exacto asociado a las líneas anuladas; no se debe perder la trazabilidad económica al recalcular totales.
- Los cambios de compra, detalle y stock deben ser atómicos mediante transacción.

## 4. Contratos y clientes

- Al registrar un contrato se crea un **cliente nuevo**; no se debe convertir el flujo en selección de un cliente existente sin una decisión explícita.
- El colegio se busca por nombre; si no existe, se permite registrar uno nuevo.
- La provincia determina los distritos disponibles.
- El contrato contempla evento, servicio, fecha del evento, dirección, provincia/distrito y condiciones.
- El registro de cliente, contrato y pago inicial debe ser consistente: si falla una parte, se revierte toda la operación.
- Los datos de adelanto y método de pago deben validarse antes de registrar el pago.

## 5. Ventas, promociones y descuentos

Reglas de negocio definidas previamente para orientar el desarrollo; confirmar si se actualizan antes de implementarlas:

- ISHUME vende cuadros y anuarios.
- En el combo de anuario + cuadro, cada cuadro seleccionado cuesta S/ 90 y cada anuario conserva su precio. La cantidad de combos se limita a los anuarios de la venta.
- Cada alumno elige sin beneficio, descuento de provincia o combo. El mismo alumno debe tener un cuadro y un anuario asignados para elegir el combo. Los productos sin alumno se cobran al precio de lista.
- El descuento provincial corresponde a S/ 15 por alumno en Chincha y S/ 5 por alumno en Pisco, según el distrito del contrato. Se aplica una vez al importe de cada alumno que lo elige.
- La elección se guarda en `AlumnoVenta` y el detalle registra su ajuste. Al editar un beneficio se conserva el precio de lista de la venta y se valida que el total cubra los pagos vigentes.
- La fecha límite de pago incluye todo el día en hora de Lima. Si al terminar el día quedan importes por pagar, se revocan los beneficios y se restaura el precio de lista guardado. Se conservan los pagos y las unidades. Una prórroga posterior al ajuste no recupera los beneficios.
- Los productos agregados después del plazo se cobran al precio de lista. Para decidir el vencimiento se compara el total exigible en esa fecha con los pagos registrados hasta entonces.
- Si un alumno se retira, los productos ya registrados conservan su cobro y su lugar en el pedido al proveedor.
- Al añadir un cuadro o anuario a un alumno existente, se registra el motivo y se genera su pedido adicional. El importe se suma al saldo o se registra como pago en la misma transacción.
- Las compras y los pagos simulados/registrados en el sistema son procesos separados. No asumir integración real con Yape, tarjetas u otra pasarela de pago.

- El mínimo para recibir cuadro foto firma es 10 alumnos por aula. Las aulas con 10 a 19 tienen un cuadro confirmado. Desde 20 se consulta la placa. El colegio puede quedarse con el cuadro foto firma, elegir dos cuadros, elegir un cuadro y una placa o sustituir el cuadro por dos placas.
- «No cumplen» reúne las aulas con menos de 10 alumnos en «Cuadro foto firma» y las aulas de 10 a 19 con cuadro foto firma en «Placas». El resumen lista todos los contratos con su estado de obsequios.
- En «Confirmados», la pestaña «Cuadro foto firma» lista las aulas con cuadros y sin placa. «Placas» lista las aulas con placas, incluido el obsequio combinado de placa y cuadro. Los obsequios confirmados se consultan en modo de solo lectura.
- En «Por revisar» se distingue entre una placa por consultar y la respuesta «No quiere la placa». La elección se conserva al volver a abrir el registro.
- Una vez registrada la venta, Obsequios usa el total de cuadros vendidos. La cantidad se actualiza al agregar un alumno en Detalle de venta. Los contratos sin cantidad quedan en «Pendientes».

## 6. Anulaciones y pagos

- El pago inicial y los abonos de una venta admiten efectivo, Yape y transferencia bancaria. Yape requiere un código de seguridad de tres dígitos. La transferencia requiere que la persona que registra el pago confirme el ingreso en la cuenta receptora.
- Las anulaciones deben dejar motivo, fecha y relación con el registro original.
- Revertir una operación no significa borrar su historial.
- Antes de cambiar el estado de una compra, venta, contrato o pago, determinar el impacto en stock, total, saldo y reportes.
- No asumir que anular una compra equivale a registrar un pago real o un reembolso bancario: esa operación debe modelarse según la regla contable que se defina.

## 7. Forma de trabajo entre asistentes

- Al iniciar una sesión, leer `PROJECT_CONTEXT.md`, `PENDIENTES.md`, `REGLAS_DEL_PROYECTO.md` y los últimos cambios de `CHANGELOG.md`.
- Trabajar sobre la versión actual del repositorio, no sobre una copia antigua.
- No editar simultáneamente el mismo archivo en Claude y ChatGPT sin sincronizar.
- Explicar qué archivo se modificará, qué cambio se hará y qué impacto tendrá.
- Al terminar, actualizar `CHANGELOG.md` y `PENDIENTES.md`; actualizar el contexto o las reglas si cambió la arquitectura o una decisión.
- Diferenciar siempre entre código escrito, código probado y funcionalidad terminada.
