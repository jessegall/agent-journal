<script setup lang="ts">
import { computed } from "vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { FindingOverviewData, PluginRunPageData } from "@generated/types/plugins";
import { dayTime } from "@shared/format";
import { useNow } from "@shared/useNow";
import FindingBusyState from "./FindingBusyState.vue";
import FindingCleanState from "./FindingCleanState.vue";
import FindingTotals from "./FindingTotals.vue";
import FindingUnfinishedState from "./FindingUnfinishedState.vue";

/**
 * How a check stands, above what it found: its totals, that it found nothing, how far it is, or why it did not finish.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    run: PluginRunPageData;
    findings: FindingOverviewData | null;
}>();

const BUSY = ["queued", "running"];
const WITHOUT_RESULT = ["failed", "cancelled"];

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const state = computed(() => props.run.outcome.state);
const hasResult = computed(() => !WITHOUT_RESULT.includes(state.value));
const totals = computed(() => (hasResult.value && props.findings ? props.findings.totals : null));
const time = computed(() => dayTime(props.run.times.endedAt ?? props.run.times.queuedAt, now.value));

const shown = computed(() => {
    if (BUSY.includes(state.value)) return "busy";
    if (!hasResult.value || props.run.outcome.isPartial) return "unfinished";

    return totals.value?.findings === 0 ? "clean" : "found";
});
</script>

<template>
    <SwitchCase :value="shown">
        <template #busy><FindingBusyState :run="run" /></template>
        <template #unfinished><FindingUnfinishedState :run="run" :time="time" :totals="totals" /></template>
        <template #clean><FindingCleanState :run="run" :time="time" :gone="totals?.gone ?? null" /></template>
        <template #found>
            <template v-if="totals">
                <FindingTotals :totals="totals" :time="time" :rules="run.rules" :files="run.files" />
            </template>
        </template>
    </SwitchCase>
</template>
