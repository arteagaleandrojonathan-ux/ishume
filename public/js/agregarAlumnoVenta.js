const buscarModeloAlumno = document.getElementById('buscarModeloAlumno');
const cuadrosAlumno = document.querySelectorAll('[data-modelo-alumno]');
const sinModelosAlumno = document.getElementById('sinModelosAlumno');

// Buscar en las tarjetas y mantener a la vista el cuadro elegido.
buscarModeloAlumno.addEventListener('input', () => {
    const texto = buscarModeloAlumno.value.trim().toLocaleLowerCase('es');
    let visibles = 0;
    cuadrosAlumno.forEach(cuadro => {
        cuadro.hidden = !cuadro.dataset.modeloAlumno.toLocaleLowerCase('es').includes(texto)
            && !cuadro.querySelector('input').checked;
        if (!cuadro.hidden) visibles++;
    });
    sinModelosAlumno.hidden = visibles > 0;
});
// Mostrar solo los campos del método elegido para el producto adicional.
const pagoAdicionalAlumno = document.getElementById('pagoProductoAdicional');
if (pagoAdicionalAlumno) {
    const form = pagoAdicionalAlumno.closest('form');
    const campos = document.getElementById('camposPagoAdicion');
    const medio = form.elements.metodoAdicion;
    const monto = document.getElementById('importeProductoAdicional');

    function mostrarPagoProducto() {
        const precio = form.querySelector('[name="idModelo"]:checked')?.dataset.precio;
        monto.textContent = precio === undefined ? '' : '· S/ ' + Number(precio).toFixed(2);
        campos.hidden = form.elements.pagoAdicion.value !== 'ahora';
        campos.disabled = campos.hidden;

        const datos = medio.selectedOptions[0].dataset;
        for (const [nombre, mostrar] of [['codigoAdicion', datos.yape === '1'], ['transferenciaAdicion', datos.transferencia === '1']]) {
            const campo = form.elements[nombre];
            campo.closest('label').hidden = !mostrar;
            campo.disabled = !mostrar;
            campo.required = mostrar;
        }
    }

    form.addEventListener('change', mostrarPagoProducto);
    mostrarPagoProducto();
}
