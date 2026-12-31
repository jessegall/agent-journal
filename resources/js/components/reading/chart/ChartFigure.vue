<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import IconButton from "@components/button/IconButton.vue";
import type { Chart } from "@components/reading/chartText";
import { translate } from "@shared/translate";
import ChartBars from "./ChartBars.vue";
import { shownNumber } from "./chartLooks";
import ChartOne from "./ChartOne.vue";
import ChartPlaces from "./ChartPlaces.vue";
import ChartShare from "./ChartShare.vue";
import ChartTable from "./ChartTable.vue";
import type { ChartView } from "./chartView";
import ChartWholes from "./ChartWholes.vue";

/**
 * A chart as a card: its title, the buttons for its table and the whole screen, and the drawing of its kind.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    chart: Chart;
    view: ChartView;
    isFull?: boolean;
}>();

const emit = defineEmits<{
    large: [];
    close: [];
}>();

// ----------[ Methods ]----------

function tableRows(): string[][] {
    return props.chart.places.map((place) => [place.name, ...place.cells.map(shownNumber)]);
}

function isOne(): boolean {
    return props.chart.places.length === 1 && (props.chart.type === "lines" || props.chart.type === "columns");
}
</script>

<template>
    <figure
        class="@container relative m-0 flex w-full min-w-0 flex-col px-3 pb-3 text-[12px] leading-4.5 text-text-3"
        :class="
            isFull
                ? 'h-full bg-bg px-6 pt-1.5 pb-5 [--bg-2:var(--bg)]'
                : 'rounded-[10px] border border-border-2 bg-bg-2'
        "
        :aria-label="chart.title ?? undefined"
        data-chart
    >
        <div class="-mr-1.5 flex items-start gap-0.5 pt-1.5 pb-1 max-[760px]:-mr-2 max-[760px]:gap-1 max-[760px]:py-2">
            <h4 class="m-0 min-w-0 flex-1 py-0.75 text-[13px] leading-4.5 font-medium text-pretty text-text">
                {{ chart.title }}
            </h4>
            <BaseButton
                class="grid h-6 place-items-center rounded-control px-2 text-text-2 transition-colors hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus max-[760px]:h-7 pointer-coarse:before:absolute pointer-coarse:before:-inset-2 pointer-coarse:before:content-[''] relative"
                :aria-pressed="view.isTable"
                data-chart-table-button
                @click="view.isTable = !view.isTable"
            >
                <span class="col-start-1 row-start-1" :class="{ invisible: view.isTable }">
                    {{ translate("core.frontend.reading.chart.table") }}
                </span>
                <span class="col-start-1 row-start-1" :class="{ invisible: !view.isTable }">
                    {{ translate("core.frontend.reading.chart.chart") }}
                </span>
            </BaseButton>
            <IconButton
                size="lg"
                :icon="isFull ? 'restore' : 'wide'"
                :label="translate(isFull ? 'core.frontend.words.close' : 'core.frontend.reading.whole_screen')"
                data-chart-large
                @click="isFull ? emit('close') : emit('large')"
            />
        </div>
        <div class="relative flex min-h-0 flex-1 flex-col">
            <div class="flex min-h-0 flex-1 flex-col" :class="{ invisible: view.isTable }" data-chart-drawing>
                <template v-if="isOne()">
                    <ChartOne :chart="chart" />
                </template>
                <template v-else-if="chart.type === 'bars'">
                    <ChartBars :chart="chart" :view="view" />
                </template>
                <template v-else-if="chart.type === 'share' && chart.names.length === 1">
                    <ChartShare :chart="chart" :view="view" />
                </template>
                <template v-else-if="chart.type === 'share'">
                    <ChartWholes :chart="chart" :view="view" />
                </template>
                <template v-else>
                    <ChartPlaces :chart="chart" :view="view" :is-full="isFull" />
                </template>
            </div>
            <template v-if="view.isTable">
                <div class="absolute inset-0 overflow-auto" tabindex="0">
                    <ChartTable :head="[chart.placesName, ...chart.names]" :rows="tableRows()" />
                </div>
            </template>
        </div>
    </figure>
</template>
