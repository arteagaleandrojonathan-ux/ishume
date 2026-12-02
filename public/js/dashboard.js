const dialogoResumen = document.getElementById('inicio-resumen-mensual');
const mesesResumen = dialogoResumen.querySelectorAll('[data-resumen-mes]');
const navegacionResumen = dialogoResumen.querySelector('[data-resumen-navegacion]');
const posicionResumen = dialogoResumen.querySelector('[data-resumen-posicion]');
const botonAnterior = navegacionResumen.querySelector('[data-resumen-paso="-1"]');
const botonSiguiente = navegacionResumen.querySelector('[data-resumen-paso="1"]');
let mesMostrado = 0;

// El carrusel deja visible un solo mes y actualiza los controles en los extremos.
function mostrarMesResumen() {
    mesesResumen.forEach((mes, indice) => {
        mes.hidden = indice !== mesMostrado;
    });

    navegacionResumen.hidden = mesesResumen.length < 2;
    if (!mesesResumen.length) return;

    posicionResumen.textContent = (mesMostrado + 1) + ' de ' + mesesResumen.length;
    posicionResumen.setAttribute('aria-label', mesesResumen[mesMostrado].dataset.resumenMes + ', ' + posicionResumen.textContent);
    botonAnterior.disabled = mesMostrado === 0;
    botonSiguiente.disabled = mesMostrado === mesesResumen.length - 1;
}

function moverMesResumen(paso) {
    const destino = mesMostrado + paso;
    if (destino < 0 || destino >= mesesResumen.length) return;

    const botonActivo = document.activeElement;
    mesMostrado = destino;
    mostrarMesResumen();

    if (botonActivo === botonAnterior && botonAnterior.disabled) botonSiguiente.focus();
    if (botonActivo === botonSiguiente && botonSiguiente.disabled) botonAnterior.focus();
}

// Abrir el último mes cerrado del año seleccionado.
document.querySelector('[data-resumen-abrir]').addEventListener('click', () => {
    mesMostrado = Math.max(0, mesesResumen.length - 1);
    mostrarMesResumen();
    dialogoResumen.showModal();
});

botonAnterior.addEventListener('click', () => moverMesResumen(-1));
botonSiguiente.addEventListener('click', () => moverMesResumen(1));
dialogoResumen.querySelector('[data-resumen-cerrar]').addEventListener('click', () => dialogoResumen.close());
dialogoResumen.addEventListener('keydown', (evento) => {
    if (evento.key === 'ArrowLeft' || evento.key === 'ArrowRight') {
        evento.preventDefault();
        moverMesResumen(evento.key === 'ArrowLeft' ? -1 : 1);
    }
});

// Esperar mientras se escribe y descartar resultados de búsquedas anteriores.
function prepararBuscadorColegios() {
    const formulario = document.getElementById('buscarColegioInicio');
    const campo = document.getElementById('colegioInicio');
    const resultados = document.getElementById('resultadosColegiosInicio');
    const aviso = document.getElementById('avisoBusquedaInicio');
    let espera;
    let consulta;

    function recordarBusqueda(nombre) {
        const url = new URL(location.href);
        if (nombre) url.searchParams.set('colegio', nombre);
        else url.searchParams.delete('colegio');
        history.replaceState(null, '', url);
    }

    async function buscar(nombre) {
        const actual = new AbortController();
        consulta = actual;
        aviso.textContent = 'Buscando colegios…';
        aviso.hidden = false;

        const url = new URL(formulario.action);
        url.searchParams.set('opcion', 'buscarColegioPanel');
        url.searchParams.set('colegio', nombre);
        try {
            const respuesta = await fetch(url, { signal: actual.signal, cache: 'no-store' });
            if (!respuesta.ok) throw new Error();

            const html = await respuesta.text();
            if (actual.signal.aborted) return;
            resultados.innerHTML = html;
            resultados.hidden = false;
            aviso.hidden = true;
            recordarBusqueda(nombre);
        } catch (error) {
            if (actual.signal.aborted) return;
            aviso.textContent = 'No se pudo buscar. Intenta de nuevo.';
        }
    }

    function programarBusqueda(demora) {
        clearTimeout(espera);
        consulta?.abort();
        resultados.hidden = true;
        aviso.hidden = true;
        const nombre = campo.value.trim();
        if (nombre.length < 2) {
            recordarBusqueda('');
            return;
        }
        espera = setTimeout(() => buscar(nombre), demora);
    }

    campo.addEventListener('input', () => programarBusqueda(250));
    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        programarBusqueda(0);
    });
}

prepararBuscadorColegios();
