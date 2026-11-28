const formObsequio = document.getElementById('formObsequio');

if (formObsequio) {
    const cantidad = formObsequio.elements.cantidadAlumnos;
    const avisoMinimo = document.getElementById('avisoMinimoObsequio');
    const regaloGrupo = document.getElementById('regaloGrupoObsequio');
    const minCuadro = Number(formObsequio.dataset.minCuadro);
    const minPlaca = Number(formObsequio.dataset.minPlaca);
    const opcionesPlaca = formObsequio.querySelectorAll('[data-respuesta-placa]');

    // Mostrar los obsequios que corresponden al total del aula.
    function mostrarObsequios() {
        const alumnos = cantidad.valueAsNumber;
        avisoMinimo.hidden = !cantidad.validity.valid || alumnos >= minCuadro;
        regaloGrupo.hidden = !cantidad.validity.valid || alumnos < minPlaca;
        regaloGrupo.disabled = regaloGrupo.hidden;
    }

    // Solo se puede enviar una opción de la respuesta activa.
    function mostrarRespuestaPlaca() {
        const respuesta = formObsequio.elements.respuestaPlaca.value;
        opcionesPlaca.forEach(opciones => {
            opciones.hidden = opciones.dataset.respuestaPlaca !== respuesta;
            opciones.disabled = opciones.hidden;
        });
    }

    cantidad.addEventListener('input', mostrarObsequios);
    formObsequio.querySelectorAll('[name="respuestaPlaca"]').forEach(control => {
        control.addEventListener('change', mostrarRespuestaPlaca);
    });
    mostrarObsequios();
    mostrarRespuestaPlaca();

    const detalle = document.getElementById('detalleObsequio');
    const cerrar = document.getElementById('cerrarDetalleObsequio');

    // Cerrar con Escape devuelve al mismo contrato en la lista.
    detalle.addEventListener('cancel', evento => {
        evento.preventDefault();
        window.location.assign(cerrar.href);
    });
    detalle.showModal();
}
