document.addEventListener('DOMContentLoaded', () => {


        // =========================================
    // MODAL PARA EDITAR FECHAS DE VENTA
    // =========================================

    const modalFechasVenta = document.getElementById('modalFechasVenta');
    const btnEditarFechasVenta = document.getElementById('btnEditarFechasVenta');
    const cerrarModalFechas = document.getElementById('cerrarModalFechas');
    const cancelarModalFechas = document.getElementById('cancelarModalFechas');

    if (modalFechasVenta && btnEditarFechasVenta) {

        btnEditarFechasVenta.addEventListener('click', () => {
            modalFechasVenta.classList.add('mostrar');
        });

        cerrarModalFechas.addEventListener('click', () => {
            modalFechasVenta.classList.remove('mostrar');
        });

        cancelarModalFechas.addEventListener('click', () => {
            modalFechasVenta.classList.remove('mostrar');
        });

        modalFechasVenta.addEventListener('click', (e) => {
            if (e.target === modalFechasVenta) {
                modalFechasVenta.classList.remove('mostrar');
            }
        });
    }

    const resumenVenta = document.getElementById('resumenVenta');
    if (!resumenVenta) return;

    const totalVenta = document.getElementById('totalVenta');
    const buscarProducto = document.getElementById('buscarProducto');
    const registrarVenta = document.getElementById('registrarVenta');

    let productosVenta = JSON.parse(resumenVenta.dataset.productosPedido || '[]');
    let categoriaSeleccionada = 'todos';



    //FILTROS DE ANUARIOS Y CUADROS 
    const botonesFiltro = document.querySelectorAll('.filtro');
    const tarjetasProductos = document.querySelectorAll('.producto');

    botonesFiltro.forEach(boton =>{

        boton.addEventListener('click', ()=>{

            categoriaSeleccionada = boton.dataset.categoria;

            // Activar únicamente el botón seleccionado
            botonesFiltro.forEach(btn => {
                btn.classList.remove('activo');
            });

            boton.classList.add('activo');

            filtrarProductos();
        });
    });

    // Buscador
    buscarProducto.addEventListener('input', () => {
        filtrarProductos();
    });

    // Función que combina categoría y búsqueda
    function filtrarProductos() {

        const texto = buscarProducto.value.trim().toLowerCase();

        tarjetasProductos.forEach(producto => {

            const nombre = producto.dataset.nombre.toLowerCase();
            const codigo = producto.dataset.codigo.toLowerCase();
            const categoria = producto.dataset.categoria;

            const coincideCategoria =
                categoriaSeleccionada === 'todos' ||
                categoria === categoriaSeleccionada;

            const coincideBusqueda =
                nombre.includes(texto) ||
                codigo.includes(texto);

            producto.style.display =
                coincideCategoria && coincideBusqueda ? '' : 'none';

        });

    }

    // Agregar productos
    document.querySelectorAll('.agregarProducto').forEach(boton => {

        boton.addEventListener('click', () => {

            const tarjeta = boton.closest('.producto');
            const cantidadInput = tarjeta.querySelector('.cantidadProducto');

            const cantidad = parseInt(cantidadInput.value);
            const idModelo = boton.dataset.id;
            const nombre = boton.dataset.nombre;
            const precio = parseFloat(boton.dataset.precio);

            if (!Number.isInteger(cantidad) || cantidad <= 0) {
                mostrarAviso('Ingresa una cantidad válida.');
                return;
            }

            const existente = productosVenta.find(
                producto => producto.idModelo === idModelo
            );

            if (existente) {
                existente.cantidad += cantidad;
            } else {
                productosVenta.push({
                    idModelo,
                    nombre,
                    precio,
                    cantidad
                });
            }

            cantidadInput.value = 1;

            mostrarResumen();
        });
    });

    // Mostrar resumen y calcular total
    function mostrarResumen() {

        resumenVenta.innerHTML = '';

        if (productosVenta.length === 0) {
            resumenVenta.innerHTML = '<p>Aún no has agregado productos.</p>';
            totalVenta.textContent = '0.00';
            registrarVenta.disabled = true;
            return;
        }

        let total = 0;

        productosVenta.forEach((producto, indice) => {

            const subtotal = producto.precio * producto.cantidad;
            total += subtotal;

            const fila = document.createElement('div');

            const nombre = document.createElement('strong');
            nombre.textContent = producto.nombre;

            const detalle = document.createElement('p');
            detalle.textContent =
                `Cantidad: ${producto.cantidad} | ` +
                `Precio: S/ ${producto.precio.toFixed(2)} | ` +
                `Subtotal: S/ ${subtotal.toFixed(2)}`;

            const eliminar = document.createElement('button');
            eliminar.type = 'button';
            eliminar.classList.add('btn', 'btn-sm', 'accion-ishume', 'btn-outline-danger');
            eliminar.innerHTML = '<i class="fa-solid fa-trash-can" aria-hidden="true"></i> Quitar';

            eliminar.addEventListener('click', () => {
                productosVenta.splice(indice, 1);
                mostrarResumen();
            });

            fila.append(nombre, detalle, eliminar);
            resumenVenta.appendChild(fila);
        });

        totalVenta.textContent = total.toFixed(2);
        registrarVenta.disabled = false;
    }

    mostrarResumen();

    // PANEL DE PAGOS
    const panelPagos = document.getElementById('panelPagos');
    const listaPagos = document.getElementById('listaPagos');

    // Mostrar u ocultar número de operación
    function actualizarNumeroOperacion(fila) {
        const metodo = fila.querySelector('.metodo-pago');
        const numeroOperacion = fila.querySelector('.numero-operacion');

        const requiereOperacion = ['MET-0001', 'MET-0003'].includes(metodo.value);

        numeroOperacion.hidden = !requiereOperacion;
        numeroOperacion.required = requiereOperacion;

        if (!requiereOperacion) {
            numeroOperacion.value = '';
        }
    }

    listaPagos.addEventListener('change', (e) => {
        if (e.target.classList.contains('metodo-pago')) {
            const fila = e.target.closest('.fila-pago');
            actualizarNumeroOperacion(fila);
        }
    });

    const agregarMetodoPago = document.getElementById('agregarMetodoPago');
    const cancelarPago = document.getElementById('cancelarPago');
    const confirmarVenta = document.getElementById('confirmarVenta');

    const totalPanelPago = document.getElementById('totalPanelPago');
    const totalPagos = document.getElementById('totalPagos');
    const saldoPendiente = document.getElementById('saldoPendiente');

    // Obtener el total real de los productos seleccionados
    function obtenerTotalVenta() {
        return productosVenta.reduce((total, producto) => {
            return total + producto.precio * producto.cantidad;
        }, 0);
    }

    function calcularPagos(){
        const totalVentaActual = obtenerTotalVenta();
        let sumaPagos = 0;

        document.querySelectorAll('.monto-pago').forEach(input => {
            const monto = parseFloat(input.value);
            if (Number.isFinite(monto) && monto > 0) {
                sumaPagos += monto;
                }
        });

        totalPanelPago.textContent = totalVentaActual.toFixed(2);
        totalPagos.textContent = sumaPagos.toFixed(2);
        saldoPendiente.textContent = Math.max(
            0,
            totalVentaActual - sumaPagos
        ).toFixed(2);
    }

    // Escuchar cambios en los importes
    listaPagos.addEventListener('input', evento => {
        if (evento.target.classList.contains('monto-pago')) {
            calcularPagos();
        }
    });

    // Agregar otro método de pago
    agregarMetodoPago.addEventListener('click', () => {
        const primeraFila = listaPagos.querySelector('.fila-pago');

        if (!primeraFila) return;

        const nuevaFila = primeraFila.cloneNode(true);

        nuevaFila.querySelector('.metodo-pago').value = '';
        nuevaFila.querySelector('.monto-pago').value = '';

        const eliminar = document.createElement('button');
        eliminar.type = 'button';
        eliminar.className = 'eliminar-pago';
        eliminar.classList.add('btn', 'btn-sm', 'accion-ishume', 'btn-outline-danger');
        eliminar.innerHTML = '<i class="fa-solid fa-trash-can" aria-hidden="true"></i> Quitar';

        eliminar.addEventListener('click', () => {
            nuevaFila.remove();
            calcularPagos();
        });

        nuevaFila.appendChild(eliminar);
        listaPagos.appendChild(nuevaFila);

        calcularPagos();
    });

    // Abrir panel de pagos
    registrarVenta.addEventListener('click', () => {
        if (productosVenta.length === 0) {
            mostrarAviso('Agrega al menos un producto.');
            return;
        }

        const idContrato = registrarVenta.dataset.idContrato;

        if (!idContrato) {
            mostrarAviso('No se encontró el contrato.');
            return;
        }

        // Limpiar pagos anteriores
        const filas = listaPagos.querySelectorAll('.fila-pago');

        filas.forEach((fila, indice) => {
            if (indice > 0) {
                fila.remove();
            }
        });

        const primeraFila = listaPagos.querySelector('.fila-pago');

        if (primeraFila) {
            primeraFila.querySelector('.metodo-pago').value = '';
            primeraFila.querySelector('.monto-pago').value = '';
        }

        calcularPagos();
        panelPagos.hidden = false;
    });

    // Cancelar el registro
    cancelarPago.addEventListener('click', () => {
        panelPagos.hidden = true;
    });

    // Confirmar venta y pagos
    confirmarVenta.addEventListener('click', async () => {

        const total = obtenerTotalVenta();
        const filas = listaPagos.querySelectorAll('.fila-pago');

        const pagos = [];

        for (const fila of filas) {
            const idMetodoPago = fila.querySelector('.metodo-pago').value;
            const montoTexto = fila.querySelector('.monto-pago').value;

            const numeroOperacion = fila.querySelector('.numero-operacion').value.trim();
            const observacion = fila.querySelector('.observacion-pago').value.trim();

            const monto = Number(montoTexto);

            if (!idMetodoPago || montoTexto.trim() === '' ||
                !Number.isFinite(monto) || monto <= 0) {
                    mostrarAviso('Completa correctamente el método y el monto de cada pago.');
                return;
            }
            if (['MET-0001', 'MET-0003'].includes(idMetodoPago) &&numeroOperacion === '') {
                mostrarAviso('Debes ingresar el número de operación para Yape o Transferencia.');
                return;
            }

            pagos.push({
                idMetodoPago,
                monto,
                numeroOperacion,
                observacion
            });
        }

        if (pagos.length === 0) {
            mostrarAviso('Agrega al menos un pago.');
            return;
        }

        const sumaPagos = pagos.reduce((suma, pago) => suma + pago.monto, 0);

        if (sumaPagos > total + 0.001) {
            mostrarAviso('La suma de los pagos no puede superar el total de la venta.');
            return;
        }

        const idContrato = registrarVenta.dataset.idContrato;

        const datos = {
            idContrato,
            productos: productosVenta.map(producto => ({
                idModelo: producto.idModelo,
                cantidad: producto.cantidad
            })),
            pagos
        };

        confirmarVenta.disabled = true;
        confirmarVenta.textContent = 'Registrando...';

        try {
            const respuesta = await fetch('index.php?opcion=registrarVenta', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(datos)
            });

            const resultado = await respuesta.json();

            if (!respuesta.ok || !resultado.ok) {
                throw new Error(
                    resultado.mensaje || 'No se pudo registrar la venta.'
                );
            }

            await mostrarAviso('Venta registrada correctamente.', 'exito');
            window.location.href = `index.php?opcion=detalleVenta&idVenta=${encodeURIComponent(resultado.idVenta)}`;

        } catch (error) {
            mostrarAviso(error.message);
            confirmarVenta.disabled = false;
            confirmarVenta.textContent = 'Confirmar venta';
        }
    });

    



});

// ========================================
// ACTUALIZAR FECHAS DE UNA VENTA
// ========================================

document.addEventListener('DOMContentLoaded', () => {

    const formulario = document.getElementById('formEditarFechas');

    if (!formulario) return;

    formulario.addEventListener('submit', async (e) => {
        e.preventDefault();

        const idVenta = formulario.querySelector('[name="idVenta"]').value;
        const fechaEntrega = document.getElementById('fechaEntrega').value;
        const fechaLimitePago = document.getElementById('fechaLimitePago').value;

        const botonGuardar = document.getElementById('guardarFechasVenta');

        try {
            botonGuardar.disabled = true;
            botonGuardar.textContent = 'Guardando...';

            const respuesta = await fetch('index.php?opcion=actualizarFechasVenta', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    idVenta,
                    fechaEntrega,
                    fechaLimitePago
                })
            });

            const resultado = await respuesta.json();

            if (!respuesta.ok || !resultado.ok) {
                throw new Error(resultado.mensaje || 'No se pudieron guardar las fechas.');
            }

            await mostrarAviso(resultado.mensaje, 'exito');

            window.location.reload();

        } catch (error) {
            console.error('Error al actualizar fechas:', error);
            mostrarAviso(error.message);

        } finally {
            botonGuardar.disabled = false;
            botonGuardar.textContent = 'Guardar cambios';
        }

    });

});



// ========================================
// REGISTRAR PAGOS ADICIONALES DE UNA VENTA
// ========================================

document.addEventListener('DOMContentLoaded', () => {

    const modalPago = document.getElementById('modalNuevoPago');
    const btnAbrirPago = document.getElementById('btnAbrirModalPago');
    const btnCerrarPago = document.getElementById('cerrarModalPago');
    const btnCancelarPago = document.getElementById('cancelarModalPago');
    const formularioPago = document.getElementById('formNuevoPago');

    // Si no estamos en el detalle de una venta, no hacemos nada.
    if (!modalPago || !formularioPago) return;

    // Abrir modal
    if (btnAbrirPago) {
        btnAbrirPago.addEventListener('click', () => {
            modalPago.classList.add('mostrar');
        });
    }

    // Cerrar modal
    function cerrarModalPago() {
        modalPago.classList.remove('mostrar');
    }

    if (btnCerrarPago) {
        btnCerrarPago.addEventListener('click', cerrarModalPago);
    }

    if (btnCancelarPago) {
        btnCancelarPago.addEventListener('click', cerrarModalPago);
    }

    // Cerrar al pulsar fuera del contenido
    modalPago.addEventListener('click', (e) => {
        if (e.target === modalPago) {
            cerrarModalPago();
        }
    });

    // Registrar pago
    formularioPago.addEventListener('submit', async (e) => {

        e.preventDefault();

        const idVenta = formularioPago.querySelector('[name="idVenta"]').value;
        const idMetodoPago = document.getElementById('metodoPagoAdicional').value;
        const montoTexto = document.getElementById('montoPagoAdicional').value;
        const numeroOperacion = document.getElementById('numeroOperacionAdicional').value.trim();
        const observacion = document.getElementById('observacionPagoAdicional').value.trim();

        const monto = Number(montoTexto);

        const saldoMaximo = Number(
            document.getElementById('montoPagoAdicional').max
        );

        // Validar método de pago
        if (!idMetodoPago) {
            mostrarAviso('Selecciona un método de pago.');
            return;
        }

        // Validar monto
        if (
            montoTexto.trim() === '' ||
            !Number.isFinite(monto) ||
            monto <= 0
        ) {
            mostrarAviso('Ingresa un monto válido.');
            return;
        }

        if (monto > saldoMaximo + 0.001) {
            mostrarAviso('El monto no puede superar el saldo pendiente.');
            return;
        }

        // Validar número de operación
        if (
            ['MET-0001', 'MET-0003'].includes(idMetodoPago) &&
            numeroOperacion === ''
        ) {
            mostrarAviso('Debes ingresar el número de operación para Yape o Transferencia.');
            return;
        }

        const botonGuardar = document.getElementById('guardarPagoAdicional');

        botonGuardar.disabled = true;
        botonGuardar.textContent = 'Registrando...';

        try {

            const respuesta = await fetch('index.php?opcion=registrarPagoAdicional', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    idVenta,
                    idMetodoPago,
                    monto,
                    numeroOperacion,
                    observacion
                })
            });

            const resultado = await respuesta.json();

            if (!respuesta.ok || !resultado.ok) {
                throw new Error(
                    resultado.mensaje || 'No se pudo registrar el pago.'
                );
            }

            await mostrarAviso('¡Pago registrado correctamente!', 'exito');

            // Actualizar saldo e historial de pagos.
            window.location.reload();

        } catch (error) {

            console.error('Error al registrar pago:', error);
            mostrarAviso(error.message);

            botonGuardar.disabled = false;
            botonGuardar.textContent = 'Registrar pago';

        }

    });

});
