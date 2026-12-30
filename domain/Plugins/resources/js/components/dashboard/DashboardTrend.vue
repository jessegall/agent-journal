<script setup lang="ts">
import { computed } from "vue";
import type { DashboardNumberBlockData, DashboardTrendBlockData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { numberText } from "../../composables/findingNumbers";
import { dayText } from "../../composables/dashboardValues";
import DashboardNumber from "./DashboardNumber.vue";
import DashboardPart from "./DashboardPart.vue";
import DashboardTrendChart from "./DashboardTrendChart.vue";

/**
 * One kept number over time, with how much it changed since the first day. With one day it is the number of that day.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    block: DashboardTrendBlockData;
}>();

// ----------[ Computed ]----------

const first = computed(() => props.block.points.at(0) ?? null);
const last = computed(() => props.block.points.at(-1) ?? null);

const change = computed(() => {
    if (first.value === null || last.value === null || props.block.points.length < 2) return null;

    const difference = last.value.value - first.value.value;
    const sign = difference > 0 ? "+" : "−";

    return {
        text: difference === 0 ? "0" : `${sign}${numberText(Math.abs(difference))}`,
        color: colorOf(difference),
        since: translate("plugins.frontend.dashboard.since", { day: dayText(first.value.day) }),
    };
});

const onlyNumber = computed(
    (): DashboardNumberBlockData => ({
        type: "number",
        label: last.value === null ? "" : dayText(last.value.day),
        value: last.value?.value ?? null,
        note: null,
        since: null,
        tone: null,
        open: null,
    }),
);

// ----------[ Methods ]----------

function colorOf(difference: number): string {
    if (difference === 0) return "text-text-3";

    const isBetter = props.block.isLessBetter ? difference < 0 : difference > 0;

    return isBetter ? "text-tone-good" : "text-danger-text";
}
</script>

<template>
    <DashboardPart :title="block.title" data-dashboard-trend>
        <template v-if="change" #beside>
            <span class="font-normal tabular-nums" :class="change.color" data-dashboard-change>{{ change.text }}</span>
            <span class="font-normal text-text-3">{{ change.since }}</span>
        </template>
        <template v-if="change">
            <DashboardTrendChart
                :points="block.points"
                :label="`${block.title ?? ''} ${change.text} ${change.since}`"
            />
        </template>
        <template v-else>
            <DashboardNumber :block="onlyNumber" />
        </template>
    </DashboardPart>
</template>
