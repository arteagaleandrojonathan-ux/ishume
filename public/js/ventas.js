document.addEventListener('DOMContentLoaded', () => {
    const resumenVenta = document.getElementById('resumenVenta');
    if (!resumenVenta) return;

    const totalVenta = document.getElementById('totalVenta');
    const buscarProducto = document.getElementById('buscarProducto');
    const registrarVenta = document.getElementById('registrarVenta');

    const productosVenta = JSON.parse(resumenVenta.dataset.productosPedido || '[]');
    const beneficios = JSON.parse(resumenVenta.dataset.beneficios || '{}');
    const selectorBeneficio = document.getElementById('beneficiosVenta');
    const beneficioNinguno = document.getElementById('beneficioNinguno');
    const beneficioProvincia = document.getElementById('beneficioProvincia');
    const beneficioCombo = document.getElementById('beneficioCombo');
    const opcionCombo = document.getElementById('opcionComboVenta');
    const mensajeCombos = document.getElementById('combosVenta');
    const estadoCotizacion = document.getElementById('estadoCotizacionVenta');
    let cotizacion = null;
    let solicitudCotizacion = null;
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
                    cantidad,
                    categoria: boton.dataset.idCategoria
                });
            }

            cantidadInput.value = 1;

            mostrarResumen();
        });
    });

    function cantidadAnuarios() {
        return productosVenta.filter(producto => producto.categoria === 'CAT-001')
            .reduce((total, producto) => total + producto.cantidad, 0);
    }

    function maximoPorModelo(producto) {
        if (!beneficios.promo || producto.categoria !== 'CAT-002') return 0;

        const alumnos = beneficios.alumnos;
        return alumnos === null ? producto.cantidad : Math.min(producto.cantidad, alumnos[producto.idModelo] || 0);
    }

    function totalCombos() {
        return productosVenta.reduce((total, producto) => total + (producto.cantidadCombo || 0), 0);
    }

    function ajustarOpcionesBeneficio(anuarios) {
        if (beneficioProvincia) {
            const cuadros = productosVenta.filter(producto => producto.categoria === 'CAT-002')
                .reduce((total, producto) => total + producto.cantidad, 0);
            beneficioProvincia.disabled = cuadros < beneficios.provincia.minimo;
            if (beneficioProvincia.disabled && beneficioProvincia.checked) beneficioNinguno.checked = true;
        }
        if (beneficioCombo) {
            opcionCombo.hidden = anuarios === 0;
            beneficioCombo.disabled = anuarios === 0 || !productosVenta.some(maximoPorModelo);
            if (beneficioCombo.disabled && beneficioCombo.checked) beneficioNinguno.checked = true;
        }
    }

    function actualizarBeneficios() {
        const usados = totalCombos();
        const anuarios = cantidadAnuarios();
        if (mensajeCombos) {
            mensajeCombos.hidden = !beneficioCombo.checked;
            const cuadros = productosVenta.reduce((total, producto) => total + maximoPorModelo(producto), 0);
            const disponibles = Math.min(anuarios, cuadros);
            mensajeCombos.textContent = 'Combos seleccionados: ' + usados + ' de ' + disponibles
                + '. Indica los cuadros con combo en la lista.';
        }

        resumenVenta.querySelectorAll('[data-cantidad-combo]').forEach(control => {
            const producto = productosVenta[Number(control.dataset.cantidadCombo)];
            control.max = Math.min(maximoPorModelo(producto), anuarios - usados + producto.cantidadCombo);
        });
    }

    function datosVenta() {
        return {
            idContrato: registrarVenta.dataset.idContrato,
            productos: productosVenta.map(producto => ({
                idModelo: producto.idModelo,
                cantidad: producto.cantidad,
                cantidadCombo: producto.cantidadCombo
            })),
            descuentoProvincia: beneficioProvincia?.checked === true
        };
    }

    function mostrarImportes(calculo) {
        const soles = centavos => (centavos / 100).toFixed(2);
        document.getElementById('subtotalVenta').textContent = soles(calculo.importe);
        totalVenta.textContent = soles(calculo.total);
        const filaCombo = document.getElementById('filaAjusteCombo');
        filaCombo.hidden = calculo.ajustePromo === 0;
        filaCombo.querySelector('dt').textContent = calculo.ajustePromo < 0 ? 'Ahorro por combo' : 'Ajuste por combo';
        document.getElementById('ajusteComboVenta').textContent =
            (calculo.ajustePromo < 0 ? '−' : '+') + ' S/ ' + soles(Math.abs(calculo.ajustePromo));
        document.getElementById('ahorroProvinciaVenta').textContent = soles(calculo.ahorroDescuento);
        document.getElementById('filaAhorroProvincia').hidden = calculo.ahorroDescuento === 0;
    }

    // Obtener el importe en el servidor antes de habilitar el cobro.
    async function actualizarCotizacion() {
        solicitudCotizacion?.abort();
        registrarVenta.disabled = true;
        cotizacion = null;
        if (!productosVenta.length) {
            mostrarImportes({ importe: 0, total: 0, ajustePromo: 0, ahorroDescuento: 0 });
            estadoCotizacion.hidden = true;
            return;
        }

        const solicitud = new AbortController();
        solicitudCotizacion = solicitud;
        estadoCotizacion.hidden = false;
        estadoCotizacion.textContent = 'Calculando total…';

        try {
            const respuesta = await fetch('index.php?opcion=cotizarVenta', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(datosVenta()),
                signal: solicitud.signal
            });
            const resultado = await respuesta.json();
            if (solicitud.signal.aborted) return;
            if (!respuesta.ok || !resultado.ok) throw new Error(resultado.mensaje || 'No se pudo calcular el total.');

            cotizacion = resultado;
            mostrarImportes(cotizacion);
            const faltaElegirCombo = beneficioCombo?.checked && cotizacion.combos === 0;
            registrarVenta.disabled = faltaElegirCombo === true;
            estadoCotizacion.hidden = !faltaElegirCombo;
            if (faltaElegirCombo) estadoCotizacion.textContent = 'Indica cuántos cuadros van con combo o elige otro beneficio.';
        } catch (error) {
            if (!solicitud.signal.aborted) {
                estadoCotizacion.textContent = error instanceof TypeError || error instanceof SyntaxError
                    ? 'No se pudo calcular el total. Vuelve a seleccionar los productos o beneficios.'
                    : error.message;
            }
        }
    }

    // Cada modelo permite elegir qué parte de su cantidad va con combo.
    function mostrarResumen() {
        resumenVenta.replaceChildren();
        let anuariosLibres = cantidadAnuarios();
        ajustarOpcionesBeneficio(anuariosLibres);
        const usaCombo = beneficioCombo?.checked === true;

        productosVenta.forEach((producto, indice) => {
            const maximo = Math.min(maximoPorModelo(producto), anuariosLibres);
            producto.cantidadCombo = usaCombo ? Math.min(producto.cantidadCombo || 0, maximo) : 0;
            anuariosLibres -= producto.cantidadCombo;

            const fila = document.createElement('div');
            const nombre = document.createElement('strong');
            nombre.textContent = producto.nombre;
            const detalle = document.createElement('p');
            detalle.textContent = 'Cantidad ' + producto.cantidad + ' · Precio normal S/ ' + producto.precio.toFixed(2);
            fila.append(nombre, detalle);

            if (usaCombo && maximoPorModelo(producto)) {
                const etiqueta = document.createElement('label');
                etiqueta.className = 'cantidad-combo-venta';
                etiqueta.textContent = 'Cuadros con combo';
                const control = document.createElement('input');
                control.type = 'number';
                control.min = 0;
                control.step = 1;
                control.value = producto.cantidadCombo;
                control.dataset.cantidadCombo = indice;
                control.setAttribute('aria-label', 'Cuadros con combo de ' + producto.nombre);
                control.addEventListener('change', () => {
                    const cantidad = control.valueAsNumber;
                    if (!Number.isInteger(cantidad) || cantidad < 0 || cantidad > Number(control.max)) {
                        control.value = producto.cantidadCombo;
                        mostrarAviso('Ingresa una cantidad de combos entre 0 y ' + control.max + '.');
                        return;
                    }
                    producto.cantidadCombo = cantidad;
                    actualizarBeneficios();
                    actualizarCotizacion();
                });
                etiqueta.appendChild(control);
                fila.appendChild(etiqueta);
            }

            const eliminar = document.createElement('button');
            eliminar.type = 'button';
            eliminar.classList.add('btn', 'btn-sm', 'accion-ishume', 'btn-outline-danger');
            eliminar.innerHTML = '<i class="fa-solid fa-trash-can" aria-hidden="true"></i> Quitar';
            eliminar.addEventListener('click', () => {
                productosVenta.splice(indice, 1);
                mostrarResumen();
            });
            fila.appendChild(eliminar);
            resumenVenta.appendChild(fila);
        });

        if (!productosVenta.length) {
            const vacio = document.createElement('p');
            vacio.textContent = 'Aún no has agregado productos.';
            resumenVenta.appendChild(vacio);
        }

        actualizarBeneficios();
        actualizarCotizacion();
    }

    selectorBeneficio?.addEventListener('change', mostrarResumen);
    mostrarResumen();

    // PANEL DE PAGOS
    const panelPagos = document.getElementById('panelPagos');
    const listaPagos = document.getElementById('listaPagos');

    // Cada fila muestra solo los datos del método elegido.
    function actualizarCamposPago(fila) {
        const metodo = fila.querySelector('.metodo-pago').selectedOptions[0]?.dataset;
        const esYape = metodo?.requiereCodigo === '1';
        const esTransferencia = metodo?.esTransferencia === '1';
        const codigo = fila.querySelector('.codigo-seguridad-pago');
        const verificado = fila.querySelector('.abono-verificado-pago');

        fila.querySelector('.campos-yape').hidden = !esYape;
        codigo.disabled = !esYape;
        codigo.required = esYape;
        codigo.value = '';

        fila.querySelector('.campos-transferencia').hidden = !esTransferencia;
        verificado.disabled = !esTransferencia;
        verificado.required = esTransferencia;
        verificado.checked = false;
    }

    listaPagos.addEventListener('change', (e) => {
        if (e.target.classList.contains('metodo-pago')) {
            const fila = e.target.closest('.fila-pago');
            actualizarCamposPago(fila);
        }
    });

    const agregarMetodoPago = document.getElementById('agregarMetodoPago');
    const cancelarPago = document.getElementById('cancelarPago');
    const confirmarVenta = document.getElementById('confirmarVenta');

    const totalPanelPago = document.getElementById('totalPanelPago');
    const totalPagos = document.getElementById('totalPagos');
    const saldoPendiente = document.getElementById('saldoPendiente');
    const minimoPago = document.getElementById('minimoPagoVenta');
    const beneficioPanelPago = document.getElementById('beneficioPanelPago');

    function obtenerTotalVenta() {
        return (cotizacion?.total || 0) / 100;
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
        minimoPago.textContent = (Math.ceil(cotizacion.total / 2) / 100).toFixed(2);
        totalPagos.textContent = sumaPagos.toFixed(2);
        saldoPendiente.textContent = Math.max(
            0,
            totalVentaActual - sumaPagos
        ).toFixed(2);
    }

    // Escuchar cambios en los importes
    listaPagos.addEventListener('input', evento => {
        if (evento.target.classList.contains('monto-pago')) {
            // Si cambia el monto, volver a confirmar el abono recibido.
            evento.target.closest('.fila-pago').querySelector('.abono-verificado-pago').checked = false;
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
        nuevaFila.querySelector('.observacion-pago').value = '';
        actualizarCamposPago(nuevaFila);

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
        nuevaFila.querySelector('.metodo-pago').focus();

        calcularPagos();
    });

    // Abrir panel de pagos
    registrarVenta.addEventListener('click', () => {
        if (!cotizacion) return;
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
            primeraFila.querySelector('.observacion-pago').value = '';
            actualizarCamposPago(primeraFila);
        }

        if (cotizacion.combos) {
            const precio = (cotizacion.precioCombo / 100).toFixed(2);
            const unidades = cotizacion.combos === 1 ? ' cuadro a S/ ' : ' cuadros a S/ ';
            beneficioPanelPago.textContent = 'Combo anuario + cuadro · ' + cotizacion.combos + unidades + precio + ' cada uno';
        } else if (beneficioProvincia?.checked) {
            beneficioPanelPago.textContent = 'Descuento de ' + beneficios.provincia.nombre + ' · S/ '
                + (cotizacion.ahorroDescuento / 100).toFixed(2);
        } else {
            beneficioPanelPago.textContent = 'Sin beneficio';
        }

        calcularPagos();
        panelPagos.showModal();
        panelPagos.querySelector('.cuerpo-pagos').scrollTop = 0;
    });

    // Cancelar el registro
    cancelarPago.addEventListener('click', () => {
        panelPagos.close();
    });

    panelPagos.addEventListener('cancel', (evento) => {
        if (confirmarVenta.disabled) evento.preventDefault();
    });

    // Confirmar venta y pagos
    confirmarVenta.addEventListener('click', async () => {
        if (confirmarVenta.disabled || !cotizacion) return;

        const total = obtenerTotalVenta();
        const filas = listaPagos.querySelectorAll('.fila-pago');

        const pagos = [];

        for (const fila of filas) {
            const metodo = fila.querySelector('.metodo-pago');
            const idMetodoPago = metodo.value;
            const montoTexto = fila.querySelector('.monto-pago').value;

            const codigoSeguridad = fila.querySelector('.codigo-seguridad-pago');
            const abonoVerificado = fila.querySelector('.abono-verificado-pago');
            const observacion = fila.querySelector('.observacion-pago').value.trim();

            const monto = Number(montoTexto);

            if (!idMetodoPago || montoTexto.trim() === '' ||
                !Number.isFinite(monto) || monto <= 0) {
                    mostrarAviso('Completa correctamente el método y el monto de cada pago.');
                return;
            }
            if (codigoSeguridad.required && !/^[0-9]{3}$/.test(codigoSeguridad.value)) {
                mostrarAviso('Ingresa los 3 dígitos del código de seguridad de Yape.');
                return;
            }
            if (abonoVerificado.required && !abonoVerificado.checked) {
                mostrarAviso('Confirma que el abono figura en la cuenta bancaria receptora.');
                return;
            }

            pagos.push({
                idMetodoPago,
                monto,
                codigoSeguridad: codigoSeguridad.value,
                abonoVerificado: abonoVerificado.checked,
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

        const minimo = Math.ceil(cotizacion.total / 2);
        if (Math.round(sumaPagos * 100) < minimo) {
            mostrarAviso('El adelanto mínimo es S/ ' + (minimo / 100).toFixed(2) + '.');
            return;
        }

        const datos = { ...datosVenta(), pagos, revision: cotizacion.revision };

        confirmarVenta.disabled = true;
        cancelarPago.disabled = true;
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

            panelPagos.close();
            await mostrarAviso('Venta registrada correctamente.', 'exito');
            window.location.href = `index.php?opcion=detalleVenta&idVenta=${encodeURIComponent(resultado.idVenta)}`;

        } catch (error) {
            mostrarAviso(error.message);
            if (error.message.startsWith('Cambiaron los precios')) {
                panelPagos.close();
                actualizarCotizacion();
            }
            confirmarVenta.disabled = false;
            cancelarPago.disabled = false;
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

    const dialogo = document.getElementById('modalFechasVenta');
    const fechasObligatorias = dialogo.dataset.fechasObligatorias === '1';
    const botonGuardar = document.getElementById('guardarFechasVenta');
    const textoGuardar = botonGuardar.textContent.trim();
    const errorFechas = document.getElementById('errorFechasVenta');
    const avisoProveedor = document.getElementById('avisoPedidoProveedor');

    if (avisoProveedor) {
        // Posponer solo el aviso. El pedido sigue abierto en Abastecimiento e Inicio.
        const claveAviso = 'ishume-aviso-proveedor-' + avisoProveedor.dataset.venta;
        try {
            if (sessionStorage.getItem(claveAviso)) avisoProveedor.hidden = true;
        } catch {
            // El pedido se puede retomar desde Inicio incluso sin almacenamiento local.
        }

        avisoProveedor.querySelectorAll('[data-posponer-aviso]').forEach(function (boton) {
            boton.addEventListener('click', function () {
                avisoProveedor.hidden = true;
                document.querySelector('.encabezado-detalle h1').focus({ preventScroll: true });
                try {
                    sessionStorage.setItem(claveAviso, '1');
                } catch {
                    // El aviso queda cerrado durante esta visita.
                }
            });
        });
    }

    function abrirFechas() {
        errorFechas.hidden = true;
        dialogo.showModal();
    }

    document.getElementById('btnEditarFechasVenta')?.addEventListener('click', abrirFechas);

    // Mientras falte una fecha, el diálogo mantiene bloqueada la navegación del panel.
    if (fechasObligatorias) {
        dialogo.addEventListener('cancel', (evento) => evento.preventDefault());
        abrirFechas();
    } else {
        document.getElementById('cerrarModalFechas')?.addEventListener('click', () => dialogo.close());
        document.getElementById('cancelarModalFechas')?.addEventListener('click', () => dialogo.close());
        dialogo.addEventListener('click', (evento) => {
            if (evento.target === dialogo) dialogo.close();
        });
    }

    formulario.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        if (botonGuardar.disabled || !formulario.reportValidity()) return;

        const fechas = Object.fromEntries(new FormData(formulario));

        try {
            errorFechas.hidden = true;
            botonGuardar.disabled = true;
            botonGuardar.textContent = 'Guardando...';

            const respuesta = await fetch('index.php?opcion=actualizarFechasVenta', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(fechas)
            });

            const resultado = await respuesta.json();
            if (!respuesta.ok || !resultado.ok) {
                throw new Error(resultado.mensaje || 'No se pudieron guardar las fechas.');
            }

            if (fechasObligatorias) {
                if (avisoProveedor) {
                    window.location.reload();
                } else {
                    window.location.replace('index.php?opcion=ventas');
                }
                return;
            }

            dialogo.close();
            await mostrarAviso(resultado.mensaje, 'exito');
            window.location.reload();
        } catch (error) {
            errorFechas.textContent = error.message;
            errorFechas.hidden = false;
        } finally {
            botonGuardar.disabled = false;
            botonGuardar.textContent = textoGuardar;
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

    const botonGuardar = document.getElementById('guardarPagoAdicional');
    const metodoPago = formularioPago.elements.idMetodoPago;
    const codigoSeguridad = formularioPago.elements.codigoSeguridad;
    const campoCodigoSeguridad = document.getElementById('campoCodigoSeguridad');
    const ayudaTransferencia = document.getElementById('ayudaAbonoTransferencia');

    function actualizarMetodoAdicional() {
        const metodoElegido = metodoPago.selectedOptions[0]?.dataset;
        const requiereCodigo = metodoElegido?.requiereCodigo === '1';
        const esTransferencia = metodoElegido?.esTransferencia === '1';
        campoCodigoSeguridad.hidden = !requiereCodigo;
        codigoSeguridad.disabled = !requiereCodigo;
        codigoSeguridad.required = requiereCodigo;
        if (!requiereCodigo) codigoSeguridad.value = '';

        ayudaTransferencia.hidden = !esTransferencia;
        botonGuardar.textContent = esTransferencia ? 'Confirmar abono recibido' : 'Registrar pago';
    }

    metodoPago.addEventListener('change', actualizarMetodoAdicional);
    actualizarMetodoAdicional();

    btnAbrirPago.addEventListener('click', () => modalPago.showModal());
    btnCerrarPago.addEventListener('click', () => modalPago.close());
    btnCancelarPago.addEventListener('click', () => modalPago.close());
    modalPago.addEventListener('cancel', (evento) => {
        if (botonGuardar.disabled) evento.preventDefault();
    });

    // Registrar pago
    formularioPago.addEventListener('submit', async (e) => {

        e.preventDefault();
        if (botonGuardar.disabled) return;

        const idVenta = formularioPago.querySelector('[name="idVenta"]').value;
        const idMetodoPago = metodoPago.value;
        const montoTexto = document.getElementById('montoPagoAdicional').value;
        const abonoVerificado = metodoPago.selectedOptions[0]?.dataset.esTransferencia === '1' && e.submitter === botonGuardar;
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

        if (codigoSeguridad.required && !/^[0-9]{3}$/.test(codigoSeguridad.value)) {
            mostrarAviso('Ingresa los 3 dígitos del código de seguridad de Yape.');
            return;
        }

        botonGuardar.disabled = true;
        btnCerrarPago.disabled = true;
        btnCancelarPago.disabled = true;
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
                    codigoSeguridad: codigoSeguridad.value,
                    observacion,
                    abonoVerificado
                })
            });

            const resultado = await respuesta.json();

            if (!respuesta.ok || !resultado.ok) {
                throw new Error(
                    resultado.mensaje || 'No se pudo registrar el pago.'
                );
            }

            modalPago.close();
            await mostrarAviso('¡Pago registrado correctamente!', 'exito');

            // Actualizar saldo e historial de pagos.
            window.location.reload();

        } catch (error) {

            console.error('Error al registrar pago:', error);
            mostrarAviso(error.message);

            botonGuardar.disabled = false;
            btnCerrarPago.disabled = false;
            btnCancelarPago.disabled = false;
            actualizarMetodoAdicional();

        }

    });

});
