document.addEventListener('DOMContentLoaded', function () {

    const tabla = document.querySelector('.tabla-contenedor tbody');
    const modal = document.getElementById('modalBaja');
    const cerrarModal = document.getElementById('cerrarModalBaja');

    const idModeloInput = document.getElementById('idModeloBaja');
    const nombreModelo = document.getElementById('nombreModeloBaja');
    const stockActual = document.getElementById('stockActualBaja');

    const cantidadInput = document.getElementById('cantidadBaja');
    const motivoInput = document.getElementById('motivoBaja');

    const errorCantidad = document.getElementById('errorCantidadBaja');
    const errorMotivo = document.getElementById('errorMotivoBaja');

    tabla.addEventListener('click', function (evento) {
        const boton = evento.target.closest('.boton-baja');
        if (!boton) return;

        idModeloInput.value = boton.dataset.id;
        nombreModelo.textContent = boton.dataset.nombre;
        stockActual.textContent = boton.dataset.stock;

        cantidadInput.value = '';
        motivoInput.value = '';
        errorCantidad.textContent = '';
        errorMotivo.textContent = '';
        modal.classList.add('mostrar');
    });

    function cerrar() {
        modal.classList.remove('mostrar');
    }

    cerrarModal.addEventListener('click', cerrar);

    modal.addEventListener('click', function (evento) {

        if (evento.target === modal) {
            cerrar();
        }

    });

});
