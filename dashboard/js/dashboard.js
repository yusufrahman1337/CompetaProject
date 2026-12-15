// Draws each <canvas data-chart="..."> as a bar chart with Chart.js
document.querySelectorAll('canvas[data-chart]').forEach(function (canvas) {
    var data = JSON.parse(canvas.dataset.chart);
    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [{ data: data.values, backgroundColor: '#2e5597' }]
        },
        options: {
            indexAxis: 'y',
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true, ticks: { precision: 0 } } },
            // clicking a bar opens the findings list filtered by it
            onClick: function (event, items) {
                if (items.length) {
                    window.location.href = data.links[items[0].index];
                }
            }
        }
    });
});
