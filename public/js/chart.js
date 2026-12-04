
// Material & Production Overview
document.addEventListener('DOMContentLoaded', function () {

    const chartElement = document.getElementById('materialProductionChart');
    const dataElement = document.getElementById('materialProductionChartData');

    if (!chartElement || !dataElement) return;

    if (typeof Chart === 'undefined') {
        console.error('Chart.js library not loaded.');
        return;
    }

    const labels = JSON.parse(dataElement.dataset.labels || '[]');
    const materialSent = JSON.parse(dataElement.dataset.materialSent || '[]');
    const finishedProduction = JSON.parse(dataElement.dataset.finishedProduction || '[]');

    new Chart(chartElement, {
        type: 'bar',

        data: {
            labels: labels,

            datasets: [
                {
                    label: 'Material Sent',
                    data: materialSent,
                    backgroundColor: 'rgba(37, 99, 235, 0.75)',
                    borderColor: '#2563eb',
                    borderWidth: 1,
                    borderRadius: 5,
                    yAxisID: 'y'
                },
                {
                    label: 'Finished Production',
                    data: finishedProduction,
                    type: 'line',
                    borderColor: '#16a34a',
                    backgroundColor: 'rgba(22, 163, 74, 0.12)',
                    borderWidth: 3,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    tension: 0.35,
                    fill: false,
                    yAxisID: 'y1'
                }
            ]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            interaction: {
                mode: 'index',
                intersect: false
            },

            plugins: {
                legend: {
                    position: 'top',
                    align: 'end'
                },

                tooltip: {
                    enabled: true
                }
            },

            scales: {
                x: {
                    grid: {
                        display: false
                    }
                },

                y: {
                    beginAtZero: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: 'Material Sent'
                    }
                },

                y1: {
                    beginAtZero: true,
                    position: 'right',
                    grid: {
                        drawOnChartArea: false
                    },
                    title: {
                        display: true,
                        text: 'Finished Production'
                    }
                }
            }
        }
    });

});


// Order Report
document.addEventListener('DOMContentLoaded', function () {

    const chartElement = document.getElementById('orderReportChart');
    const dataElement = document.getElementById('orderReportChartData');

    if (!chartElement || !dataElement) return;

    if (typeof Chart === 'undefined') {
        console.error('Chart.js library not loaded.');
        return;
    }

    const sale = Number(dataElement.dataset.sale) || 0;
    const purchase = Number(dataElement.dataset.purchase) || 0;
    const dispatch = Number(dataElement.dataset.dispatch) || 0;

    new Chart(chartElement, {
        type: 'bar',

        data: {
            labels: [
                'Sale Order',
                'Purchase Order',
                'Dispatch'
            ],

            datasets: [{
                label: 'Quantity (Tons)',

                data: [
                    sale,
                    purchase,
                    dispatch
                ],

                backgroundColor: [
                    'rgba(54, 162, 235, 0.75)',
                    'rgba(255, 159, 64, 0.75)',
                    'rgba(75, 192, 120, 0.75)'
                ],

                borderColor: [
                    '#36A2EB',
                    '#FF9F40',
                    '#4BC078'
                ],

                borderWidth: 1,
                borderRadius: 8,
                barThickness: 65
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    display: false
                },

                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.parsed.y.toFixed(3) + ' Tons';
                        }
                    }
                }
            },

            scales: {
                y: {
                    beginAtZero: true,

                    title: {
                        display: true,
                        text: 'Quantity (Tons)'
                    },

                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString();
                        }
                    }
                },

                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });

});
