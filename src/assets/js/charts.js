// src/assets/js/charts.js
// Visualisasi grafik interaktif Chart.js (Dark Glassmorphism UI)

(function () {
    'use strict';

    const dataEl = document.getElementById('umcChartData');
    if (!dataEl || typeof Chart === 'undefined') {
        return;
    }

    let payload = {};
    try {
        payload = JSON.parse(dataEl.textContent || '{}');
    } catch (err) {
        return;
    }

    function formatIdr(value) {
        const num = Number(value) || 0;
        const prefix = num < 0 ? '-Rp ' : 'Rp ';
        return prefix + Math.abs(num).toLocaleString('id-ID', { maximumFractionDigits: 0 });
    }

    function formatCompactIdr(value) {
        const num = Number(value) || 0;
        const abs = Math.abs(num);
        const sign = num < 0 ? '-' : '';
        if (abs >= 1000000) {
            return sign + 'Rp ' + (abs / 1000000).toFixed(1).replace(/\.0$/, '') + ' jt';
        }
        if (abs >= 1000) {
            return sign + 'Rp ' + Math.round(abs / 1000) + ' rb';
        }
        return sign + 'Rp ' + abs;
    }

    // 1. Grafik Arus Kas Bulanan (Bar / Line Switchable)
    const cashflowCanvas = document.getElementById('cashflowMonthlyChart');
    let cashflowChart = null;

    function buildCashflowChart(type) {
        if (!cashflowCanvas || !payload.monthly) return;
        if (cashflowChart) {
            cashflowChart.destroy();
        }

        const isLine = type === 'line';
        const m = payload.monthly;

        cashflowChart = new Chart(cashflowCanvas, {
            type: isLine ? 'line' : 'bar',
            data: {
                labels: m.labels || [],
                datasets: [
                    {
                        label: 'Uang Kas Anggota',
                        data: m.kas || [],
                        backgroundColor: isLine ? 'rgba(56, 189, 248, 0.18)' : 'rgba(56, 189, 248, 0.75)',
                        borderColor: '#38bdf8',
                        borderWidth: 2,
                        borderRadius: isLine ? 0 : 8,
                        tension: 0.35,
                        fill: isLine,
                    },
                    {
                        label: 'Uang Masuk Lain',
                        data: m.masuk || [],
                        backgroundColor: isLine ? 'rgba(52, 211, 153, 0.18)' : 'rgba(52, 211, 153, 0.75)',
                        borderColor: '#34d399',
                        borderWidth: 2,
                        borderRadius: isLine ? 0 : 8,
                        tension: 0.35,
                        fill: isLine,
                    },
                    {
                        label: 'Uang Keluar',
                        data: m.keluar || [],
                        backgroundColor: isLine ? 'rgba(248, 113, 113, 0.16)' : 'rgba(248, 113, 113, 0.75)',
                        borderColor: '#f87171',
                        borderWidth: 2,
                        borderRadius: isLine ? 0 : 8,
                        tension: 0.35,
                        fill: isLine,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        labels: {
                            color: '#cbd5e1',
                            boxWidth: 12,
                            usePointStyle: true,
                            font: { family: "'Plus Jakarta Sans', sans-serif", size: 11 },
                        },
                    },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.95)',
                        borderColor: 'rgba(129, 140, 248, 0.4)',
                        borderWidth: 1,
                        titleColor: '#f8fafc',
                        bodyColor: '#e2e8f0',
                        callbacks: {
                            title: function (items) {
                                const idx = items[0] ? items[0].dataIndex : 0;
                                return (m.full_labels && m.full_labels[idx]) ? m.full_labels[idx] : '';
                            },
                            label: function (ctx) {
                                return ' ' + ctx.dataset.label + ': ' + formatIdr(ctx.parsed.y);
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        ticks: { color: '#94a3b8', font: { size: 11 } },
                        grid: { color: 'rgba(255, 255, 255, 0.05)' },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: '#94a3b8',
                            font: { size: 11 },
                            callback: function (val) {
                                return formatCompactIdr(val);
                            },
                        },
                        grid: { color: 'rgba(255, 255, 255, 0.07)' },
                    },
                },
            },
        });
    }

    buildCashflowChart('bar');

    document.addEventListener('click', function (event) {
        const typeBtn = event.target.closest('.js-chart-type-btn');
        if (!typeBtn) return;
        const chartType = typeBtn.dataset.chartType === 'line' ? 'line' : 'bar';
        document.querySelectorAll('.js-chart-type-btn').forEach(function (btn) {
            btn.classList.toggle('active', btn === typeBtn);
        });
        buildCashflowChart(chartType);
    });

    // 2. Grafik Doughnut Distribusi Pengeluaran per Kategori
    const expenseCanvas = document.getElementById('expenseCategoryChart');
    if (expenseCanvas && payload.expense_categories && Array.isArray(payload.expense_categories.labels) && payload.expense_categories.labels.length > 0) {
        const exp = payload.expense_categories;
        const expTotal = Number(exp.total) || 0;
        const expCounts = Array.isArray(exp.counts) ? exp.counts : [];
        const palette = [
            '#f87171',
            '#fbbf24',
            '#a78bfa',
            '#38bdf8',
            '#34d399',
            '#94a3b8',
        ];

        new Chart(expenseCanvas, {
            type: 'doughnut',
            data: {
                labels: exp.labels,
                datasets: [
                    {
                        data: exp.values || [],
                        backgroundColor: exp.labels.map(function (_, idx) {
                            return palette[idx % palette.length];
                        }),
                        borderColor: '#0f172a',
                        borderWidth: 2,
                        hoverOffset: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#cbd5e1',
                            boxWidth: 10,
                            padding: 12,
                            usePointStyle: true,
                            font: { family: "'Plus Jakarta Sans', sans-serif", size: 11 },
                        },
                    },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.95)',
                        borderColor: 'rgba(248, 113, 113, 0.45)',
                        borderWidth: 1,
                        titleColor: '#f8fafc',
                        bodyColor: '#e2e8f0',
                        callbacks: {
                            label: function (ctx) {
                                const val = Number(ctx.parsed) || 0;
                                const pct = expTotal > 0 ? ((val / expTotal) * 100).toFixed(1) : '0.0';
                                const cnt = Number(expCounts[ctx.dataIndex] || 0);
                                const trxText = cnt > 0 ? ' · ' + cnt + ' trx' : '';
                                return ' ' + formatIdr(val) + ' (' + pct + '%' + trxText + ')';
                            },
                        },
                    },
                },
            },
        });
    }

    // 3. Sinkronisasi label & ikon tombol Ringkas/Tampilkan panel analitik
    const collapseEl = document.getElementById('analyticsChartsCollapse');
    const toggleBtn = document.getElementById('btnToggleAnalytics');
    if (collapseEl && toggleBtn) {
        const iconEl = toggleBtn.querySelector('.js-toggle-icon');
        const labelEl = toggleBtn.querySelector('.js-toggle-label');
        collapseEl.addEventListener('hide.bs.collapse', function () {
            if (iconEl) iconEl.className = 'bi bi-chevron-down me-1 js-toggle-icon';
            if (labelEl) labelEl.textContent = 'Tampilkan';
        });
        collapseEl.addEventListener('show.bs.collapse', function () {
            if (iconEl) iconEl.className = 'bi bi-chevron-up me-1 js-toggle-icon';
            if (labelEl) labelEl.textContent = 'Ringkas';
        });
    }
})();
