<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef } from "vue";
import ChartTip from "@components/display/ChartTip.vue";
import type { Chart } from "@components/reading/chartText";
import { translate } from "@shared/translate";
import { longestOf, numberText, shownNumber } from "./chartLooks";
import ChartName from "./ChartName.vue";
import ChartPlot from "./ChartPlot.vue";
import { isTorn, plotsOf } from "./chartPlots";
import { pointedAt, readByKey, type ChartView } from "./chartView";

/**
 * Lines or columns over places. The value beside each name is that of the last place, until the pointer, a tap or the
 * arrow keys choose another; the axis names that place.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    chart: Chart;
    view: ChartView;
    isFull?: boolean;
}>();

const LETTER = 7;
const SPACE_BETWEEN = 14;

// ----------[ State ]----------

const spots = useTemplateRef<HTMLElement>("spots");
const width = ref(0);
let observer: ResizeObserver | undefined;

// ----------[ Computed ]----------

const plots = computed(() => plotsOf(props.chart));
const count = computed(() => props.chart.places.length);
const at = computed(() => pointedAt(props.view) ?? count.value - 1);
const isActive = computed(() => props.view.hovered !== null || props.view.isFocused);
const isColumns = computed(() => props.chart.type === "columns");
const hasTorn = computed(() => plots.value.some((plot) => isTorn(plot.scale)));
const position = computed(() => ((at.value + 0.5) / count.value) * 100);

const labelWidth = computed(() => {
    const labels = plots.value.flatMap((plot) => plot.scale.lines.map(numberText));
    const longest = longestOf(labels);
    const marks = longest.length - longest.replace(/[.,]/g, "").length;

    return `${longest.length - marks / 2}ch`;
});

const axis = computed(() => {
    const names = props.chart.places.map((place) => place.name);
    const needed = count.value * (longestOf(names).length * LETTER + SPACE_BETWEEN);
    const every = width.value > 0 ? Math.max(1, Math.ceil(needed / width.value)) : 1;

    return names
        .map((name, place) => ({ name, place, left: ((place + 0.5) / count.value) * 100 }))
        .filter(({ place }) => (count.value - 1 - place) % every === 0);
});

const values = computed(() =>
    props.chart.names.map((name, series) => ({
        name,
        series,
        value: shownNumber(props.chart.places[at.value].cells[series]),
        widest: longestOf(props.chart.places.map((place) => shownNumber(place.cells[series]))),
    })),
);

const spoken = computed(() =>
    pointedAt(props.view) === null
        ? ""
        : `${props.chart.placesName} ${props.chart.places[at.value].name}: ` +
          values.value.map(({ name, value }) => `${name} ${value}`).join(", "),
);

// ----------[ Lifecycle ]----------

onMounted(() => {
    if (typeof ResizeObserver === "undefined") return;

    observer = new ResizeObserver(([{ contentRect }]) => (width.value = contentRect.width));
    observer.observe(spots.value!);
});

onBeforeUnmount(() => observer?.disconnect());

// ----------[ Methods ]----------

function placeUnder(event: PointerEvent): number | null {
    if ((event.target as Element).closest("button")) return null;

    const box = spots.value!.getBoundingClientRect();
    const share = box.width > 0 ? (event.clientX - box.left) / box.width : 0;

    return Math.min(count.value - 1, Math.max(0, Math.floor(share * count.value)));
}

function hover(event: PointerEvent): void {
    if (event.pointerType === "mouse") props.view.hovered = placeUnder(event);
    else hold(event);
}

function hold(event: PointerEvent): void {
    props.view.held = placeUnder(event) ?? props.view.held;
}

function read(event: KeyboardEvent): void {
    if (readByKey(props.view, event.key, count.value, at.value)) event.preventDefault();
}

function isHidden(series: number[]): boolean {
    return series.every((one) => props.view.hidden.includes(one));
}
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col">
        <template v-if="!chart.isApart">
            <div class="-mx-1.5 flex max-w-full flex-wrap gap-x-1">
                <template v-for="one in values" :key="one.series">
                    <ChartName
                        :view="view"
                        :series="one.series"
                        :name="one.name"
                        :value="one.value"
                        :widest="one.widest"
                        :is-swatch="isColumns"
                        :is-alone="values.length === 1"
                    />
                </template>
            </div>
        </template>
        <div
            class="relative flex min-h-0 flex-1 cursor-crosshair touch-pan-y flex-col rounded-sm text-[11px] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus"
            :class="chart.isApart ? 'gap-3.5' : 'pt-2.5'"
            :style="{ '--lab': labelWidth }"
            tabindex="0"
            role="group"
            :aria-label="translate('core.frontend.reading.chart.keys')"
            data-chart-area
            @pointermove="hover"
            @pointerdown="hold"
            @pointerleave="view.hovered = null"
            @keydown="read"
            @focus="view.isFocused = true"
            @blur="view.isFocused = false"
        >
            <p class="sr-only" aria-live="polite">{{ spoken }}</p>
            <template v-for="(plot, index) in plots" :key="index">
                <div class="flex min-h-0 flex-col" :class="{ 'flex-1': !chart.isApart || !isHidden(plot.series) }">
                    <template v-if="chart.isApart">
                        <div class="-mx-1.5 flex text-[12px]">
                            <ChartName
                                :view="view"
                                :series="values[index].series"
                                :name="values[index].name"
                                :value="values[index].value"
                                :widest="values[index].widest"
                            />
                        </div>
                    </template>
                    <template v-if="!chart.isApart || !isHidden(plot.series)">
                        <ChartPlot
                            :chart="chart"
                            :plot="plot"
                            :view="view"
                            :at="at"
                            :class="[
                                isFull ? 'flex-1' : 'flex-none',
                                chart.isApart ? 'mt-2 h-18 @max-[480px]:h-15' : 'h-46 @max-[480px]:h-42',
                            ]"
                        />
                    </template>
                </div>
            </template>
            <div
                class="flex-none leading-3.5 whitespace-nowrap"
                :class="[hasTorn ? 'h-8 pt-3.75' : 'h-7 pt-1.75', { '-mt-1': chart.isApart }]"
                data-chart-foot
            >
                <template v-if="hasTorn">{{ translate("core.frontend.reading.chart.not_from_zero") }}</template>
            </div>
            <div
                ref="spots"
                data-chart-spots
                class="pointer-events-none absolute inset-y-0 right-0 left-[calc(var(--lab)+12px)]"
            >
                <template v-if="isColumns">
                    <span
                        class="absolute top-0 -translate-x-1/2 rounded-sm bg-hover"
                        :class="hasTorn ? 'bottom-5.5' : 'bottom-6.5'"
                        :style="{ left: `${position}%`, width: `${100 / count}%` }"
                    />
                </template>
                <div class="absolute inset-x-0 bottom-0 h-5 leading-3.5 tabular-nums" aria-hidden="true">
                    <template v-for="shown in axis" :key="shown.place">
                        <span
                            class="absolute bottom-0 max-w-45 -translate-x-1/2 truncate border border-transparent px-1.75 py-0.5 whitespace-nowrap"
                            :style="{ left: `${shown.left}%` }"
                            data-chart-axis
                        >
                            {{ shown.name }}
                        </span>
                    </template>
                </div>
                <ChartTip
                    :position="position"
                    :time="chart.places[at].name"
                    :is-active="isActive"
                    :is-bare="isColumns"
                    is-on-axis
                />
            </div>
        </div>
    </div>
</template>
