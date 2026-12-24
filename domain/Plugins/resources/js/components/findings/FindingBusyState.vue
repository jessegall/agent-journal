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
 * How far a check is that waits or runs: how many files it looked at and for how long, with a bar.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    run: PluginRunPageData;
}>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const filesText = computed(() => {
    const files = props.run.progress;
    if (files === null) return null;

    return translate("plugins.frontend.findings.of_files", {
        checked: numberText(files.checked),
        total: numberText(files.total),
    });
});

const timeText = computed(() => {
    const { startedAt } = props.run.times;

    return startedAt === null ? null : runTime(now.value.getTime() - Date.parse(startedAt));
});

const line = computed(() => {
    const { state, reason, label } = props.run.outcome;

    return state === "queued" ? (reason ?? label) : [filesText.value, timeText.value].filter(Boolean).join(" · ");
});

const percent = computed(() => {
    const files = props.run.progress;

    return files === null ? 0 : (files.checked / files.total) * 100;
});
</script>

<template>
    <FindingState :title="translate('plugins.frontend.findings.checking')" :line="line">
        <template #mark><FindingMark state="busy" /></template>
        <template v-if="run.progress">
            <div
                role="progressbar"
                :aria-label="translate('plugins.frontend.findings.checking')"
                :aria-valuenow="Math.round(percent)"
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
