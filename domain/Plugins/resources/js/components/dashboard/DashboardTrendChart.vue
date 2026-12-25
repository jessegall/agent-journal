<script setup lang="ts">
import { computed, ref } from "vue";
import ChartTip from "@components/display/ChartTip.vue";
import type { DashboardPointData } from "@generated/types/plugins";
import { axisOf, positionsOf, scaleOf, topOf } from "../../composables/dashboardTrend";
import { dayText } from "../../composables/dashboardValues";
import { numberText } from "../../composables/findingNumbers";

/**
 * A number for each day as a line. The pointer shows the number of the day it is nearest to.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    points: DashboardPointData[];
    label: string;
}>();

const ALIGNMENTS = { start: "", middle: "-translate-x-1/2", end: "-translate-x-full" };

// ----------[ State ]----------

const pointed = ref<number | null>(null);

// ----------[ Computed ]----------

const scale = computed(() => scaleOf(props.points.map((point) => point.value)));
const positions = computed(() => positionsOf(props.points));
const axis = computed(() => axisOf(props.points));
const lines = computed(() => scale.value.lines.map((value) => ({ value, top: topOf(value, scale.value) })));

const drawn = computed(() =>
    props.points.map((point, index) => ({ x: positions.value[index], y: topOf(point.value, scale.value) })),
);

const line = computed(
    () => `M${drawn.value.map((point) => `${point.x.toFixed(2)} ${point.y.toFixed(2)}`).join("L")}`,
);

const marked = computed(() => {
    const index = pointed.value ?? props.points.length - 1;

    return { ...props.points[index], ...drawn.value[index] };
});

// ----------[ Methods ]----------

function pointAt(event: PointerEvent): void {
    const box = (event.currentTarget as HTMLElement).getBoundingClientRect();
    const position = ((event.clientX - box.left) / box.width) * 100;
    const distances = positions.value.map((day) => Math.abs(day - position));

    pointed.value = distances.indexOf(Math.min(...distances));
}
</script>

<template>
    <div class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 pr-1.5 text-[11px] leading-3.5 text-text-3 tabular-nums">
        <div class="relative h-37" aria-hidden="true">
            <span class="invisible">{{ numberText(lines.at(-1)?.value ?? 0) }}</span>
            <template v-for="shown in lines" :key="shown.value">
                <span class="absolute left-0 -translate-y-1/2" :style="{ top: `${shown.top}%` }">
                    {{ numberText(shown.value) }}
                </span>
            </template>
        </div>
        <div
            class="relative h-37 touch-pan-y"
            data-dashboard-chart
            @pointermove="pointAt"
            @pointerdown="pointAt"
            @pointerleave="pointed = null"
        >
            <template v-for="shown in lines" :key="shown.value">
                <span aria-hidden="true" class="absolute inset-x-0 h-px bg-line" :style="{ top: `${shown.top}%` }" />
            </template>
            <svg
                class="absolute inset-0 size-full overflow-visible"
                viewBox="0 0 100 100"
                preserveAspectRatio="none"
                role="img"
                :aria-label="label"
            >
                <path :d="`${line}L100 100L0 100Z`" class="fill-progress/10" />
                <path
                    :d="line"
                    fill="none"
                    class="stroke-progress [vector-effect:non-scaling-stroke]"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
            </svg>
            <template v-if="pointed !== null">
                <ChartTip
                    :position="marked.x"
                    :value="numberText(marked.value)"
                    :time="dayText(marked.day)"
                    data-dashboard-point
                />
            </template>
            <i
                aria-hidden="true"
                class="pointer-events-none absolute size-2.5 -translate-1/2 rounded-full border-2 border-bg bg-progress"
                :style="{ left: `${marked.x}%`, top: `${marked.y}%` }"
            />
        </div>
        <span />
        <div class="relative h-5.5" aria-hidden="true" data-dashboard-axis>
            <template v-for="shown in axis" :key="shown.day">
                <span
                    class="absolute top-2 whitespace-nowrap"
                    :class="ALIGNMENTS[shown.align]"
                    :style="{ left: `${shown.position}%` }"
                >
                    {{ dayText(shown.day) }}
                </span>
            </template>
        </div>
    </div>
</template>
