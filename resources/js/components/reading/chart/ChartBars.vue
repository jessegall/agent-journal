<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { Chart } from "@components/reading/chartText";
import { barWidth } from "@shared/chartScale";
import { translate } from "@shared/translate";
import { colorOf, fillOf, longestOf, shownNumber } from "./chartLooks";
import ChartBarName from "./ChartBarName.vue";
import ChartName from "./ChartName.vue";
import type { ChartView } from "./chartView";

/**
 * Names compared as bars, a row for each place; several names stand under each other in it. Eight places show at first.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    chart: Chart;
    view: ChartView;
}>();

const SHOWN_FIRST = 8;

// ----------[ State ]----------

const isWhole = ref(false);

// ----------[ Computed ]----------

const longest = computed(() =>
    Math.max(0, ...props.chart.places.flatMap((place) => place.cells.map((cell) => cell.value ?? 0))),
);

const nameWidth = computed(() => `${longestOf(props.chart.places.map((place) => place.name)).length}ch`);
const shown = computed(() => (isWhole.value ? props.chart.places : props.chart.places.slice(0, SHOWN_FIRST)));
const hiddenPlaces = computed(() => props.chart.places.length - shown.value.length);

const series = computed(() =>
    props.chart.names.map((_, index) => index).filter((index) => !props.view.hidden.includes(index)),
);
</script>

<template>
    <div class="pt-1" :style="{ '--bn': nameWidth }">
        <div class="-mx-1.5 flex max-w-full flex-wrap gap-x-1">
            <template v-for="(name, index) in chart.names" :key="index">
                <ChartName :view="view" :series="index" :name="name" :is-alone="chart.names.length === 1" is-swatch />
            </template>
        </div>
        <ul class="m-0 list-none p-0 pt-1">
            <template v-for="(place, row) in shown" :key="row">
                <li
                    class="-mx-1.5 mb-0 grid min-h-7 grid-cols-[min(var(--bn),42%)_minmax(0,1fr)] items-center gap-x-3 rounded-control px-1.5 text-[13px] text-text hover:bg-hover @max-[480px]:grid-cols-[minmax(0,1fr)]"
                    :class="chart.names.length > 1 ? 'py-1.25' : '@max-[480px]:py-1'"
                    data-chart-bar
                >
                    <ChartBarName :name="place.name" />
                    <div class="min-w-0">
                        <template v-for="index in series" :key="index">
                            <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3">
                                <span class="flex h-2" :class="colorOf(index)" aria-hidden="true">
                                    <template v-if="place.cells[index].value !== null">
                                        <i
                                            class="block h-full min-w-[3px] rounded-r-sm"
                                            :class="fillOf(index)"
                                            :style="{ width: barWidth(place.cells[index].value ?? 0, longest) }"
                                            data-chart-bar-fill
                                        />
                                    </template>
                                </span>
                                <b class="min-w-13 text-right font-normal tabular-nums" data-chart-value>
                                    {{ shownNumber(place.cells[index]) }}
                                </b>
                            </div>
                        </template>
                    </div>
                </li>
            </template>
        </ul>
        <template v-if="hiddenPlaces > 0">
            <BaseButton
                class="-mx-1.5 flex h-7 w-[calc(100%+0.75rem)] items-center justify-between rounded-control px-1.5 text-[13px] text-text-2 hover:bg-hover max-[760px]:h-11"
                data-chart-more
                @click="isWhole = true"
            >
                <span>{{ translate("core.frontend.reading.more", { count: hiddenPlaces }) }}</span>
                <Icon name="chevron-down" :size="14" class="text-text-3" />
            </BaseButton>
        </template>
    </div>
</template>
