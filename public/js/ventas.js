document.addEventListener('DOMContentLoaded', () => {
    const resumenVenta = document.getElementById('resumenVenta');
    if (!resumenVenta) return;

    const totalVenta = document.getElementById('totalVenta');
    const buscarProducto = document.getElementById('buscarProducto');
    const registrarVenta = document.getElementById('registrarVenta');

    const productosVenta = JSON.parse(resumenVenta.dataset.productosPedido || '[]');
    const beneficios = JSON.parse(resumenVenta.dataset.beneficios || '{}');
    const panelBeneficios = document.getElementById('panelBeneficiosAlumnos');
    const listaAlumnos = document.getElementById('alumnosNuevaVenta');
    const avisoBeneficios = document.getElementById('estadoBeneficiosAlumnos');
    const resumenBeneficios = document.getElementById('resumenBeneficiosAlumnos');
    const plantillaAlumno = document.getElementById('plantillaBeneficioAlumno');
    const recuperarAlumno = document.getElementById('agregarBeneficioAlumno');
    const alumnosRetirados = [];

    // La solicitud aporta los nombres y los modelos que cada alumno pidió.
    const unidadesPedido = Object.fromEntries(productosVenta.map(p => [p.idModelo, p.cantidad]));
    const alumnosVenta = (beneficios.alumnos || []).map(({nombre, modelos}) => ({
        nombre,
        cuadro: modeloInicial(modelos, 'CAT-002'),
        anuario: modeloInicial(modelos, 'CAT-001'),
        beneficio: 'ninguno'
    }));

    function modeloInicial(modelos, categoria) {
        const producto = productosVenta.find(p => p.categoria === categoria && modelos.includes(p.idModelo) && unidadesPedido[p.idModelo] > 0);
        if (!producto) return '';
        unidadesPedido[producto.idModelo]--;
        return producto.idModelo;
    }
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

    function datosVenta() {
        return {
            idContrato: registrarVenta.dataset.idContrato,
            productos: productosVenta.map(({idModelo, cantidad}) => ({idModelo, cantidad})),
            alumnos: alumnosVenta
        };
    }

    function mostrarTotalesAlumnos(calculo) {
        listaAlumnos.querySelectorAll('[data-total-alumno]').forEach((total, indice) => {
            const alumno = calculo?.alumnos?.[indice];
            total.textContent = alumno ? 'S/ ' + (alumno.total / 100).toFixed(2) : '—';
        });
        const etiquetas = [];
        if (calculo?.combos) etiquetas.push('Combos ' + calculo.combos);
        if (calculo?.descuentos) etiquetas.push('Descuentos ' + calculo.descuentos);
        resumenBeneficios.textContent = etiquetas.join(' · ');
        resumenBeneficios.hidden = !etiquetas.length;
    }

    function mostrarAlumnos() {
        listaAlumnos.replaceChildren();
        recuperarAlumno.replaceChildren(new Option('Selecciona un alumno', ''));
        alumnosRetirados.forEach((alumno, indice) => recuperarAlumno.add(new Option(alumno.nombre, indice)));
        document.getElementById('recuperarAlumnoVenta').hidden = alumnosRetirados.length === 0;

        alumnosVenta.forEach((alumno, indice) => {
            const fila = plantillaAlumno.content.firstElementChild.cloneNode(true);
            const beneficio = fila.querySelector('[data-alumno-campo="beneficio"]');
            fila.querySelector('[data-alumno-nombre]').textContent = alumno.nombre;

            for (const [tipo, categoria] of [['cuadro', 'CAT-002'], ['anuario', 'CAT-001']]) {
                const celda = fila.querySelector('[data-producto-alumno="' + tipo + '"]');
                const producto = productosVenta.find(p => p.idModelo === alumno[tipo]);
                if (producto) {
                    celda.append(document.createTextNode(producto.nombre));
                    continue;
                }
                alumno[tipo] = '';
                const aviso = document.createElement('span');
                aviso.className = 'text-body-secondary';
                aviso.textContent = 'No tiene';
                const agregar = document.createElement('button');
                agregar.type = 'button';
                agregar.className = 'btn btn-sm accion-ishume btn-neutro-ishume ms-1';
                agregar.textContent = '+';
                agregar.setAttribute('aria-label', 'Agregar ' + tipo + ' a ' + alumno.nombre);
                const selector = document.createElement('select');
                selector.className = 'form-select form-select-sm mt-1';
                selector.setAttribute('aria-label', 'Modelo de ' + tipo + ' para ' + alumno.nombre);
                selector.hidden = true;
                selector.add(new Option('Selecciona un modelo', ''));
                const opciones = Array.from(document.querySelectorAll('.agregarProducto'))
                    .filter(boton => boton.dataset.idCategoria === categoria);
                opciones.forEach(({dataset}) => selector.add(new Option(dataset.nombre, dataset.id)));
                agregar.addEventListener('click', () => {
                    selector.hidden = !selector.hidden;
                    if (!selector.hidden) selector.focus();
                });
                selector.addEventListener('change', () => {
                    const modelo = opciones.find(boton => boton.dataset.id === selector.value)?.dataset;
                    if (!modelo) return;
                    const existente = productosVenta.find(p => p.idModelo === modelo.id);
                    const asignados = alumnosVenta.filter(a => a[tipo] === modelo.id).length;
                    if (!existente) {
                        productosVenta.push({idModelo: modelo.id, nombre: modelo.nombre,
                            precio: Number(modelo.precio), cantidad: 1, categoria});
                    } else if (existente.cantidad <= asignados) {
                        existente.cantidad++;
                    }
                    alumno[tipo] = modelo.id;
                    mostrarResumen();
                });
                celda.append(aviso, agregar, selector);
            }

            const combo = beneficio.querySelector('[value="combo"]');
            const provincia = beneficio.querySelector('[value="provincia"]');
            if (combo) combo.disabled = !alumno.cuadro || !alumno.anuario;
            if (provincia) provincia.disabled = !alumno.cuadro && !alumno.anuario;
            const opcion = beneficio.querySelector('[value="' + alumno.beneficio + '"]');
            if (!opcion || opcion.disabled) alumno.beneficio = 'ninguno';
            beneficio.value = alumno.beneficio;

            beneficio.addEventListener('change', () => {
                alumno.beneficio = beneficio.value;
                actualizarCotizacion();
            });
            fila.querySelector('[data-quitar-alumno]').addEventListener('click', () => {
                alumnosRetirados.push(alumnosVenta.splice(indice, 1)[0]);
                mostrarAlumnos();
                actualizarCotizacion();
            });
            listaAlumnos.append(fila);
        });
    }

    document.getElementById('abrirBeneficiosAlumnos').addEventListener('click', () => panelBeneficios.showModal());
    document.getElementById('cerrarBeneficiosAlumnos').addEventListener('click', () => panelBeneficios.close());
    recuperarAlumno.addEventListener('change', () => {
        if (recuperarAlumno.value === '') return;
        const alumno = alumnosRetirados.splice(Number(recuperarAlumno.value), 1)[0];
        for (const tipo of ['cuadro', 'anuario']) {
            const producto = productosVenta.find(p => p.idModelo === alumno[tipo]);
            if (producto && alumnosVenta.filter(a => a[tipo] === producto.idModelo).length >= producto.cantidad) alumno[tipo] = '';
        }
        alumnosVenta.push(alumno);
        mostrarAlumnos();
        actualizarCotizacion();
    });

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
            mostrarTotalesAlumnos(null);
            estadoCotizacion.hidden = true;
            avisoBeneficios.hidden = false;
            avisoBeneficios.textContent = 'Agrega cuadros o anuarios desde el catálogo de la venta.';
            return;
        }

        avisoBeneficios.hidden = true;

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
            mostrarTotalesAlumnos(cotizacion);
            registrarVenta.disabled = false;
            estadoCotizacion.hidden = true;
        } catch (error) {
            if (!solicitud.signal.aborted) {
                estadoCotizacion.textContent = error instanceof TypeError || error instanceof SyntaxError
                    ? 'No se pudo calcular el total. Vuelve a seleccionar los productos o beneficios.'
                    : error.message;
                avisoBeneficios.textContent = estadoCotizacion.textContent;
                avisoBeneficios.hidden = false;
                mostrarTotalesAlumnos(null);
            }
        }
    }

    function mostrarResumen() {
        resumenVenta.replaceChildren();
        mostrarAlumnos();

        productosVenta.forEach((producto, indice) => {
            const fila = document.createElement('div');
            const nombre = document.createElement('strong');
            nombre.textContent = producto.nombre;
            const detalle = document.createElement('p');
            detalle.textContent = 'Cantidad ' + producto.cantidad + ' · Precio normal S/ ' + producto.precio.toFixed(2);
            fila.append(nombre, detalle);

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

        actualizarCotizacion();
    }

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

        const beneficiosAplicados = [];
        if (cotizacion.combos) beneficiosAplicados.push('Combos ' + cotizacion.combos);
        if (cotizacion.descuentos) beneficiosAplicados.push('Descuentos ' + cotizacion.descuentos);
        beneficioPanelPago.textContent = beneficiosAplicados.join(' · ') || 'Sin beneficio';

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
