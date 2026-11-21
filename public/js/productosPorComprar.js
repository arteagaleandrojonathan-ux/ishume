document.addEventListener('DOMContentLoaded', function () {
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
                const necesitaMotivo = grupo.anuarios > 0 && abono === 0;
                const usaYape = necesitaPago && campo.metodo.value === 'yape';

                campo.abono.setCustomValidity(abono > grupo.anuarios
                    ? 'El abono no puede superar ' + soles(grupo.anuarios) + '.' : '');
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
});
