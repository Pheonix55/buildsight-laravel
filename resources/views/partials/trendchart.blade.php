<div x-data="{
    period: 'week',
    periods: { week: 'Week', month: 'Month', '6month': '6 Mo', year: 'Year' },
    trendData: {{ Js::from($trendData) }},
    chart: null,

    getSeriesAndCategories(p) {
        const slots = this.trendData[p] ?? [];
        return {
            series: slots.map(s => s.count),
            categories: slots.map(s => s.label),
        };
    },

    initChart() {
        const { series, categories } = this.getSeriesAndCategories(this.period);
        const primaryColor = getComputedStyle(document.documentElement)
            .getPropertyValue('--color-primary').trim() || '#6366f1';

        this.chart = new ApexCharts(this.$refs.chartEl, {
            chart: {
                type: 'area',
                height: 220,
                toolbar: { show: false },
                zoom: { enabled: false },
                animations: {
                    enabled: true,
                    easing: 'easeinout',
                    speed: 600,
                    animateGradually: { enabled: true, delay: 60 },
                    dynamicAnimation: { enabled: true, speed: 500 },
                },
                fontFamily: 'inherit',
                background: 'transparent',
            },
            series: [{ name: 'Projects', data: series }],
            xaxis: {
                categories,
                labels: {
                    style: { fontSize: '11px', colors: Array(categories.length).fill('#94a3b8') },
                    rotate: 0,
                },
                axisBorder: { show: false },
                axisTicks: { show: false },
                crosshairs: {
                    stroke: { color: primaryColor, width: 1, dashArray: 4 },
                },
            },
            yaxis: {
                show: true,
                labels: {
                    style: { fontSize: '11px', colors: ['#94a3b8'] },
                    formatter: val => Math.floor(val),
                },
                min: 0,
                forceNiceScale: true,
            },
            stroke: {
                curve: 'smooth',
                width: 2.5,
                colors: [primaryColor],
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.35,
                    opacityTo: 0.02,
                    stops: [0, 95],
                    colorStops: [
                        { offset: 0, color: primaryColor, opacity: 0.35 },
                        { offset: 100, color: primaryColor, opacity: 0.02 },
                    ],
                },
            },
            markers: {
                size: 0,
                hover: {
                    size: 5,
                    sizeOffset: 2,
                },
                colors: [primaryColor],
                strokeColors: '#fff',
                strokeWidth: 2,
            },
            grid: {
                borderColor: '#e2e8f0',
                strokeDashArray: 4,
                xaxis: { lines: { show: false } },
                yaxis: { lines: { show: true } },
                padding: { top: -10, right: 8, bottom: 0, left: 8 },
            },
            tooltip: {
                theme: 'light',
                x: { show: true },
                y: {
                    formatter: val => val + (val === 1 ? ' project' : ' projects'),
                    title: { formatter: () => '' },
                },
                marker: { show: false },
                style: { fontSize: '12px', fontFamily: 'inherit' },
                custom({ series, seriesIndex, dataPointIndex, w }) {
                    const val = series[seriesIndex][dataPointIndex];
                    const cat = w.globals.labels[dataPointIndex];
                    return `<div class='apex-custom-tip'>
                                                    <span class='tip-label'>${cat}</span>
                                                    <span class='tip-val'>${val} project${val !== 1 ? 's' : ''}</span>
                                                </div>`;
                },
            },
            dataLabels: { enabled: false },
        });

        this.chart.render();
    },

    switchPeriod(p) {
        this.period = p;
        const { series, categories } = this.getSeriesAndCategories(p);
        this.chart.updateOptions({
            xaxis: {
                categories,
                labels: {
                    style: { fontSize: '11px', colors: Array(categories.length).fill('#94a3b8') },
                },
            },
            series: [{ name: 'Projects', data: series }],
        }, true, true);
    },
}" x-init="initChart()"
    class="bg-surface-white p-5 rounded-2xl shadow-sm border border-secondary-container/60 lg:col-span-2">
    {{-- Header --}}
    <div class="flex flex-wrap justify-between items-start gap-3 mb-1">
        <div>
            <h3 class="font-bold text-[15px] text-on-surface">Project Trend</h3>
            <p class="text-[11px] text-text-muted mt-0.5">New projects created over time</p>
        </div>

        {{-- Period Pills --}}
        <div class="flex items-center gap-1 bg-surface-container rounded-full p-1">
            <template x-for="(label, key) in periods" :key="key">
                <button @click="switchPeriod(key)"
                    :class="period === key ?
                        'bg-primary text-white shadow-sm shadow-primary/30' :
                        'text-text-muted hover:text-on-surface'"
                    class="text-[11px] font-semibold px-3 py-1 rounded-full transition-all duration-200 cursor-pointer"
                    x-text="label"></button>
            </template>
        </div>
    </div>

    {{-- Apex Chart --}}
    <div x-ref="chartEl" class="-mx-2"></div>
</div>

{{-- Custom tooltip styles (place once in your layout or a <style> block) --}}
@once
    <style>
        .apex-custom-tip {
            display: flex;
            flex-direction: column;
            gap: 2px;
            padding: 8px 12px;
            border-radius: 10px;
            background: white;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.10);
            border: 1px solid #e2e8f0;
            font-family: inherit;
        }

        .apex-custom-tip .tip-label {
            font-size: 11px;
            color: #94a3b8;
            font-weight: 500;
        }

        .apex-custom-tip .tip-val {
            font-size: 13px;
            font-weight: 700;
            color: #1e293b;
        }

        .apexcharts-tooltip {
            box-shadow: none !important;
            border: none !important;
            background: transparent !important;
        }
    </style>
@endonce
