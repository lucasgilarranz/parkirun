import Chart from 'chart.js/auto';

window.Chart = Chart;

const targetLinePlugin = {
    id: 'targetLine',
    afterDraw(chart, args, options) {
        if (!options || options.value === undefined || options.value === null) {
            return;
        }

        const { ctx, chartArea, scales } = chart;
        const x = scales.x.getPixelForValue(options.value);

        ctx.save();
        ctx.strokeStyle = options.color ?? '#facc15';
        ctx.lineWidth = options.width ?? 2;
        ctx.beginPath();
        ctx.moveTo(x, chartArea.top);
        ctx.lineTo(x, chartArea.bottom);
        ctx.stroke();
        ctx.restore();
    },
};

function chart(config) {
    // Keep Chart.js instances outside Alpine's reactive proxies.
    let instance;

    return {
        init() {
            const { type, data, options } = config;

            instance = new Chart(this.$refs.canvas, {
                type,
                data,
                options: {
                    ...options,
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        targetLine: config.targetLine ?? data.targetLine,
                        ...options?.plugins,
                    },
                },
                plugins: [targetLinePlugin],
            });
        },

        destroy() {
            instance?.destroy();
            instance = null;
        },
    };
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('chart', chart);
});
