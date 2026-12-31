<script setup lang="ts">
import type { Chart } from "@components/reading/chartText";
import { colorOf, shownNumber } from "./chartLooks";
import ChartMark from "./ChartMark.vue";

/**
 * The numbers of a chart with one place, large, each under its name.
 */

// ----------[ Setup ]----------

defineProps<{
    chart: Chart;
}>();
</script>

<template>
    <div class="flex flex-wrap items-end gap-x-8 gap-y-2 pt-1 pb-0.5" data-chart-one>
        <template v-for="(name, series) in chart.names" :key="series">
            <div class="grid grid-cols-[auto_1fr] items-center gap-x-1.5 text-text-2">
                <span class="flex" :class="colorOf(series)"><ChartMark :series="series" /></span>
                <span class="min-w-0 [overflow-wrap:anywhere]">{{ name }}</span>
                <strong class="col-span-full text-[24px] leading-8 font-semibold text-text tabular-nums">
                    {{ shownNumber(chart.places[0].cells[series]) }}
                </strong>
            </div>
        </template>
        <p class="my-0 ml-auto pb-1.5">{{ chart.placesName }} {{ chart.places[0].name }}</p>
    </div>
</template>
