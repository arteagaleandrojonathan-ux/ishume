const puntoAbastecimiento = document.getElementById('puntoAbastecimiento');

if (puntoAbastecimiento) {
    async function actualizarAbastecimiento() {
        if (document.hidden) return;

        try {
            const respuesta = await fetch('index.php?opcion=estadoAbastecimiento');
            if (!respuesta.ok) return;
            const estado = await respuesta.json();
            puntoAbastecimiento.hidden = !estado.pendiente;
        } catch {
            // Volver a consultar en la siguiente actualización.
        }
    }

    actualizarAbastecimiento();
    setInterval(actualizarAbastecimiento, 15000);
    document.addEventListener('visibilitychange', actualizarAbastecimiento);
}
