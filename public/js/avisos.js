function mostrarAviso(mensaje, tipo = 'revision') {
    let aviso = document.getElementById('avisoIshume');

    if (!aviso) {
        aviso = document.createElement('dialog');
        aviso.id = 'avisoIshume';
        aviso.className = 'aviso-ishume';
        aviso.setAttribute('aria-labelledby', 'tituloAvisoIshume');
        aviso.setAttribute('aria-describedby', 'textoAvisoIshume');
        aviso.innerHTML = `
            <h2 id="tituloAvisoIshume"></h2>
            <p id="textoAvisoIshume"></p>
            <form method="dialog"><button autofocus>Aceptar</button></form>
        `;
        document.body.append(aviso);
    }

    aviso.dataset.tipo = tipo;
    aviso.querySelector('h2').textContent = tipo === 'exito' ? 'Listo' : 'Revisa la información';
    aviso.querySelector('p').textContent = mensaje;

    return new Promise(function (resolver) {
        aviso.addEventListener('close', resolver, { once: true });
        if (!aviso.open) aviso.showModal();
    });
}
