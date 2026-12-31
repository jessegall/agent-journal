<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import { toggleName, type ChartView } from "./chartView";
import { colorOf } from "./chartLooks";
import ChartMark from "./ChartMark.vue";

/**
 * A name of a chart with its mark and its value at the place that is read. Pressing it hides what it draws, and pointing
 * at it dims the others. The only name of a chart is not pressed.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    view: ChartView;
    series: number;
    name: string;
    value?: string;
    widest?: string;
    isSwatch?: boolean;
    isAlone?: boolean;
}>();

// ----------[ Methods ]----------

function emphasize(series: number | null): void {
    props.view.emphasized = series;
}
</script>

<template>
    <component
        :is="isAlone ? 'span' : BaseButton"
        class="pointer-events-auto relative z-2 flex h-6 max-w-full min-w-0 items-center gap-1.5 rounded-control bg-bg-2 px-1.5 whitespace-nowrap max-[760px]:h-8"
        :class="[view.hidden.includes(series) ? 'text-text-4' : 'text-text-2', { 'hover:bg-hover': !isAlone }]"
        :aria-pressed="isAlone ? undefined : !view.hidden.includes(series)"
        data-chart-name
        @click="isAlone || toggleName(view, series)"
        @pointerenter="isAlone || emphasize(series)"
        @pointerleave="emphasize(null)"
    >
        <span class="flex flex-none" :class="[colorOf(series), { 'opacity-35': view.hidden.includes(series) }]">
            <ChartMark :series="series" :is-swatch="isSwatch" />
        </span>
        <span class="min-w-0 truncate" :class="{ 'line-through': view.hidden.includes(series) }">{{ name }}</span>
        <template v-if="view.hidden.includes(series)"><span aria-hidden="true">–</span></template>
        <template v-else-if="value !== undefined">
            <span class="ml-auto grid justify-items-start font-medium tabular-nums text-text">
                <span class="invisible col-start-1 row-start-1" aria-hidden="true">{{ widest ?? value }}</span>
                <b class="col-start-1 row-start-1 font-medium" data-chart-value>{{ value }}</b>
            </span>
        </template>
    </component>
</template>
