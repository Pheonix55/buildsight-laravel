<div x-data="{
    chart: null,
    mix: {{ Js::from($cameraHealth) }},

    get total() { return this.mix.reduce((s, i) => s + i.value, 0) },

    resolveColor(cssVar) {
        const m = cssVar.match(/var\((--[\w-]+)\)/);
        return m ?
            getComputedStyle(document.documentElement).getPropertyValue(m[1]).trim() || cssVar :
            cssVar;
    },

    initChart() {
        const labels = this.mix.map(i => i.label);
        const series = this.mix.map(i => i.value);
        const colors = this.mix.map(i => this.resolveColor(i.color));
        const total = this.total;

        this.chart = new ApexCharts(this.$refs.donutEl, {
            chart: {
                type: 'donut',
                height: 190,
                sparkline: { enabled: true },
                animations: {
                    enabled: true,
                    easing: 'easeinout',
                    speed: 700,
                    animateGradually: { enabled: true, delay: 80 },
                },
                fontFamily: 'inherit',
                background: 'transparent',
            },
            series,
            labels,
            colors,
            stroke: { width: 0 },
            plotOptions: {
                pie: {
                    donut: {
                        size: '74%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                showAlways: true,
                                label: 'Cameras',
                                fontSize: '11px',
                                fontWeight: 500,
                                color: '#94a3b8',
                                formatter: () => total,
                            },
                            value: {
                                show: true,
                                fontSize: '22px',
                                fontWeight: 700,
                                color: '#1e293b',
                                offsetY: -2,
                                formatter: val => val,
                            },
                            name: {
                                show: true,
                                fontSize: '11px',
                                color: '#94a3b8',
                                offsetY: 20,
                            },
                        },
                    },
                },
            },
            dataLabels: { enabled: false },
            legend: { show: false },
            tooltip: {
                custom({ series, seriesIndex, w }) {
                    const val = series[seriesIndex];
                    const label = w.globals.labels[seriesIndex];
                    const color = w.globals.colors[seriesIndex];
                    const total = series.reduce((a, b) => a + b, 0);
                    const pct = total > 0 ? Math.round((val / total) * 100) : 0;
                    return `<div class='apex-custom-tip'>
                                    <span class='tip-dot' style='background:${color}'></span>
                                    <span class='tip-label'>${label}</span>
                                    <span class='tip-val'>${val} <span class='tip-pct'>(${pct}%)</span></span>
                                </div>`;
                },
            },
            states: {
                hover: { filter: { type: 'darken', value: 0.08 } },
                active: { filter: { type: 'darken', value: 0.15 } },
            },
        });

        this.chart.render();
    },
}" x-init="initChart()"
    class="bg-surface-white p-5 rounded-2xl shadow-sm border border-secondary-container/60 flex flex-col">
    {{-- Header --}}
    <div>
        <h3 class="font-bold text-[15px] text-on-surface">Camera Health</h3>
        <p class="text-[11px] text-text-muted mt-0.5">Live status overview</p>
    </div>

    {{-- Donut --}}
    <div x-ref="donutEl" class="mx-auto -my-1"></div>

    {{-- Legend --}}
    <div class="space-y-2.5 mt-auto">
        <template x-for="(item, i) in mix" :key="i">
            <div class="flex justify-between items-center">
                <span class="flex items-center gap-2 text-[12px] text-on-surface">
                    <span class="w-2.5 h-2.5 rounded-full inline-block flex-shrink-0"
                        :style="'background:' + item.color"></span>
                    <span x-text="item.label"></span>
                </span>

                <div class="flex items-center gap-2">
                    <div class="w-20 h-1.5 bg-secondary-container rounded-full overflow-hidden">
                        <div class="h-full rounded-full transition-all duration-700"
                            :style="'width:' + (total > 0 ? Math.round((item.value / total) * 100) : 0) + '%; background:' +
                            item.color">
                        </div>
                    </div>
                    <span class="text-[12px] font-bold text-on-surface w-8 text-right" x-text="item.value"></span>
                </div>
            </div>
        </template>

        {{-- Empty state --}}
        <template x-if="total === 0">
            <p class="text-[12px] text-text-muted text-center py-2">No cameras found.</p>
        </template>
    </div>
</div>
