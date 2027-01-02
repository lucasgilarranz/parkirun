import Chart from 'chart.js/auto';
import { runRecorder } from './run-recorder';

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
    let themeObserver;

    return {
        init() {
            const { type, data, options } = config;

            const labelColor = () => getComputedStyle(this.$refs.canvas).color;
            const scales = options.scales;
            for (const axis of type === 'radar' ? ['r'] : ['x', 'y']) {
                scales[axis] ??= {};
                scales[axis].ticks = { ...scales[axis].ticks, color: labelColor };
            }
            if (type === 'radar') {
                scales.r.pointLabels = { color: labelColor };
            }

            instance = new Chart(this.$refs.canvas, {
                type,
                data,
                options: {
                    ...options,
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { color: labelColor } },
                        targetLine: config.targetLine ?? data.targetLine,
                        ...options?.plugins,
                    },
                },
                plugins: [targetLinePlugin],
            });

            themeObserver = new MutationObserver(() => instance.update('none'));
            themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        },

        destroy() {
            themeObserver?.disconnect();
            instance?.destroy();
            instance = null;
        },
    };
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('chart', chart);
    window.Alpine.data('runRecorder', () => runRecorder());

    // Keep the browser's single-use prompt across Livewire page changes.
    let prompt;
    window.addEventListener('beforeinstallprompt', (event) => {
        if (document.querySelector('[data-install-parki]')) {
            event.preventDefault();
            prompt = event;
        }
    });

    window.Alpine.data('installParki', () => ({
        installed: window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true,

        async installOrHelp() {
            const available = prompt;
            prompt = null;

            if (available) {
                try {
                    await available.prompt();
                    return;
                } catch {
                    // An expired prompt should still lead to manual instructions.
                }
            }

            // Let the menu finish closing before moving focus into the dialog.
            requestAnimationFrame(() => document.getElementById('install-pwa')?.showModal());
        },
    }));
});
