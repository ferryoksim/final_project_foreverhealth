document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    if (typeof Chart === 'undefined') return;

    // 1. Dashboard: Grafik Langkah 7 Hari Terakhir
    const stepsCanvas = document.getElementById('stepsChart');
    if (stepsCanvas && window.FH_CHARTS && window.FH_CHARTS.steps) {
        const d = window.FH_CHARTS.steps;
        new Chart(stepsCanvas, {
            type: 'bar',
            data: {
                labels: d.labels,
                datasets: [{
                    label: 'Langkah Harian',
                    data: d.values,
                    backgroundColor: '#0d9488'
                }]
            },
            options: {
                suggestedMax: d.target || 8000
            }
        });
    }

    // 2. Dashboard: Grafik Durasi Tidur 7 Hari Terakhir (Jam)
    const sleepCanvas = document.getElementById('sleepChart');
    if (sleepCanvas && window.FH_CHARTS && window.FH_CHARTS.sleep) {
        const d = window.FH_CHARTS.sleep;
        new Chart(sleepCanvas, {
            type: 'line',
            data: {
                labels: d.labels,
                datasets: [{
                    label: 'Durasi Tidur (Jam)',
                    data: d.values,
                    borderColor: '#059669',
                    backgroundColor: 'rgba(16, 185, 129, 0.14)',
                    fill: true
                }]
            },
            options: {
                suggestedMax: 10
            }
        });
    }

    // 3. Dashboard: Grafik Kalori Masuk 7 Hari Terakhir
    const calorieCanvas = document.getElementById('caloriesChart');
    if (calorieCanvas && window.FH_CHARTS && window.FH_CHARTS.calories) {
        const d = window.FH_CHARTS.calories;
        new Chart(calorieCanvas, {
            type: 'bar',
            data: {
                labels: d.labels,
                datasets: [{
                    label: 'Asupan Kalori (kkal)',
                    data: d.values,
                    backgroundColor: '#14b8a6'
                }]
            },
            options: {
                suggestedMax: d.target || 2000
            }
        });
    }

    // 4. Heart Rate Page: Grafik BPM Terbaru
    const hrCanvas = document.getElementById('heartRateChart');
    if (hrCanvas && window.FH_HR_CHART) {
        const d = window.FH_HR_CHART;
        new Chart(hrCanvas, {
            type: 'line',
            data: {
                labels: d.labels,
                datasets: [{
                    label: 'Detak Jantung (bpm)',
                    data: d.values,
                    borderColor: '#dc2626',
                    backgroundColor: 'rgba(220, 38, 38, 0.12)',
                    fill: true
                }]
            },
            options: {
                suggestedMax: 140
            }
        });
    }
});
