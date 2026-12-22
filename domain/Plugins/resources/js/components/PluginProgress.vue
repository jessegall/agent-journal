<script setup lang="ts">
import { computed } from "vue";
import StepMark from "@components/feedback/StepMark.vue";
import type { PluginRunTimesData } from "@generated/types/plugins";
import { clockTime } from "@shared/format";
import { translate } from "@shared/translate";
import PluginSection from "./PluginSection.vue";

/**
 * Where a check that has not ended stands: queued, running, and its result to come.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    times: PluginRunTimesData;
}>();

// ----------[ Computed ]----------

const steps = computed(() => {
    const { queuedAt, startedAt } = props.times;

    return [
        {
            label: translate("plugins.frontend.plugin_progress.queued"),
            status: startedAt ? "done" : "running",
            time: clockTime(queuedAt),
        },
        {
            label: translate("plugins.frontend.plugin_progress.running"),
            status: startedAt ? "running" : "waiting",
            time: startedAt ? clockTime(startedAt) : "",
        },
        { label: translate("plugins.frontend.plugin_progress.result"), status: "waiting", time: "" },
    ] as const;
});
</script>

<template>
    <PluginSection :title="translate('plugins.frontend.plugin_progress.title')">
        <ol class="divide-y divide-line">
            <li v-for="step in steps" :key="step.label" class="flex min-h-11.5 items-center gap-3 text-field">
                <StepMark :status="step.status" size="compact" :class="{ 'text-text-4': step.status === 'waiting' }" />
                <span class="flex-1" :class="step.status === 'waiting' ? 'text-text-3' : 'font-medium text-text'">
                    {{ step.label }}
                </span>
                <span class="text-small text-text-3 tabular-nums">{{ step.time }}</span>
            </li>
        </ol>
    </PluginSection>
</template>
