<script setup lang="ts">
import { computed } from "vue";
import type { Chart } from "@components/reading/chartText";
import { colorOf, fillOf, shownNumber } from "./chartLooks";
import ChartName from "./ChartName.vue";
import type { ChartView } from "./chartView";

/**
 * The parts of one whole as one bar, with each name and its number under it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    chart: Chart;
    view: ChartView;
}>();

// ----------[ Computed ]----------

const parts = computed(() =>
    props.chart.places.map((place, index) => ({
        index,
        name: place.name,
        value: place.cells[0].value ?? 0,
        shown: shownNumber(place.cells[0]),
    })),
);
</script>

<template>
    <div>
        <div class="mt-1 mb-2 flex h-7 gap-0.5" aria-hidden="true">
            <template v-for="part in parts" :key="part.index">
                <template v-if="part.value > 0">
                    <i
                        class="min-w-[3px] basis-0 rounded-sm transition-opacity"
                        :class="[
                            colorOf(part.index),
                            fillOf(part.index),
                            {
                                invisible: view.hidden.includes(part.index),
                                'opacity-25': view.emphasized !== null && view.emphasized !== part.index,
                            },
                        ]"
                        :style="{ flexGrow: part.value }"
                        data-chart-part
                    />
                </template>
            </template>
        </div>
        <div class="-mx-1.5 flex max-w-full flex-wrap gap-x-1 @max-[480px]:grid">
            <template v-for="part in parts" :key="part.index">
                <ChartName
                    :view="view"
                    :series="part.index"
                    :name="part.name"
                    :value="part.shown"
                    class="max-[760px]:h-11"
                    is-swatch
                />
            </template>
        </div>
    </div>
</template>
