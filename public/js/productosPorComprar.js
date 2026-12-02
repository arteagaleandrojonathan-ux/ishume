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
        if (!detallePendiente || borrador || detalle.querySelector('details[open]') ||
            document.getElementById('panelPagoConsolidado')?.open) return;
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
    const cotizacionCuadros = document.getElementById('cotizacionCuadros');
    const cotizacionAnuarios = document.getElementById('cotizacionAnuarios');
    const cuadros = document.getElementById('totalCotizadoCuadros');
    const anuarios = document.getElementById('totalCotizadoAnuarios');
    const registroPago = document.getElementById('registroPagoConsolidado');
    const pagoCuadros = document.getElementById('pagoCuadrosConsolidado');
    const pagoAnuarios = document.getElementById('pagoAnuariosConsolidado');
    const importePagoCuadros = document.getElementById('importePagoCuadrosConsolidado');
    const filaSaldo = document.getElementById('filaSaldoConsolidado');
    const botonRegistrar = formulario.querySelector('button[type="submit"]');
    const abono = document.getElementById('abonoCotizadoAnuarios');
    const motivo = document.getElementById('motivoAnuariosSinAbono');
    const motivoTexto = document.getElementById('motivoCotizadoAnuarios');
    const confirmacion = formulario.elements['pago[confirmado]'];
    const errorCotizacion = document.getElementById('errorCotizacionConsolidada');
    const errorPago = document.getElementById('errorPagoConsolidado');
    const datosYape = document.getElementById('datosYapeConsolidado');
    const qr = document.getElementById('qrYapeConsolidado');
    const espacioQr = document.getElementById('espacioQrConsolidado');
    const centavos = campo => Math.round(Number(campo.value) * 100);
    const soles = importe => 'S/ ' + (importe / 100).toFixed(2);
    const importeValido = campo => campo.validity.valid && /^\d{1,8}(\.\d{1,2})?$/.test(campo.value);

    // Los campos de pago aparecen solo con una cotización válida para cada tipo.
    function mostrarImportes() {
        const camposCotizacion = [cuadros, anuarios].filter(campo => !campo.matches(':disabled'));
        const importeCuadros = cotizacionCuadros.disabled ? 0 : centavos(cuadros);
        const importeAnuarios = cotizacionAnuarios.disabled ? 0 : centavos(anuarios);
        const total = importeCuadros + importeAnuarios;
        let mensajeCotizacion = '';
        if (camposCotizacion.some(campo => campo.validity.badInput || (campo.value !== '' && !importeValido(campo)))) {
            mensajeCotizacion = 'Ingresa importes mayores a S/ 0.00 con hasta dos decimales.';
        } else if (total > 9999999999) {
            mensajeCotizacion = 'El total supera el máximo permitido por compra.';
        }
        const cotizacionCompleta = camposCotizacion.length > 0 && camposCotizacion.every(importeValido) && !mensajeCotizacion;
        errorCotizacion.textContent = mensajeCotizacion;
        errorCotizacion.hidden = !mensajeCotizacion;
        registroPago.hidden = registroPago.disabled = !cotizacionCompleta;
        botonRegistrar.hidden = botonRegistrar.disabled = !cotizacionCompleta;
        if (!cotizacionCompleta) return;

        const hayAnuarios = !cotizacionAnuarios.disabled;
        const hayCuadros = !cotizacionCuadros.disabled;
        importePagoCuadros.value = (importeCuadros / 100).toFixed(2);

        const abonoAnuarios = hayAnuarios ? centavos(abono) : 0;
        const necesitaMotivo = hayCuadros && hayAnuarios && abono.value !== '' && abonoAnuarios === 0;
        motivo.hidden = !necesitaMotivo;
        motivoTexto.disabled = !necesitaMotivo;
        motivoTexto.required = necesitaMotivo;

        abono.setCustomValidity('');
        let mensaje = '';
        if (hayAnuarios && abonoAnuarios > importeAnuarios) {
            mensaje = 'El abono no puede superar el total de anuarios.';
        } else if (hayAnuarios && (abono.validity.badInput || (abono.value !== '' && !importeValido(abono)))) {
            mensaje = 'Ingresa un abono válido con hasta dos decimales.';
        }
        abono.setCustomValidity(mensaje);
        errorPago.textContent = mensaje;
        errorPago.hidden = !mensaje;
        const pagoValido = !hayAnuarios || importeValido(abono);
        panel.querySelector('[data-total-cotizado]').textContent = soles(total);
        panel.querySelector('[data-pago-cotizado]').textContent = pagoValido ? soles(importeCuadros + abonoAnuarios) : '—';
        panel.querySelector('[data-saldo-cotizado]').textContent = pagoValido ? soles(importeAnuarios - abonoAnuarios) : '—';
    }

    [cuadros, anuarios, abono].forEach(function (campo) {
        campo.addEventListener('input', function () {
            confirmacion.checked = false;
            mostrarImportes();
        });
    });
    medio.addEventListener('change', function () {
        confirmacion.checked = false;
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
        cotizacionCuadros.hidden = cotizacionCuadros.disabled = bloque.dataset.cuadros !== '1';
        cotizacionAnuarios.hidden = cotizacionAnuarios.disabled = bloque.dataset.anuarios !== '1';
        pagoCuadros.hidden = pagoCuadros.disabled = cotizacionCuadros.disabled;
        pagoAnuarios.hidden = pagoAnuarios.disabled = cotizacionAnuarios.disabled;
        filaSaldo.hidden = cotizacionAnuarios.disabled;
        abono.min = cotizacionCuadros.disabled ? '0.01' : '0';
        abono.value = !cotizacionCuadros.disabled && !cotizacionAnuarios.disabled ? '0' : '';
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
        panel.scrollTop = 0;
    });

    panel.querySelector('[data-cerrar-pago]').addEventListener('click', function () { panel.close(); });
    formulario.addEventListener('submit', function () {
        botonRegistrar.disabled = true;
    });
}
