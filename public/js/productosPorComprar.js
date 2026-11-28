function prepararSolicitudCompra() {
    // El lápiz abre el borrador y los cambios se aplican al enlace de esta ficha.
    document.querySelectorAll('.ficha-mensaje-proveedor').forEach(function (ficha) {
        const texto = ficha.querySelector('[data-texto-whatsapp]');
        const enlace = ficha.querySelector('[data-enlace-whatsapp]');
        if (!enlace) return;

        const url = new URL(enlace.href);
        texto.addEventListener('input', function () {
            url.searchParams.set('text', texto.value);
            enlace.href = url.href;
        });
    });

    const formulario = document.getElementById('formComprarSolicitud');
    const boton = document.getElementById('registrarSolicitud');
    if (!formulario || !boton) return;

    const productos = formulario.querySelectorAll('tr[data-proveedor]');
    const panel = document.getElementById('pagosSolicitud');
    const plantilla = document.getElementById('plantillaPagoSolicitud');

    function soles(centavos) {
        return 'S/ ' + (centavos / 100).toFixed(2);
    }

    // Cada proveedor tiene su propio importe y confirmación de pago.
    function mostrarPagos() {
        const grupos = {};
        productos.forEach(function (fila) {
            const id = fila.dataset.proveedor;
            const subtotal = Number(fila.dataset.subtotal);
            const nombre = fila.querySelector('[data-nombre-proveedor]').textContent.trim();
            grupos[id] ??= { nombre: nombre, total: 0, anuarios: 0 };
            grupos[id].total += subtotal;
            if (fila.dataset.anuario === '1') grupos[id].anuarios += subtotal;
        });

        Object.entries(grupos).forEach(function ([id, grupo]) {
            const tarjeta = plantilla.content.firstElementChild.cloneNode(true);
            const campo = {};
            tarjeta.querySelectorAll('[data-campo]').forEach(function (control) {
                const nombre = control.dataset.campo;
                campo[nombre] = control;
                control.name = 'pago[' + id + '][' + nombre + ']';
            });

            const cuadros = grupo.total - grupo.anuarios;
            tarjeta.querySelector('legend').textContent = grupo.nombre;
            tarjeta.querySelector('[data-resumen]').textContent =
                'Cuadros ' + soles(cuadros) + ' · Anuarios ' + soles(grupo.anuarios);
            campo.total.value = grupo.total;
            campo.totalAnuarios.value = grupo.anuarios;
            campo.abono.max = (grupo.anuarios / 100).toFixed(2);
            tarjeta.querySelector('div[data-anuarios]').hidden = grupo.anuarios === 0;

            function actualizarPago() {
                const abono = Math.round(Number(campo.abono.value) * 100);
                const aPagar = cuadros + abono;
                const necesitaPago = aPagar > 0;
                const necesitaMotivo = grupo.anuarios > 0 && abono === 0 && necesitaPago;
                const usaYape = necesitaPago && campo.metodo.value === 'yape';

                let errorAbono = '';
                if (abono > grupo.anuarios) {
                    errorAbono = 'El abono no puede superar ' + soles(grupo.anuarios) + '.';
                } else if (!necesitaPago) {
                    errorAbono = 'Ingresa un abono mayor a S/ 0.00.';
                }
                campo.abono.setCustomValidity(errorAbono);
                tarjeta.querySelector('[data-pagado]').textContent = 'A pagar ahora ' + soles(aPagar);
                tarjeta.querySelector('[data-motivo]').hidden = !necesitaMotivo;
                campo.motivo.required = necesitaMotivo;
                tarjeta.querySelector('[data-confirmacion]').hidden = !necesitaPago;
                campo.metodo.required = necesitaPago;
                campo.confirmado.required = necesitaPago;
                tarjeta.querySelector('[data-seguridad]').hidden = !usaYape;
                campo.seguridad.required = usaYape;
                campo.seguridad.disabled = !usaYape;
                tarjeta.querySelector('[data-yape-alexis]').hidden = !usaYape || id !== 'PRV-TEST';
            }

            function revisarConfirmacion() {
                campo.confirmado.checked = false;
                actualizarPago();
            }

            campo.abono.addEventListener('input', revisarConfirmacion);
            campo.metodo.addEventListener('change', revisarConfirmacion);
            actualizarPago();
            panel.appendChild(tarjeta);
        });
        boton.disabled = false;
    }

    mostrarPagos();
}

document.addEventListener('DOMContentLoaded', function () {
    prepararPagoConsolidado();
    prepararSolicitudCompra();
    const selector = document.getElementById('selectorConsolidado');
    if (selector) {
        actualizarConsolidado(selector);
        return;
    }

    const mesa = document.querySelector('.mesa-solicitudes');
    if (!mesa) return;

    const lista = mesa.querySelector('.lista-pedidos');
    const bandejaVacia = mesa.querySelector('[data-bandeja-vacia]');
    const detalle = mesa.querySelector('.detalle-solicitudes');
    const contadores = document.querySelectorAll('[data-contador-solicitudes]');
    let contenidoDetalle = detalle.innerHTML;
    let detallePendiente = null;
    let borrador = false;

    detalle.addEventListener('input', function () { borrador = true; });
    detalle.addEventListener('change', function () { borrador = true; });

    // Actualizar el detalle cuando se puede conservar lo que está editando la administradora.
    function aplicarDetalle() {
        if (!detallePendiente || borrador || detalle.querySelector('details[open]')) return;
        const nuevoDetalle = detallePendiente;
        detallePendiente = null;
        contenidoDetalle = nuevoDetalle.innerHTML;
        detalle.dataset.solicitud = nuevoDetalle.dataset.solicitud;
        detalle.innerHTML = contenidoDetalle;
        prepararSolicitudCompra();
    }

    detalle.addEventListener('toggle', aplicarDetalle, true);

    // Las solicitudes nuevas y los contadores se actualizan aunque haya un pago abierto.
    seguirCatalogo(async function () {
        const url = new URL(location.href);
        url.searchParams.set('actualizar', 'bandeja');
        url.searchParams.set('estado', mesa.dataset.pestana);
        if (detalle.dataset.solicitud) url.searchParams.set('solicitud', detalle.dataset.solicitud);
        else url.searchParams.delete('solicitud');

        const vista = await leerVistaCatalogo(url);
        const nuevaLista = vista.querySelector('.lista-pedidos');
        const nuevoDetalle = vista.querySelector('.detalle-solicitudes');
        if (!nuevaLista || !nuevoDetalle) return false;

        if (nuevaLista.innerHTML !== lista.innerHTML) {
            const foco = lista.contains(document.activeElement) ? document.activeElement.dataset.solicitud : '';
            const desplazamiento = lista.scrollTop;
            lista.innerHTML = nuevaLista.innerHTML;
            lista.scrollTop = desplazamiento;
            if (foco) lista.querySelector('[data-solicitud="' + foco + '"]')?.focus({ preventScroll: true });
        }
        bandejaVacia.hidden = lista.childElementCount > 0;
        contadores.forEach(function (contador) {
            const nuevo = vista.querySelector('[data-contador-solicitudes="' + contador.dataset.contadorSolicitudes + '"]');
            if (nuevo && contador.textContent !== nuevo.textContent) contador.textContent = nuevo.textContent;
        });

        detallePendiente = nuevoDetalle.innerHTML !== contenidoDetalle ? nuevoDetalle : null;
        aplicarDetalle();
        return true;
    }, 'index.php?opcion=versionCatalogo&bandeja=1', 3000);
});

// Actualizar la suma cuando cambia un contrato y descartar respuestas anteriores.
function actualizarConsolidado(selector) {
    const panel = document.getElementById('resumenConsolidado');
    let solicitud = null;
    selector.addEventListener('change', async function () {
        solicitud?.abort();
        const actual = new AbortController();
        solicitud = actual;
        const url = new URL(panel.dataset.url, location.href);
        url.searchParams.set('vista', 'resumen');
        selector.querySelectorAll('input:checked').forEach(function (opcion) {
            url.searchParams.append('solicitudes[]', opcion.value);
        });
        panel.setAttribute('aria-busy', 'true');

        try {
            const respuesta = await fetch(url, { signal: actual.signal, cache: 'no-store' });
            if (!respuesta.ok) throw new Error('No se pudo actualizar el resumen.');
            const html = await respuesta.text();
            if (actual.signal.aborted) return;
            panel.innerHTML = html;
        } catch (error) {
            if (!actual.signal.aborted) {
                panel.innerHTML = '<div class="alert alert-warning" role="alert">No se pudo actualizar el resumen. Vuelve a seleccionar los contratos.</div>';
            }
        } finally {
            if (solicitud === actual) panel.removeAttribute('aria-busy');
        }
    });
}

// Cada bloque habilita su pago después de abrir su propio chat.
function prepararPagoConsolidado() {
    const panel = document.getElementById('panelPagoConsolidado');
    if (!panel) return;

    const formulario = document.getElementById('formPagoConsolidado');
    const medio = document.getElementById('medioPagoConsolidado');
    const total = document.getElementById('totalCotizadoConsolidado');
    const monto = document.getElementById('montoPagoConsolidado');
    const saldo = document.getElementById('saldoPagoConsolidado');
    const errorPago = document.getElementById('errorPagoConsolidado');
    const datosYape = document.getElementById('datosYapeConsolidado');
    const qr = document.getElementById('qrYapeConsolidado');
    const espacioQr = document.getElementById('espacioQrConsolidado');
    let precioAnterior = '';

    function mostrarImportes() {
        const totalCentavos = Math.round(Number(total.value) * 100);
        const pagadoCentavos = Math.round(Number(monto.value) * 100);
        const excedido = pagadoCentavos > totalCentavos && total.value !== '';
        const mensaje = excedido ? 'El pago no puede superar el total cotizado.' : '';
        monto.setCustomValidity(mensaje);
        errorPago.textContent = mensaje;
        errorPago.hidden = !excedido;
        saldo.hidden = !total.value || !monto.value || excedido || pagadoCentavos <= 0;
        saldo.textContent = 'Saldo pendiente S/ ' + ((totalCentavos - pagadoCentavos) / 100).toFixed(2);
    }

    total.addEventListener('input', function () {
        if (!monto.value || monto.value === precioAnterior) monto.value = total.value;
        precioAnterior = total.value;
        mostrarImportes();
    });
    monto.addEventListener('input', mostrarImportes);
    medio.addEventListener('change', function () {
        datosYape.hidden = medio.value !== 'yape';
        datosYape.disabled = datosYape.hidden;
    });

    document.addEventListener('click', async function (evento) {
        const enlace = evento.target.closest('[data-abrir-whatsapp-consolidado]');
        const botonPago = evento.target.closest('[data-pagar-proveedor]');
        if (!enlace && !botonPago) return;

        const bloque = (enlace || botonPago).closest('[data-bloque-proveedor]');
        if (bloque.closest('[aria-busy="true"]')) {
            evento.preventDefault();
            return;
        }

        const contexto = document.getElementById('formPedidoProveedor');
        if (enlace) {
            // El enlace abre el chat. El sistema registra esa acción antes de habilitar el pago.
            const estado = bloque.querySelector('[data-estado-whatsapp]');
            const pago = bloque.querySelector('[data-pagar-proveedor]');
            const datos = new FormData(contexto);
            datos.set('estado', 'ABRIR_WHATSAPP');
            datos.set('proveedor', bloque.dataset.bloqueProveedor);
            datos.set('revision', bloque.dataset.revision);
            try {
                const respuesta = await fetch(formulario.action, { method: 'POST', body: datos });
                const resultado = await respuesta.json();
                if (!respuesta.ok) throw new Error(resultado.error);
                pago.disabled = false;
                estado.textContent = 'WhatsApp abierto. Registra el pago cuando tengas la cotización.';
            } catch (error) {
                estado.textContent = error.message || 'No se pudo habilitar el pago. Vuelve a abrir WhatsApp.';
            }
            return;
        }

        formulario.reset();
        precioAnterior = '';
        const campos = Array.from(contexto.querySelectorAll('input'), campo => campo.cloneNode());
        formulario.querySelector('[data-contexto-pago]').replaceChildren(...campos);
        formulario.elements.proveedor.value = bloque.dataset.bloqueProveedor;
        formulario.elements.revision.value = bloque.dataset.revision;
        document.getElementById('proveedorPagoConsolidado').textContent = bloque.dataset.nombre;
        document.getElementById('numeroYapeConsolidado').textContent = bloque.dataset.telefono || 'Sin configurar';
        qr.hidden = !bloque.dataset.qr;
        espacioQr.hidden = !qr.hidden;
        if (qr.hidden) qr.removeAttribute('src');
        else qr.src = bloque.dataset.qr;
        medio.dispatchEvent(new Event('change'));
        mostrarImportes();
        panel.showModal();
    });

    panel.querySelector('[data-cerrar-pago]').addEventListener('click', function () { panel.close(); });
    formulario.addEventListener('submit', function () {
        formulario.querySelector('button[type="submit"]').disabled = true;
    });
}
