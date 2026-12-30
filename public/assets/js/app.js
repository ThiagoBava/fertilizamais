// Confirma ações destrutivas e aciona a impressão do relatório.
document.addEventListener('submit', (evento) => {
    const mensagem = evento.target.dataset.confirmar;
    if (mensagem && !window.confirm(mensagem)) {
        evento.preventDefault();
    }
});

document.querySelector('[data-imprimir]')?.addEventListener('click', () => window.print());
