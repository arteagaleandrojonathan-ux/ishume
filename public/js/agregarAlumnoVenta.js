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
