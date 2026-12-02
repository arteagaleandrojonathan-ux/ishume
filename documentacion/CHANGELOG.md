# Registro de cambios

## Conexión de Abastecimiento a HelioHost

- El panel puede leer su conexión desde `C:/xampp/ishume-panel.local.php`. Para conectarse fuera del equipo verifica el certificado del servidor y que MariaDB confirme el cifrado de la sesión.
- Las consultas de los modelos usan los nombres en minúsculas del respaldo importado en Plesk, de acuerdo con la configuración de tablas de MariaDB.
- Se verificaron diez rutas del panel con una restauración local del respaldo y el aviso que aparece con una configuración remota incompleta.
- Se activó la conexión cifrada a `joni_ishume` y se comprobó que la bandeja de Abastecimiento carga en XAMPP.

## Búsqueda rápida por colegio

- Inicio busca por palabras parciales, sin distinguir mayúsculas ni tildes. Cuando no hay coincidencias directas, admite una errata sencilla en una palabra del nombre.
- Cada colegio muestra sus contratos por aula, con acceso a la venta y a las compras vinculadas. Las compras consolidadas se muestran una vez por contrato e incluyen los vínculos de pedidos adicionales.
- Se verificaron la búsqueda y los enlaces en XAMPP y Chrome a 375 px. La prueba con datos en memoria confirmó que varias aulas de un mismo colegio conservan sus propios vínculos.

## Cotización y pago por proveedor

- El panel muestra primero los totales cotizados, con el campo al lado de cada etiqueta. Al completar la cotización se habilita el método de pago y se llena el importe total de cuadros. El saldo corresponde a los anuarios.
- Se probó el panel de Abastecimiento en Chrome con pedidos simulados de cuadros, anuarios y ambos tipos, incluido el diseño a 375 px. Se comprobaron en PHP los importes resultantes y el rechazo de abonos excesivos.
- Se retiraron los costos fijos del catálogo y el campo de Configuración. Desde Abastecimiento se ingresa lo cotizado para cada proveedor al registrar el pago.
- La compra normal y la consolidada comparten el panel. Los cuadros se pagan completos, los anuarios admiten un abono y el número y el espacio del QR aparecen al elegir Yape.
- Se verificaron los pagos de varios proveedores, los abonos posteriores y el saldo negativo en el dashboard con una copia de MariaDB y un navegador.

## Precios de compra de Líder Book

- Se cargaron 11 costos unitarios de cuadros de la lista de precios 2026 de Líder Book, sin IGV. Box Réflex cuesta S/ 62.00, Diagon Réflex S/ 67.00 y Dúo Mármol Réflex S/ 69.00.

## Vencimiento de beneficios y revisión de obsequios

- Las ventas con saldo al cierre de la fecha límite recuperan el precio de lista guardado para los productos con descuento o combo. El detalle muestra el ajuste y conserva los cobros. Los adicionales posteriores al plazo se cobran a precio de lista.
- Un pago inicial que cubre el importe deja la venta finalizada. Se corrigió la reapertura de un obsequio pendiente con la respuesta «No quiere la placa».
- Las pruebas en una copia de MariaDB y en Chromium cubrieron pagos a tiempo y tardíos, adicionales por alumno, el pedido al proveedor y las opciones de placas.

## Costos del catálogo en Abastecimiento

- Se retiró la edición de costos del pedido. La compra normal lee el costo unitario del catálogo del proveedor y habilita el pago cuando están disponibles todos los precios requeridos.

## Pedidos originales y adicionales en Abastecimiento

- «Falta pedir» agrupa los adicionales de una venta con su pedido original mientras sigan pendientes de compra. La bandeja distingue su origen y muestra la venta asociada. En un lote consolidado, el adicional se incorpora al proveedor que todavía tiene un pago pendiente en esa venta.
- Los costos unitarios faltantes se pueden guardar desde el pedido antes de alcanzar el adelanto requerido. Registrar el pago al proveedor mueve el pedido a «Pedidos realizados» y conserva el aviso de WhatsApp disponible.
- Se verificaron la compra agrupada, el reparto por solicitud y el adicional posterior al pago con una copia temporal.

## Relación de alumnos y productos adicionales

- El PDF muestra el modelo y su foto junto a los alumnos, cantidad, precio unitario y subtotal. Agrupa los nombres que comparten un precio y muestra el total de la venta.
- En el borrador, el panel muestra los nombres de los productos y permite recuperar alumnos retirados. El alta de un alumno nuevo sigue en Detalle de venta.
- El detalle permite agregar un cuadro o anuario faltante con motivo y sumar su importe al saldo o registrar el pago. Se verificaron ambos caminos y la confirmación de venta en una copia temporal.

## Promoción o descuento por alumno

- Registrar venta permite asignar un cuadro y un anuario a cada alumno. El combo fija el cuadro en S/ 90 y conserva el precio del anuario. El descuento de provincia se aplica a cada alumno que lo elige.
- Una venta admite distintas elecciones entre alumnos. El detalle permite editarlas con el precio de lista registrado y valida el nuevo total contra lo ya cobrado. Las ventas anteriores conservan sus importes.
- Se verificaron los importes de Chincha y Pisco, el adelanto, la edición, la relación por modelo y el pedido adicional en una base temporal.

## Presentación del detalle de compra

- El total, lo pagado y el saldo ocupan el ancho del panel. El proveedor, la fecha y las observaciones se muestran juntos. El historial y los productos usan tablas compactas.
- El panel se centra junto al menú y mantiene visibles las acciones al desplazarse. Se comprobó en Chrome en escritorio, tablet y celular.

## Abonos de compras registradas

- El detalle de una compra muestra el total, lo pagado y el saldo. El historial reúne el pago inicial y los abonos con fecha, método e importe.
- El botón «Registrar abono» está disponible mientras exista saldo. Se probaron los abonos parciales, la liquidación, el bloqueo de reenvíos y los límites con compras temporales en Chrome. El dashboard suma cada abono en el mes de registro.
- Se instaló `AbonosCompra` en la base local y se incorporó al esquema inicial.

## Resumen y confirmaciones de Obsequios

- El resumen muestra todos los contratos en una tabla con buscador. Los eventos y las instituciones aparecen como «No aplica». Los contratos cancelados y las ventas anuladas tienen su propio estado.
- «Confirmados» reúne dos pestañas. «Cuadro foto firma» muestra las aulas con uno o dos cuadros sin placa. «Placas» muestra las aulas con placas solas o con placa y cuadro foto firma.
- «Pendientes» explica que falta registrar la cantidad de alumnos. Se comprobaron la búsqueda, las pestañas y el panel de gestión en Chrome, además de los estados con tablas temporales.

## Pago de compras consolidadas por proveedor

- Cada proveedor conserva su PDF y habilita «Pagar» después de abrir su WhatsApp. El panel registra el total cotizado, el pago confirmado y el método. Yape muestra el teléfono y el espacio para configurar su QR.
- El primer pago reserva los demás proveedores del lote. Cada pedido pasa a «Pedidos realizados» al registrar los pagos de sus proveedores. En Compras, el saldo determina si aparece «Pago pendiente» o «Pagada».
- Se verificaron en Chrome los tres métodos, el PDF del lote, el bloqueo de pagos duplicados y los límites del importe con una base de prueba.

## Limpieza de código

- Se retiraron el script de anulación de compras que ya no se cargaba y los estilos de controles sustituidos en Compras, Contratos y Ventas.
- Se eliminaron funciones sin llamadas y se dejó de escribir el volcado del formulario de contratos. El validador de Inventario se carga al abrir la edición de un modelo.
- Se retiró de Inventario la referencia a un botón de cancelación que ya no existe en el panel de baja.

## Búsqueda de ventas

- Ventas permite buscar por nombre de colegio y combinar la búsqueda con el filtro de estado. Se verificaron las coincidencias sin tilde y la limpieza del campo.

## Alumnos adicionales en ventas

- Detalle de venta permite agregar un alumno con nombres, apellidos y un cuadro elegido por foto. El importe se suma a la venta existente y el abono es opcional.
- El adicional tiene su propio pedido en «Falta pedir». La relación de alumnos incluye los nombres y modelos agregados. Obsequios usa la cantidad de cuadros de la venta como dato de solo lectura.
- Se verificaron el guardado, la prevención de un envío duplicado, el saldo, la relación PDF y los pedidos separados con una base temporal. La tabla se instaló en la base local.

## Obsequios por contrato escolar

- Las secciones de Obsequios incluyen un botón visible para volver al resumen. La descripción de «No cumplen» ocupa su propia línea y los accesos permanecen alineados con el título.

- El menú lateral tiene una entrada de Obsequios. El encabezado reúne los accesos a «No cumplen», «Por revisar» y «Placas confirmadas» y conserva la búsqueda al cambiar de sección.

- Las aulas con menos de 10 alumnos se consultan en «No cumplen → Cuadro foto firma». «No cumplen → Placas» muestra las aulas de 10 a 19 alumnos con cuadro foto firma.

- «Obsequios | Resumen» muestra los contratos por aula, el enlace Contrato y el WhatsApp del coordinador. Los tres filtros cuentan colegios con solo cuadro foto firma, solo placas o ambos obsequios confirmados.
- «No cumplen» separa aulas con menos de 10 alumnos para cuadro foto firma y menos de 20 para placas. El resumen también muestra las aulas de menos de 10 en su propia tabla.
- Gestionar pregunta primero si el colegio quiere placa. Dos placas sustituyen el cuadro foto firma. Se verificaron las cuatro respuestas, los límites y los filtros en Chrome con datos temporales.

- Las elecciones con placa salen de «Confirmados» y pasan a «Placas confirmadas». Los obsequios confirmados son de solo lectura y el servidor rechaza cambios posteriores. Se comprobó el bloqueo desde el listado y al guardar directamente.

- Cada acceso lateral muestra sus dos pestañas. Obsequios reúne «Resumen» y «No cumple». Por revisar reúne «Por revisar» y «Pendientes». Placas confirmadas reúne «Confirmados» y «Placas confirmadas».

- «Gestionar» abre un panel centrado con el fondo oscurecido. El panel conserva el filtro al cerrarse y muestra los errores de validación junto al formulario. Se verificó el cierre y el desplazamiento en celular.

- Obsequios muestra una tabla por colegio y aula con portarretratos, cuadros foto firma y placas. El menú lateral incluye accesos a «Por revisar» y «Placas confirmadas».
- Desde 21 alumnos, cada aula tiene un cuadro foto firma incluido. La pestaña de placas reúne las elecciones confirmadas que incluyen una placa y puede usarse como base para su relación en PDF. Se probó el filtro, la edición de la respuesta y el desplazamiento en celular.

- Se retiraron las preguntas del combo y del descuento provincial de Obsequios. Las pestañas se muestran en el orden «Por revisar», «Pendientes», «No cumple» y «Confirmados».

- La búsqueda por colegio se mantiene entre pestañas. Hasta 10 alumnos, el aula queda en «No cumple». De 11 a 20, los portarretratos quedan confirmados automáticamente. Desde 21, la elección del aula queda «Por revisar» y se puede confirmar después. «Pendientes» reúne los contratos cuya cantidad falta registrar.
- Se verificaron la búsqueda con y sin tilde, los límites de 10/11 y 20/21 y el guardado en Chrome con datos temporales. La actualización ya está aplicada en MariaDB local.

- El menú incorpora Obsequios con bandejas de pendientes, confirmados y contratos por revisar. Desde 10 alumnos se calcula un portarretrato por alumno. Desde 20 se ofrece un cuadro foto firma inicial y se puede elegir otra combinación.
- La cantidad inicial sale de la relación de alumnos o de los cuadros de la venta. El personal puede corregir la cantidad y guardar la elección y su estado en `ObsequiosContrato`.
- Se verificaron los límites, las combinaciones y la edición en Chrome y MariaDB. La tabla se instaló en la base local.
- Obsequios incluye preguntas desplegables sobre el combo anuario + cuadro y el descuento provincial. El aviso de elegibilidad aparece cuando la cantidad registrada queda por debajo de 10. Se comprobó el cambio de 9 a 10 en Chrome.

## Pago inicial de ventas

- Registrar venta permite Efectivo, Yape con código de seguridad de tres dígitos y Transferencia bancaria con confirmación manual del abono.
- El formulario vuelve a pedir confirmación si cambia el monto de una transferencia. Se verificaron los tres métodos y el registro de un abono adicional en Chrome y MariaDB con datos temporales.

## Promociones y descuentos en ventas

- El resumen permite elegir un solo beneficio por venta antes del adelanto. El descuento provincial se aplica una vez al total de cuadros. El combo fija cada cuadro seleccionado en S/ 90 y requiere un anuario por combo.
- El resumen de venta y el panel de pago tienen áreas desplazables para listas largas y mantienen sus acciones accesibles.
- El dashboard muestra los cierres mensuales del año seleccionado.
- El dashboard muestra el ahorro por promociones y descuentos de las ventas vigentes en el acumulado anual y en las cifras por mes.

## PDF de pedido para proveedores

- Compra normal y Compra consolidada permiten descargar una relación por proveedor antes de pagarle. El PDF reúne las fotos, los nombres del catálogo del proveedor y las cantidades del pedido.
- Desde la relación se puede abrir el chat con un mensaje para consultar disponibilidad y descuentos, y adjuntar el PDF descargado.
- Los modelos con proveedor asignado y sin nombre de catálogo usan el nombre registrado en ISHUME.

## Compra consolidada

- «Falta pedir» permite elegir varios contratos con al menos el 50 % de la venta pagado. El resumen agrupa las unidades por modelo y proveedor.
- El sistema registra una compra y un aviso de WhatsApp por proveedor. La compra conserva las cantidades de cada solicitud y la confirmación del aviso se comparte entre ellas.

## Relación de alumnos en Abastecimiento

- «Hacer un pedido» solicita confirmar la coordinación previa y muestra tres pasos. Los pedidos con cuadros entran a la bandeja al completar los nombres por modelo.
- Abastecimiento genera el PDF con los datos de ISHUME y la imagen de cada cuadro. El cliente puede avisar por WhatsApp con el código de solicitud.
- Solicitudes muestra casillas individuales y una foto ampliable por modelo. La confirmación deja el enlace para avisar por WhatsApp.

## Consulta de catálogo y relación de alumnos

- «Ver catálogo» usa selectores de tipo y género y permite abrir una consulta en WhatsApp. Las fases aparecen en «Hacer un pedido».
- La consulta incluye el subtítulo «Solicitud Cuadros y Anuarios», un mensaje inicial sin compromiso y un campo opcional para agregar dudas. Se verificaron ambos envíos en Chrome con ancho de celular.
- La confirmación muestra los modelos y cantidades guardados. Para los cuadros, valida un nombre completo por unidad y genera la relación en PDF para descargar y adjuntar en WhatsApp.

## Entrada al catálogo para clientes

- Solicitudes ofrece «Ver catálogo» y «Hacer un pedido». El formulario explica que la cotización es gratuita y sin compromiso de compra.
- «Ver catálogo» permite elegir Cuadros o Anuarios. Cuadros incluye los filtros Niñas y Niños.
- La observación del cliente se guarda en Abastecimiento y viaja en el mensaje preparado para el WhatsApp de ISHUME. Se verificó el flujo en Chrome y con tablas temporales de MariaDB.

## Abonos en Detalle de venta

- Yape requiere un código de seguridad de tres dígitos. El historial conserva la referencia de los pagos anteriores.
- Transferencia bancaria registra el monto y una observación opcional después de que el usuario confirme el abono en su cuenta. Se verificaron los métodos en Chrome y MariaDB con datos de prueba.

## Abastecimiento y pagos de venta

- El menú muestra un punto naranja mientras haya pedidos pendientes. El indicador se actualiza sin recargar.
- El botón de pago queda accesible con listas largas. El pago inicial y el abono permiten desplazar los campos con las acciones a la vista. Se verificaron ambos formularios en Chrome y el indicador con pedidos de prueba en MariaDB.

## Base de datos de instalación

- `BD_ISHUME.sql` conserva el orden y el formato original. Los INSERT de colegios e institutos y de asignaciones van debajo de sus tablas. Bianca se carga en el bloque de proveedores. Se probó la instalación desde cero en una base aislada de MariaDB.
- `insert_datos_base_ishume.sql` reúne los colegios, institutos y catálogos del sistema en un archivo. Se verificó la carga y su reejecución en tablas temporales de MariaDB.

## Solicitudes — Datos del representante

- El formulario distingue Colegio e Institución y registra los nombres, apellidos y teléfono del representante. Colegio mantiene el selector de colegio y el grado.
- Al registrar el contrato de un pedido, el formulario recupera los tres datos del representante. El teléfono se completa en el contrato.

## Solicitudes — Restauración del catálogo

- El SQL de asignaciones permite cargar las cuatro fases después de recrear la base. Incluye el proveedor Bianca y sus 25 cuadros.

## Solicitudes — Fase 4

- Los 25 cuadros que estaban por confirmar se vincularon a Bianca y aparecen en la Fase 4 del catálogo.

## Abastecimiento — Bandeja en vivo

- Los pedidos nuevos aparecen en «Falta pedir» y se actualizan los contadores sin recargar. La ficha seleccionada conserva los datos ingresados al revisar un pedido.

## Solicitudes — Catálogo completo por fases

- El catálogo local muestra los 92 modelos activos. Los modelos con proveedor se muestran en su fase y los cuadros pendientes de identificar aparecen en «Por confirmar».
- Se agregaron 10 asignaciones de cuadros según las fichas de los proveedores y el historial de compras. Los anuarios se vinculan a Líder Book. Abastecimiento enlaza a la edición de cada modelo pendiente.

## Ventas — Fechas obligatorias

- El detalle abre un panel obligatorio si falta la fecha de entrega o la fecha límite de pago. Al guardar ambas fechas, el sistema regresa al listado.

## Ventas — Métodos de pago del cliente

- El registro de venta y los abonos muestran Efectivo y Yape. Solo Yape solicita el número de operación.
- El esquema carga ambos métodos desde la instalación. Se agregaron a la base local y se verificó el guardado con tablas temporales.

## Compras — Selección desde el catálogo del proveedor

- El formulario muestra nombres cortos y permite buscar y elegir productos del proveedor por nombre, serie o nivel.
- Las compras nuevas guardan la referencia y el nombre del catálogo sin sumar inventario al registrar el pedido. Los detalles antiguos siguen consultando su modelo de inventario.

## Historial de anulaciones en Ventas

- `AnularVentas` guarda una fila por venta anulada con el motivo y la fecha. El detalle de venta consulta esa tabla y el historial de pagos se conserva.
- La migración reemplaza `AnularCompras`, limpia sus registros de prueba y mueve los motivos existentes desde `Ventas`. Las fechas antiguas desconocidas quedan vacías.

## Compras — Panel de pago de prueba

- Se retiró la cancelación de compras. El método de pago ahora se muestra en Ver detalle.
- Las compras guardan el método elegido en el panel y lo muestran en Registros de compra.
- Confirmar compra abre un panel con Yape y Transferencia bancaria. Yape permite mostrar una imagen local y preparar un mensaje de WhatsApp cuando el usuario confirma el abono manualmente.

## 2026-11-18 — Contratos de evento particular

- Los eventos nuevos guardan el precio en el contrato y regresan al listado de Eventos al registrar. El listado mantiene separados Colegios y Eventos.
- Nuevo contrato tiene dos bloques arriba, Colegio y Evento, con rutas propias. Evento omite colegio, grado y testigo y aparece en los flujos de ventas y del panel.

## 2026-11-18 — Grado y sección del contrato

- Los contratos admiten grado y sección como texto libre junto al colegio o institución. El dato aparece en el listado, el detalle y el PDF cuando está registrado.
- Nuevo contrato incluye el campo opcional de condiciones y usa la columna existente para guardarlo.

## 2026-11-17 — Dashboard de prueba en Inicio

- Vista responsive con crecimiento mensual en unidades, gráfico de líneas con puntos, gráfico circular por categoría y ranking de cuadros por tipo de marco. Las cifras son de ejemplo y se muestran identificadas como tales.

## 2026-11-17 — Desglose mensual de cobros

- El indicador mensual suma los abonos registrados por fecha de pago. Al desplegarlo, muestra por separado los cobros asociados a ventas vigentes y a ventas anuladas.

## 2026-11-17 — Tablas de pagos del panel

- Vencimientos del mes y Últimos pagos registrados muestran el colegio enlazado al contrato, con el código debajo. Los importes se identifican como saldo pendiente o monto pagado según la tabla.

## 2026-11-17 — Contratos antiguos vinculados a ventas

- El listado usa la venta vinculada para ubicar los contratos antiguos cuyo estado todavía figura como `PROCESO`. La migración de estados incluye su sincronización para futuras ejecuciones.

## 2026-11-17 — Paneles de anulación y cancelación

- Ventas solicita y conserva un motivo de anulación. Contratos permite cancelar los registros en proceso que todavía no tienen venta y abre la sección «Cancelados».
- Ambos paneles se centran en el área de contenido, a la derecha del menú en escritorio y debajo de la barra en móvil.

## 2026-11-17 — Acceso e impresión de contratos

- El enlace del colegio en Próximos eventos y el botón de ver contrato usan estilos naranjas.
- El detalle incluye un botón para abrir la impresión del navegador.

## 2026-11-17 — Listado de contratos y próximos eventos

- El colegio encabeza el listado de contratos y el código aparece debajo del cliente.
- Próximos eventos muestra desde hoy hasta dentro de 30 días, incluso al cambiar de mes. Cada colegio enlaza al detalle del contrato.

## 2026-11-17 — Orden del listado de ventas

- Las ventas finalizadas se muestran primero, las pendientes después y las anuladas al final. Dentro de cada grupo se conserva el orden descendente por fecha de contrato.

## 2026-11-17 — Anulación de venta y contrato asociado

- Una venta por contrato. Al anular la venta, el contrato pasa a `CANCELADO` en la misma transacción y se conservan los pagos históricos.
- El listado agrupa los contratos por estado e incluye la opción «Cancelados».
- El esquema nuevo admite `ANULADA`. Para una instalación existente de MariaDB, se incluye `migrar_anulacion_ventas.sql`.

## 2026-11-17 — Revisión estática del repositorio

- PHP 8.2 validó 32 archivos y Node validó la sintaxis de 7 scripts. Las dependencias instaladas cumplen los requisitos de plataforma de Composer.
- Se detectaron un error SQL en la anulación de compras, una incompatibilidad de estados en la anulación de ventas y un registro de depuración que guarda datos de contratos.
- Ventas ya cuenta con rutas, controlador, modelo y vistas. Contratos ya envía el formulario por JavaScript y valida los datos del cliente en el servidor.
- Se revisaron los flujos por lectura del código. Las operaciones contra MySQL y la interacción en navegador quedan pendientes de verificación. Solo se actualizó la documentación.

## 2026-11-07 — Revisión inicial del ZIP

**Tipo:** análisis y documentación.  
**Código fuente:** sin modificaciones.

### Revisado

- Estructura del proyecto y flujo `public/index.php` → `routes/rutas.php` → controlador → modelo/vista.
- Controladores y modelos de Inventario, Compras y Contratos.
- Vistas principales y archivos JavaScript.
- Script `BD_ISHUME.sql`.
- Presencia de tablas de Ventas y DetalleVenta, sin implementación del módulo en PHP/JS.

### Comprobaciones estáticas

- 24 archivos PHP comprobados con `php -l`: sin errores de sintaxis.
- 6 archivos JavaScript comprobados con `node --check`: sin errores de sintaxis.

### Hallazgos importantes

- Contratos: el formulario y el controlador no coinciden en el nombre del campo de dirección del cliente.
- Contratos: el endpoint de registro de colegio devuelve `ok: false` en la respuesta de éxito.
- Contratos: el botón de registro no tiene manejador en `contratos.js`; además, el formulario no contiene los datos de adelanto que el controlador/modelo esperan.
- Contratos: la función `validarDatos()` existe, pero no se invoca y contiene inconsistencias.
- Panel principal: el CSS de inventario se solicita como `Inventario.css`, mientras el archivo del proyecto es `inventario.css`. Puede fallar en servidores sensibles a mayúsculas/minúsculas.
- Compras: revisar cómo se conserva y representa el importe de las anulaciones parciales y totales.
- Ventas: existen tablas en SQL, pero no se encontraron archivos de implementación del módulo.

### Próximo paso recomendado

Completar y probar el flujo de Compras; después corregir el registro de Contratos para que la creación de contratos y pagos sea confiable; luego implementar Ventas utilizando las reglas de negocio acordadas y el esquema SQL validado.
