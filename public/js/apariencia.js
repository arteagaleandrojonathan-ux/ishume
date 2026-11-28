// Leer la paleta antes de mostrar el menú y guardarla en este navegador.
const temasIshume = ['ishume', 'cobre', 'marfil', 'naranja-claro', 'marfil-claro', 'cobre-claro'];
let temaGuardado = 'ishume';
try {
    const anterior = localStorage.getItem('ishume-tema');
    const equivalencias = { oceano: 'cobre', bosque: 'marfil' };
    const tema = equivalencias[anterior] ?? anterior;
    if (temasIshume.includes(tema)) temaGuardado = tema;
} catch (error) {}
document.documentElement.dataset.tema = temaGuardado;

document.addEventListener('DOMContentLoaded', function () {
    const formulario = document.getElementById('formApariencia');
    if (!formulario) return;

    const aviso = document.getElementById('estadoApariencia');
    formulario.elements.tema.value = temaGuardado;
    formulario.addEventListener('submit', function (evento) {
        evento.preventDefault();
        const tema = formulario.elements.tema.value;
        if (!temasIshume.includes(tema)) return;

        document.documentElement.dataset.tema = tema;
        try {
            localStorage.setItem('ishume-tema', tema);
            aviso.textContent = 'Paleta guardada en este navegador.';
        } catch (error) {
            aviso.textContent = 'Paleta aplicada durante esta visita.';
        }
    });
});
