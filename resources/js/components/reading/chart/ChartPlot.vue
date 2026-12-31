<script setup lang="ts">
import { computed } from "vue";
import type { Chart } from "@components/reading/chartText";
import { linePath, topOf } from "@shared/chartScale";
import { colorOf, fillOf, isGrey, numberText } from "./chartLooks";
import ChartMark from "./ChartMark.vue";
import { isTorn, type ChartPlot } from "./chartPlots";
import type { ChartView } from "./chartView";

/**
 * One plot of a chart: its round lines, with a line or a column for each name. A wavy bottom edge says it does
 * not begin at zero.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    chart: Chart;
    plot: ChartPlot;
    view: ChartView;
    at: number;
}>();

const TEETH = Array.from({ length: 98 }, (_, tooth) => (tooth % 2 === 0 ? " 1 4" : " 1-4")).join("");
const TORN = `M0 3l.5-2${TEETH} .5 2`;

// ----------[ Computed ]----------

const lines = computed(() => props.plot.scale.lines.map((value) => ({ value, top: topOf(value, props.plot.scale) })));

const series = computed(() =>
    props.plot.series.map((index) => {
        const points = props.chart.places.map((place, at) => {
            const value = place.cells[index].value;
            const x = ((at + 0.5) / props.chart.places.length) * 100;

            return { x, y: value === null ? null : topOf(value, props.plot.scale) };
        });

        return { index, points, path: linePath(points) };
    }),
);

// ----------[ Methods ]----------

function seriesClass(index: number): (string | Record<string, boolean>)[] {
    const { hidden, emphasized } = props.view;

    return [
        colorOf(index),
        {
            invisible: hidden.includes(index),
            "opacity-25": emphasized !== null && emphasized !== index && !hidden.includes(emphasized),
        },
    ];
}

function columnHeight(place: number, index: number): string {
    const value = props.chart.places[place].cells[index].value;

    return `${value === null ? 0 : 100 - topOf(value, props.plot.scale)}%`;
}
</script>

<template>
    <div class="pointer-events-none relative z-1 ml-[calc(var(--lab)+12px)] min-h-0 text-[11px]" data-chart-plot>
        <template v-for="line in lines" :key="line.value">
            <p
                class="absolute inset-x-0 m-0 h-px leading-3.5 tabular-nums"
                :class="line.value === 0 ? 'bg-border-3' : 'bg-line'"
                :style="{ top: `${line.top}%` }"
            >
                <span class="absolute -top-1.75 right-full mr-3" data-chart-line-value>
                    {{ numberText(line.value) }}
                </span>
            </p>
        </template>
        <template v-if="isTorn(plot.scale)">
            <svg
                class="absolute -bottom-2.25 h-1.25 w-full overflow-visible fill-none stroke-border-3"
                viewBox="0 0 99 6"
                preserveAspectRatio="none"
                aria-hidden="true"
                data-chart-torn
            >
                <path :d="TORN" vector-effect="non-scaling-stroke" />
            </svg>
        </template>
        <template v-if="chart.type === 'columns'">
            <div class="absolute inset-0 flex" aria-hidden="true">
                <template v-for="(place, index) in chart.places" :key="index">
                    <div
                        class="flex min-w-0 flex-1 items-end justify-center gap-0.5"
                        :style="{ paddingInline: `${14 / chart.places.length}%` }"
                    >
                        <template v-for="one in series" :key="one.index">
                            <i
                                class="max-w-6 min-w-0 flex-1 rounded-t-[3px] transition-opacity"
                                :class="[seriesClass(one.index), fillOf(one.index)]"
                                :style="{ height: columnHeight(index, one.index) }"
                                data-chart-column
                            />
                        </template>
                    </div>
                </template>
            </div>
        </template>
        <template v-else>
            <template v-for="one in series" :key="one.index">
                <div class="absolute inset-0 transition-opacity" :class="seriesClass(one.index)" data-chart-series>
                    <svg
                        class="absolute inset-0 size-full overflow-visible fill-none stroke-current"
                        viewBox="0 0 100 100"
                        preserveAspectRatio="none"
                        aria-hidden="true"
                    >
                        <path
                            :d="one.path"
                            :class="isGrey(one.index) ? 'opacity-70 [stroke-width:1.5]' : '[stroke-width:2]'"
                            vector-effect="non-scaling-stroke"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                    <template v-for="(point, index) in one.points" :key="index">
                        <template v-if="point.y !== null">
                            <span
                                class="absolute flex -translate-1/2"
                                :class="{ 'scale-150': index === at }"
                                :style="{ left: `${point.x}%`, top: `${point.y}%` }"
                                data-chart-point
                            >
                                <ChartMark :series="one.index" is-ringed />
                            </span>
                        </template>
                    </template>
                </div>
            </template>
        </template>
    </div>
</template>
