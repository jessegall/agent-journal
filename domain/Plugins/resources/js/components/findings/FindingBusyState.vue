<script setup lang="ts">
import { computed } from "vue";
import type { PluginRunPageData } from "@generated/types/plugins";
import { runTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import { numberText } from "../../composables/findingNumbers";
import FindingMark from "./FindingMark.vue";
import FindingState from "./FindingState.vue";

/**
 * How far a scan is that waits or runs: how much of the folder was read, or how many files were scanned, with a bar.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    run: PluginRunPageData;
}>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const filesText = computed(() => {
    if (props.run.stage !== null) return props.run.stage;

    const files = props.run.progress;
    if (files === null || files.checked === 0) return null;

    return translate("plugins.frontend.findings.of_files", {
        checked: numberText(files.checked),
        total: numberText(files.total),
    });
});

const timeText = computed(() => {
    const { startedAt } = props.run.times;

    return startedAt === null ? null : runTime(now.value.getTime() - Date.parse(startedAt));
});

const percent = computed(() => {
    const files = props.run.progress;

    return files === null ? props.run.copyPercentage : Math.round((files.checked / files.total) * 100);
});

const waitText = computed(() => {
    const { reason, label } = props.run.outcome;

    return [reason ?? label, percent.value === null ? null : `${percent.value}%`];
});

const line = computed(() => {
    const parts = props.run.outcome.state === "queued" ? waitText.value : [filesText.value, timeText.value];

    return parts.filter(Boolean).join(" · ");
});
</script>

<template>
    <FindingState :title="translate('plugins.frontend.findings.checking')" :line="line">
        <template #mark><FindingMark state="busy" /></template>
        <template v-if="percent !== null">
            <div
                role="progressbar"
                :aria-label="translate('plugins.frontend.findings.checking')"
                :aria-valuenow="percent"
                aria-valuemin="0"
                aria-valuemax="100"
                class="h-1.5 w-80 max-w-full overflow-hidden rounded-full bg-bar-track max-sm:w-full sm:ml-6"
            >
                <div
                    class="h-full rounded-full bg-tone-work transition-[width] duration-200 motion-reduce:transition-none"
                    :style="{ width: `${percent}%` }"
                />
            </div>
        </template>
    </FindingState>
</template>
