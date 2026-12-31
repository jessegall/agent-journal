<script setup lang="ts">
import { computed } from "vue";
import type { Chart, ChartPlace } from "@components/reading/chartText";
import { translate } from "@shared/translate";
import { colorOf, fillOf, longestOf, shownNumber } from "./chartLooks";
import ChartBarName from "./ChartBarName.vue";
import ChartName from "./ChartName.vue";
import { pointedAt, readByKey, type ChartView } from "./chartView";

/**
 * Several wholes, each a bar of its parts. The numbers of a whole show beside the names while it is pointed at, tapped or
 * reached with the arrow keys.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    chart: Chart;
    view: ChartView;
}>();

// ----------[ Computed ]----------

const at = computed(() => pointedAt(props.view));
const pointed = computed(() => (at.value === null ? null : props.chart.places[at.value]));
const nameWidth = computed(() => `${longestOf(props.chart.places.map((place) => place.name)).length}ch`);

const spoken = computed(() =>
    pointed.value === null
        ? ""
        : `${pointed.value.name}: ` +
          props.chart.names.map((name, part) => `${name} ${shownNumber(pointed.value!.cells[part])}`).join(", "),
);

// ----------[ Methods ]----------

function segmentsOf(place: ChartPlace): { part: number; value: number }[] {
    return place.cells.map((cell, part) => ({ part, value: cell.value ?? 0 })).filter(({ value }) => value > 0);
}

function read(event: KeyboardEvent): void {
    const from = at.value ?? -1;

    if (readByKey(props.view, event.key, props.chart.places.length, from)) event.preventDefault();
}
</script>

<template>
    <div class="pt-1" :style="{ '--bn': nameWidth }">
        <div class="-mx-1.5 flex max-w-full flex-wrap gap-x-1">
            <template v-for="(name, part) in chart.names" :key="part">
                <ChartName
                    :view="view"
                    :series="part"
                    :name="name"
                    :value="pointed === null ? undefined : shownNumber(pointed.cells[part])"
                    is-swatch
                />
            </template>
        </div>
        <p class="sr-only" aria-live="polite">{{ spoken }}</p>
        <ul
            class="m-0 list-none rounded-sm p-0 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-focus"
            tabindex="0"
            :aria-label="translate('core.frontend.reading.chart.keys')"
            data-chart-area
            @pointerleave="view.hovered = null"
            @keydown="read"
        >
            <template v-for="(place, row) in chart.places" :key="row">
                <li
                    class="-mx-1.5 mb-0 grid grid-cols-[min(var(--bn),42%)_minmax(0,1fr)] items-center gap-x-3 rounded-control px-1.5 text-[13px] text-text @max-[480px]:grid-cols-[minmax(0,1fr)] @max-[480px]:pt-1"
                    :class="{ 'bg-hover': at === row }"
                    data-chart-whole
                    @pointerenter="view.hovered = $event.pointerType === 'mouse' ? row : null"
                    @pointerdown="view.held = row"
                >
                    <ChartBarName :name="place.name" />
                    <span class="my-1.5 flex h-4 gap-0.5 @max-[480px]:mt-0.5" aria-hidden="true">
                        <template v-for="segment in segmentsOf(place)" :key="segment.part">
                            <i
                                class="min-w-[3px] basis-0 rounded-sm"
                                :class="[
                                    colorOf(segment.part),
                                    fillOf(segment.part),
                                    { invisible: view.hidden.includes(segment.part) },
                                ]"
                                :style="{ flexGrow: segment.value }"
                                data-chart-part
                            />
                        </template>
                    </span>
                </li>
            </template>
        </ul>
    </div>
</template>
