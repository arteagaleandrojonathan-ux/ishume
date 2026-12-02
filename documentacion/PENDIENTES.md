    # Pendientes del proyecto

    > Los apartados históricos recogen la revisión del ZIP del 2026-11-07. La revisión del repositorio del 2026-11-17 incorpora estos pendientes prioritarios.

    ## Hallazgos del 2026-11-17

    - [ ] Aplicar `agregar_motivo_anulacion_ventas.sql` a la instalación existente y comprobar los paneles de confirmación en el navegador.

    - [ ] Verificar en el panel con datos reales los límites de Próximos eventos, el enlace al contrato y el desplazamiento en móvil.

    - [x] Retirar el script sin uso de anulación de compras. La ruta antigua redirige al historial.
    - [x] Unificar el estado de anulación en el código y el esquema nuevo. Se conserva una venta por contrato y el historial de pagos.
    - [ ] Aplicar `migrar_anulacion_ventas.sql` a la instalación existente y verificar una anulación desde el navegador.
    - [x] Alinear el estado de la venta con el saldo al registrar el pago inicial.
    - [ ] Determinar en qué operación se descuenta el stock de las ventas.
    - [x] Desactivar el volcado de depuración del formulario de contratos.
    - [ ] Revisar el archivo de depuración preexistente y las copias guardadas en el historial de Git.
    - [ ] Verificar control de acceso, protección CSRF y escape de salida en inventario.
    - [ ] Verificar en MySQL y navegador los flujos de compras, inventario, contratos, PDF, ventas y pagos.

    El formulario de contratos ya envía `DireccionCliente` y el controlador ya llama a `validarDatos()`. El módulo de ventas ya existe. Las referencias históricas a esas tareas reflejan el estado del ZIP.

    ## Prioridad alta — completar y probar procesos existentes

    - [x] Crear el usuario del panel en Plesk con acceso restringido y verificar la conexión cifrada desde Abastecimiento.
    - [ ] Enviar un pedido ficticio desde otra red por HTTPS y comprobar su código en Abastecimiento.

    - [x] Agregar y verificar la búsqueda rápida por colegio en Inicio, con grado, sección y accesos a los registros vinculados.

    - [x] Agregar la bienvenida al catálogo y registrar los detalles de la cotización en Abastecimiento.

    - [x] Agregar y probar las categorías y filtros de cuadros en la vista pública del catálogo.

    - [x] Separar la consulta de WhatsApp del pedido y generar el PDF de asignaciones de cuadros desde la confirmación.

    - [x] Preparar el mensaje inicial de consulta y permitir agregar detalles antes de abrir WhatsApp.

    - [x] Registrar los nombres por modelo y consultar el PDF desde la bandeja de Abastecimiento.

    - [x] Mostrar una casilla por alumno y permitir ampliar la foto de cada cuadro en el formulario.

    - [x] Consolidar las compras de varios contratos y confirmar un aviso por proveedor.

    - [x] Generar el PDF por proveedor y abrir su chat de WhatsApp antes de registrar el pago.
    - [x] Registrar el pago consolidado por proveedor, permitir un abono sobre la cotización y mostrar el saldo en Compras.
    - [x] Mostrar los campos de pago después de completar la cotización por tipo de producto y verificar el formulario en escritorio y móvil.
    - [x] Abonar compras registradas con saldo y consultar el total, el importe pagado y el historial de pagos.
    - [x] Ordenar el detalle de compra y verificar que los importes, las tablas y las acciones se vean en celular.

    - [x] Completar los nombres de catálogo que faltaban con los nombres de ISHUME.

    - [x] Aplicar los combos y descuentos de provincia en el resumen de venta y calcular el adelanto sobre el total final.
    - [x] Limitar la venta a un solo beneficio y mantener accesibles los productos y controles de pago en pantallas bajas.
    - [x] Permitir un beneficio por alumno en lugar de uno por venta y editarlo desde el detalle.
    - [x] Agrupar alumnos y precios en el PDF y permitir agregar productos faltantes con motivo y pago opcional.

    - [x] Mostrar el ahorro por promociones y descuentos de ventas vigentes en el dashboard.

    - [x] Registrar abonos por Yape con código de seguridad y por transferencia con confirmación manual desde Detalle de venta.
    - [x] Usar las mismas validaciones de Yape y transferencia para el pago inicial en Registrar venta.

    - [x] Aplicar y probar los obsequios para contratos escolares según la cantidad de alumnos y guardar la elección y el estado.
    - [x] Explicar el combo y el descuento provincial en Obsequios y mostrar el aviso de elegibilidad con menos de 10 alumnos.
    - [x] Buscar por colegio y asignar automáticamente las bandejas de Obsequios con los límites de 11 y 21 alumnos.
    - [x] Retirar las explicaciones comerciales de Obsequios y reordenar sus pestañas.
    - [x] Organizar el resumen por aula y preparar la bandeja de placas confirmadas.
    - [x] Mostrar la gestión de obsequios en un panel modal y conservar la búsqueda al cerrarlo.
    - [x] Agrupar las pestañas de Obsequios según el acceso del menú lateral.
    - [x] Separar las placas confirmadas y bloquear la gestión de obsequios confirmados.
    - [x] Mostrar el contacto del coordinador, filtrar los totales por obsequio y separar las aulas que no alcanzan los mínimos.
    - [x] Registrar la respuesta afirmativa o negativa a la placa y mostrar las cantidades de la combinación elegida.
    - [x] Retirar del Resumen las aulas con menos de 10 alumnos y separar los rangos en No cumplen.
    - [x] Mover los accesos de Obsequios al encabezado y simplificar el menú lateral.
    - [x] Agregar el botón de regreso al resumen y alinear los accesos del encabezado.
    - [x] Mostrar todos los contratos en el resumen y ordenar los obsequios confirmados en Cuadro foto firma y Placas.
    - [x] Buscar ventas por colegio junto con el filtro de estado.
    - [x] Agregar alumnos desde Detalle de venta con un pago opcional, actualizar su relación y separar el pedido adicional en Abastecimiento.
    - [x] Agrupar adicionales de la misma venta antes de pagar al proveedor y registrar costos pendientes desde Abastecimiento.
    - [x] Retirar la edición de costos en Abastecimiento y leer los importes del catálogo del proveedor.

    - [x] Mostrar los pendientes de Abastecimiento en el menú y mantener accesibles las acciones de pago en pantallas pequeñas.

    - [x] Integrar y probar la creación del esquema y la carga de referencia en `BD_ISHUME.sql`.

    - [x] Reunir los INSERT de colegios, institutos y catálogos en un archivo de instalación y verificar su reejecución en MariaDB.

    - [x] Guardar los datos del representante para solicitudes de Colegio e Institución y llevarlos al contrato.

    - [x] Restaurar las 92 asignaciones del catálogo en la base recreada de Solicitudes.

    - [x] Mostrar las solicitudes nuevas en Abastecimiento sin recargar ni interrumpir la revisión de un pedido.

    - [x] Asignar los cuadros que estaban en «Por confirmar» a los proveedores indicados. Mi Principe azul pasó a Lalo y los 25 restantes a Bianca.

    ### Compras

    - [ ] Probar registro de compra con un proveedor activo y varios modelos.
    - [ ] Confirmar que el total y cada subtotal se calculen en el servidor.
    - [ ] Probar que una compra fallida no deje detalles ni stock parcialmente modificados.
    - [ ] Probar anulación de una sola línea, varias líneas y todas las líneas.
    - [ ] Confirmar que el stock nunca quede negativo al anular.
    - [ ] Definir cómo se registra el importe exacto revertido en anulaciones parciales y totales. Actualmente la tabla `AnularCompras` no conserva un importe de reversión y el comportamiento de `TotalCompra` difiere entre anulación parcial y completa.
    - [ ] Revisar validación de fechas: el controlador muestra un error si `fechaDesde` es posterior a `fechaHasta`, pero debe comprobarse que no se consulte y muestre una lista como si el filtro fuera válido.
    - [ ] Validar y limitar los parámetros de paginación recibidos por URL.

    ### Contratos

    - [ ] Corregir la coincidencia del campo de dirección del cliente: la vista envía `Direccion-cliente` y el controlador lee `DireccionCliente`.
    - [ ] Corregir la respuesta exitosa de `registrarColegio()`: actualmente devuelve `ok: false` aunque el registro se realice.
    - [ ] Implementar el evento del botón `btnRegistrarContrato` en `contratos.js` y enviar los datos al endpoint `registrarContrato`.
    - [ ] Completar el formulario con los campos que el controlador/modelo requieren: adelanto, método de pago y número de operación; revisar también Condiciones.
    - [ ] Revisar el flujo HTML: la vista actual no contiene un formulario que envíe los datos del contrato.
    - [ ] Cambiar la opción inicial de TipoDOI para que represente correctamente el valor vacío si el documento es opcional.
    - [ ] Corregir `validarDatos()`: inicializa `$errorres` pero usa `$errores`; también consulta `$cliente['NumeroDOI']` aunque el dato se llama `NumDOI`.
    - [ ] Invocar la validación del lado del servidor antes de llamar al modelo.
    - [ ] Revisar las validaciones de provincia/distrito y que el distrito pertenezca a la provincia seleccionada.
    - [ ] Probar que cliente, contrato y pago inicial se registren juntos o que todo se revierta si una parte falla.

    ## Prioridad media — desarrollar el módulo de Ventas

    - [x] Solicitar ambas fechas en el detalle de una venta antes de regresar al listado.
    - [x] Cargar Efectivo y Yape y verificar el registro de ambos métodos en ventas y abonos.
    - [ ] Definir el flujo funcional completo de venta antes de programar.
    - [ ] Confirmar cómo una venta se relaciona con un contrato (la tabla `Ventas` tiene `UNIQUE(idContrato)`: actualmente permite como máximo una venta por contrato).
    - [ ] Definir cómo se calcula `CantidadPedidos`, `PrecioTotal`, `PrecioUnitario`, `Descuento` y `SubTotal`.
    - [x] Implementar validación de promociones y descuentos, respetando que cada detalle solo pueda tener uno de los dos.
    - [ ] Definir y programar el movimiento de stock al registrar, finalizar o cancelar una venta.
    - [ ] Definir cómo se relacionan los pagos parciales de `Pago` con el saldo del contrato/venta.
    - [ ] Crear rutas, controlador, modelo, vistas, JavaScript y CSS de Ventas.
    - [ ] Probar efectos de ventas y cancelaciones sobre stock, importes, pagos y estadísticas.

    ## Prioridad media — consistencia general

    - [ ] Corregir el nombre/ruta del CSS de Inventario: `inventario.css` frente a `Inventario.css`.
    - [ ] Revisar la conexión PDO para que un fallo de conexión se gestione sin devolver `null` donde se exige `PDO`.
    - [ ] Revisar generación de IDs basada en `SELECT MAX(...) + 1`: puede producir colisiones si hay registros simultáneos.
    - [ ] Añadir protección CSRF a formularios POST que todavía no la tengan.
    - [ ] Verificar validación y escape de datos en todas las vistas y endpoints.
    - [ ] Probar rutas, permisos, mensajes de error y redirecciones desde el navegador.

    ## Prioridad baja — módulos complementarios

    - [ ] Definir el contenido y las estadísticas del Dashboard.
    - [ ] Desarrollar el modelo del Dashboard (actualmente está vacío).
    - [ ] Definir qué opciones debe ofrecer Configuración.
    - [ ] Revisar y documentar promociones, descuentos y sus relaciones.
    - [ ] Limpiar archivos temporales/checkpoints si ya no se necesitan.

    ## Próxima tarea concreta

    Comenzar con las pruebas funcionales de Compras, sin reescribir el módulo. Registrar qué funciona y qué falla. Luego resolver los puntos de Contratos antes de depender de ellos para Ventas.
