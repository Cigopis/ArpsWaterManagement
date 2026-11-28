import Chart from 'chart.js/auto';

window.Chart = Chart;

window.initWaterMeterCharts = function initWaterMeterCharts() {
    const adminTrendCanvas = document.getElementById('adminAccumulationChart');
    if (adminTrendCanvas && adminTrendCanvas.dataset.chart) {
        const data = JSON.parse(adminTrendCanvas.dataset.chart);
        new Chart(adminTrendCanvas, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        type: 'line',
                        label: 'Hasil Akhir Akumulasi (Kemarin + Hari Ini)',
                        data: data.accumulated_series,
                        borderColor: '#059669',
                        backgroundColor: 'rgba(16, 185, 129, 0.14)',
                        borderWidth: 3,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#059669',
                        tension: 0.32,
                        fill: true,
                        order: 0,
                    },
                    {
                        type: 'bar',
                        label: 'Meter Hari Ini (m³)',
                        data: data.today_series,
                        backgroundColor: 'rgba(2, 132, 199, 0.85)',
                        borderColor: '#0284c7',
                        borderWidth: 1,
                        borderRadius: 6,
                        order: 1,
                    },
                    {
                        type: 'bar',
                        label: 'Meter Hari Kemarin (m³)',
                        data: data.yesterday_series,
                        backgroundColor: 'rgba(148, 163, 184, 0.55)',
                        borderColor: '#94a3b8',
                        borderWidth: 1,
                        borderRadius: 6,
                        order: 2,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 16,
                            font: { size: 12 },
                        },
                    },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => `${ctx.dataset.label}: ${Number(ctx.parsed.y).toFixed(2)} m³`,
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (val) => `${val} m³`,
                        },
                        grid: {
                            color: 'rgba(148, 163, 184, 0.15)',
                        },
                    },
                },
            },
        });
    }

    const adminPerMeterCanvas = document.getElementById('adminPerMeterChart');
    if (adminPerMeterCanvas && adminPerMeterCanvas.dataset.chart) {
        const perMeter = JSON.parse(adminPerMeterCanvas.dataset.chart);
        new Chart(adminPerMeterCanvas, {
            type: 'bar',
            data: {
                labels: perMeter.labels,
                datasets: [
                    {
                        label: 'Kemarin (m³)',
                        data: perMeter.yesterday_series,
                        backgroundColor: 'rgba(148, 163, 184, 0.7)',
                        borderRadius: 6,
                    },
                    {
                        label: 'Hari Ini (m³)',
                        data: perMeter.today_series,
                        backgroundColor: 'rgba(14, 165, 233, 0.85)',
                        borderRadius: 6,
                    },
                    {
                        label: 'Akumulasi (Kemarin + Hari Ini)',
                        data: perMeter.accumulated_series,
                        backgroundColor: 'rgba(16, 185, 129, 0.88)',
                        borderRadius: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 14,
                            font: { size: 11 },
                        },
                    },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => `${ctx.dataset.label}: ${Number(ctx.parsed.y).toFixed(2)} m³`,
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 11 } },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (val) => `${val} m³`,
                        },
                        grid: {
                            color: 'rgba(148, 163, 184, 0.15)',
                        },
                    },
                },
            },
        });
    }

    const adminForecastCanvas = document.getElementById('adminForecastChart');
    if (adminForecastCanvas && adminForecastCanvas.dataset.chart) {
        const forecast = JSON.parse(adminForecastCanvas.dataset.chart);
        new Chart(adminForecastCanvas, {
            type: 'line',
            data: {
                labels: forecast.labels,
                datasets: [
                    {
                        label: 'Pemakaian Aktual (m³)',
                        data: forecast.actual_series,
                        borderColor: '#0284c7',
                        backgroundColor: 'rgba(14, 165, 233, 0.14)',
                        borderWidth: 2.5,
                        pointRadius: 3.5,
                        tension: 0.3,
                        fill: true,
                    },
                    {
                        label: 'Peramalan Pemakaian (m³)',
                        data: forecast.forecast_series,
                        borderColor: '#8b5cf6',
                        backgroundColor: 'rgba(139, 92, 246, 0.12)',
                        borderDash: [6, 4],
                        borderWidth: 2.5,
                        pointRadius: 4,
                        pointBackgroundColor: '#8b5cf6',
                        tension: 0.3,
                        fill: true,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 14,
                            font: { size: 12 },
                        },
                    },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => ctx.parsed.y !== null
                                ? `${ctx.dataset.label}: ${Number(ctx.parsed.y).toFixed(2)} m³`
                                : null,
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 11 } },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (val) => `${val} m³`,
                        },
                        grid: {
                            color: 'rgba(148, 163, 184, 0.15)',
                        },
                    },
                },
            },
        });
    }

    const userTrendCanvas = document.getElementById('userMeterChart');
    if (userTrendCanvas && userTrendCanvas.dataset.chart) {
        const data = JSON.parse(userTrendCanvas.dataset.chart);
        new Chart(userTrendCanvas, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: 'Catatan Meter Harian Anda (m³)',
                        data: data.today_series,
                        borderColor: '#0284c7',
                        backgroundColor: 'rgba(14, 165, 233, 0.16)',
                        borderWidth: 2.5,
                        pointRadius: 3.5,
                        tension: 0.35,
                        fill: true,
                    },
                    {
                        label: 'Akumulasi Kemarin + Hari Ini (m³)',
                        data: data.accumulated_series,
                        borderColor: '#10b981',
                        borderDash: [5, 4],
                        borderWidth: 2,
                        pointRadius: 3,
                        tension: 0.35,
                        fill: false,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 12,
                            font: { size: 11 },
                        },
                    },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => `${ctx.dataset.label}: ${Number(ctx.parsed.y).toFixed(2)} m³`,
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (val) => `${val} m³`,
                        },
                        grid: {
                            color: 'rgba(148, 163, 184, 0.15)',
                        },
                    },
                },
            },
        });
    }
};

document.addEventListener('DOMContentLoaded', () => {
    window.initWaterMeterCharts();
});
