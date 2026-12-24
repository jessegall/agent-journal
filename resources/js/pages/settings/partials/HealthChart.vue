<script setup lang="ts">
import { computed, ref } from "vue";
import ValueLine from "@components/display/ValueLine.vue";
import { clockTime } from "@shared/format";
import { translate } from "@shared/translate";
import { heightOf } from "@shared/valueLine";
import { LINE_TONES } from "./healthTones";
import type { HealthMeasurePanelData } from "@/generated/types/core";

/**
 * How one measure went in the last hours against its limit, large enough to read a value from: the pointer shows the
 * value and the time of the step it is over. The share of the journal itself runs below it when it is known.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    panel: HealthMeasurePanelData;
    now: Date;
}>();

const STEP_MILLISECONDS = 5 * 60_000;
const AXIS_HOURS = 2;
const AXIS_EDGE = { start: 7, end: 76 };
const LOWEST_CAPTION = 88;

// ----------[ State ]----------

const pointed = ref<number | null>(null);

// ----------[ Computed ]----------

const measure = computed(() => props.panel.measure);
const lastStep = computed(() => measure.value.points.length - 1);
const newestAt = computed(() => Math.floor(props.now.getTime() / STEP_MILLISECONDS) * STEP_MILLISECONDS);
const threshold = computed(() => (measure.value.state === "near" ? measure.value.nearPoint : measure.value.limitPoint));
const lastShare = computed(() => props.panel.sharePoints.at(-1) ?? null);

const limitHeight = computed(() => {
    const height = heightOf(measure.value.limitPoint, props.panel.top);

    return height > LOWEST_CAPTION ? 0 : height;
});

const label = computed(() =>
    translate("core.frontend.pages.settings.health.chart", {
        name: measure.value.name,
        value: measure.value.value,
        limit: measure.value.limit,
    }),
);

const axisTimes = computed(() => {
    const start = new Date(timeOf(0));
    const times = [];

    start.setMinutes(0, 0, 0);

    for (let time = start; time.getTime() < newestAt.value; time.setHours(time.getHours() + 1)) {
        const position = ((time.getTime() - timeOf(0)) / (newestAt.value - timeOf(0))) * 100;
        const isShown = time.getHours() % AXIS_HOURS === 0 && position > AXIS_EDGE.start && position < AXIS_EDGE.end;

        if (isShown) times.push({ position, text: clockTime(time.toISOString()) });
    }

    return times;
});

const shownPoint = computed(() => {
    if (pointed.value === null || (measure.value.points[pointed.value] ?? null) === null) return null;

    return {
        position: (pointed.value / lastStep.value) * 100,
        value: props.panel.pointValues[pointed.value],
        time: clockTime(new Date(timeOf(pointed.value)).toISOString()),
    };
});

// ----------[ Methods ]----------

function timeOf(step: number): number {
    return newestAt.value - (lastStep.value - step) * STEP_MILLISECONDS;
}

function pointAt(event: PointerEvent): void {
    const box = (event.currentTarget as HTMLElement).getBoundingClientRect();
    const step = Math.round(((event.clientX - box.left) / box.width) * lastStep.value);

    pointed.value = Math.max(0, Math.min(lastStep.value, step));
}
</script>

<template>
    <div data-health-chart>
        <div
            class="relative mt-3.5 h-26 border-b border-border-3 text-[11px] leading-3.5 text-text-3 tabular-nums"
            @pointermove="pointAt"
            @pointerleave="pointed = null"
        >
            <ValueLine
                class="h-full"
                strong
                :values="measure.points"
                :second-values="panel.sharePoints"
                :label="label"
                :top="panel.top"
                :limit="measure.limitPoint"
                :threshold="threshold"
                :tone="LINE_TONES[measure.state]"
            />
            <span
                class="pointer-events-none absolute left-0 -translate-y-full pb-px"
                :style="{ top: `${limitHeight}%` }"
            >
                {{ translate("core.frontend.pages.settings.health.limit_value", { value: measure.limit }) }}
            </span>
            <template v-if="measure.share && lastShare !== null">
                <span
                    class="pointer-events-none absolute right-0 -translate-y-full pb-px"
                    :style="{ top: `${heightOf(lastShare, panel.top)}%` }"
                >
                    {{ translate("core.frontend.pages.settings.health.journal_share", { value: measure.share }) }}
                </span>
            </template>
            <template v-if="shownPoint">
                <span
                    class="pointer-events-none absolute inset-y-0 w-px bg-text-3"
                    :style="{ left: `${shownPoint.position}%` }"
                />
                <span
                    class="pointer-events-none absolute -top-2.5 z-10 -translate-x-1/2 -translate-y-full rounded-control border border-border-2 bg-raised px-1.75 py-0.75 whitespace-nowrap"
                    :style="{ left: `${Math.min(86, Math.max(14, shownPoint.position))}%` }"
                    data-health-point
                >
                    <strong class="mr-1.5 font-semibold text-text">{{ shownPoint.value }}</strong>
                    {{ shownPoint.time }}
                </span>
            </template>
        </div>
        <div class="relative h-4.5 text-[11px] text-text-4 tabular-nums" aria-hidden="true" data-health-axis>
            <template v-for="time in axisTimes" :key="time.position">
                <span class="absolute top-1 -translate-x-1/2" :style="{ left: `${time.position}%` }">
                    {{ time.text }}
                </span>
            </template>
            <span class="absolute top-1 right-0">{{ clockTime(now.toISOString()) }}</span>
        </div>
    </div>
</template>
