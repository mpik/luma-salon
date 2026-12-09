/**
 * Minimal Chart.js wiring: any <canvas data-chart='{"type":..., "labels":[], "series":[...]}'> is rendered.
 * Style: thin marks, rounded data-ends, recessive grid, hover tooltips, single axis.
 */
import { Chart, BarController, BarElement, LineController, LineElement, PointElement, LinearScale, CategoryScale, Tooltip, Legend, Filler } from 'chart.js';

Chart.register(BarController, BarElement, LineController, LineElement, PointElement, LinearScale, CategoryScale, Tooltip, Legend, Filler);

const INK = '#71717a';
const GRID = '#f4f4f5';

Chart.defaults.font.family = "'Outfit Variable', ui-sans-serif, system-ui, sans-serif";
Chart.defaults.font.size = 12;
Chart.defaults.color = INK;

function money(v, symbol) {
    return symbol + Number(v).toLocaleString('en-US', { maximumFractionDigits: 0 });
}

export function initCharts() {
    document.querySelectorAll('canvas[data-chart]').forEach((el) => {
        const cfg = JSON.parse(el.dataset.chart);
        const isMoney = cfg.format === 'money';
        const sym = cfg.currency || '$';
        const horizontal = cfg.horizontal === true;
        const fmt = (v) => (isMoney ? money(v, sym) : Number(v).toLocaleString('en-US'));

        const datasets = cfg.series.map((s) => ({
            label: s.name,
            data: s.data,
            backgroundColor: cfg.type === 'line' ? s.color + '1f' : s.color,
            borderColor: s.color,
            borderWidth: cfg.type === 'line' ? 2 : 0,
            borderRadius: cfg.type === 'bar' ? 4 : 0,
            borderSkipped: 'start',
            maxBarThickness: horizontal ? 18 : 28,
            categoryPercentage: 0.8,
            barPercentage: 0.85,
            pointRadius: 0,
            pointHoverRadius: 5,
            pointHoverBorderWidth: 2,
            pointHoverBorderColor: '#fff',
            pointHoverBackgroundColor: s.color,
            fill: cfg.type === 'line',
            tension: 0.3,
            stack: cfg.stacked ? 'a' : undefined,
        }));

        const valueAxis = {
            beginAtZero: true,
            stacked: !!cfg.stacked,
            grid: { color: GRID, drawTicks: false },
            border: { display: false },
            ticks: { padding: 8, maxTicksLimit: 5, callback: (v) => fmt(v) },
        };
        const categoryAxis = {
            stacked: !!cfg.stacked,
            grid: { display: false },
            border: { color: '#e4e4e7' },
            ticks: { padding: 6, autoSkip: true, maxTicksLimit: horizontal ? 20 : 10, maxRotation: 0 },
        };

        new Chart(el, {
            type: cfg.type,
            data: { labels: cfg.labels, datasets },
            options: {
                indexAxis: horizontal ? 'y' : 'x',
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: horizontal ? { x: valueAxis, y: categoryAxis } : { x: categoryAxis, y: valueAxis },
                plugins: {
                    legend: {
                        display: cfg.series.length > 1,
                        position: 'top', align: 'end',
                        labels: { boxWidth: 10, boxHeight: 10, useBorderRadius: true, borderRadius: 2, color: '#3f3f46' },
                    },
                    tooltip: {
                        backgroundColor: '#18181b', padding: 10, cornerRadius: 8, displayColors: cfg.series.length > 1,
                        callbacks: { label: (ctx) => `${ctx.dataset.label}: ${fmt(ctx.parsed[horizontal ? 'x' : 'y'])}` },
                    },
                },
            },
        });
    });
}
