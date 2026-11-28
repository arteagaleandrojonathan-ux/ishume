// Consultar cambios sin recargar la página ni reemplazar formularios abiertos.
function seguirCatalogo(actualizar, urlVersion = 'index.php?opcion=versionCatalogo', intervalo = 5000) {
    let version = '';
    let revisando = false;

    async function revisar() {
        if (revisando) return;
        revisando = true;
        try {
            const respuesta = await fetch(urlVersion, { cache: 'no-store' });
            if (!respuesta.ok) return;
            const nueva = (await respuesta.text()).trim();
            if (!/^[a-f0-9]{64}$/.test(nueva) || nueva === version) return;
            if (await actualizar()) version = nueva;
        } catch (error) {
            // Si localhost no responde, conservar lo que está en pantalla y reintentar.
        } finally {
            revisando = false;
        }
    }

    revisar();
    setInterval(function () {
        if (!document.hidden) revisar();
    }, intervalo);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) revisar();
    });
    window.addEventListener('storage', function (evento) {
        if (evento.key === 'ishume-catalogo-actualizado') revisar();
    });
}

async function leerVistaCatalogo(url = location.href) {
    const respuesta = await fetch(url, { cache: 'no-store' });
    if (!respuesta.ok) throw new Error('No se pudo actualizar la vista.');
    return new DOMParser().parseFromString(await respuesta.text(), 'text/html');
}

document.addEventListener('DOMContentLoaded', function () {
    const tabla = document.querySelector('.tabla-contenedor tbody');
    const catalogo = document.querySelector('.catalogos-proveedores');

    if (tabla) {
        seguirCatalogo(async function () {
            const panelAbierto = '.modal-editar, #modalBaja.mostrar, #panelDetalle.abierto';
            if (document.querySelector(panelAbierto)) return false;
            const vista = await leerVistaCatalogo();
            const filas = vista.querySelector('.tabla-contenedor tbody');
            const paginas = vista.querySelector('.paginacion');
            if (!filas || !paginas || document.querySelector(panelAbierto)) return false;

            tabla.innerHTML = filas.innerHTML;
            document.querySelector('.paginacion').innerHTML = paginas.innerHTML;
            for (const id of ['filtroMarco', 'filtroNivel', 'filtroColor', 'filtroCategoria']) {
                const filtro = document.getElementById(id);
                const nuevo = vista.getElementById(id);
                if (!filtro || !nuevo || filtro.innerHTML === nuevo.innerHTML) continue;
                const valor = filtro.value;
                filtro.innerHTML = nuevo.innerHTML;
                filtro.value = Array.from(filtro.options).some(opcion => opcion.value === valor) ? valor : '';
            }
            return true;
        });
    }

    if (catalogo) {
        seguirCatalogo(async function () {
            const vista = await leerVistaCatalogo();
            const nuevo = vista.querySelector('.catalogos-proveedores');
            if (!nuevo) return false;
            if (catalogo.innerHTML !== nuevo.innerHTML) catalogo.innerHTML = nuevo.innerHTML;
            return true;
        });
    }
});
