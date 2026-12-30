// Desenha os gráficos de antes e depois a partir do atributo data-grafico.
document.querySelectorAll('canvas[data-grafico]').forEach((canvas) => {
    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: ['Antes', 'Depois'],
            datasets: [{
                data: JSON.parse(canvas.dataset.grafico),
                backgroundColor: ['#8fbfa5', '#146c43'],
                maxBarThickness: 60,
            }],
        },
        options: {
            animation: false,
            maintainAspectRatio: false,
            locale: 'pt-BR',
            plugins: { legend: { display: false } },
            // O eixo começa em zero para as barras não exagerarem diferenças pequenas.
            scales: { y: { beginAtZero: true }, x: { grid: { display: false } } },
        },
    });
});
