<script setup lang="ts">
import type { ChatAutomationRunData } from "@generated/types/chat";
import { dayTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";

/**
 * The last runs of an automation, each with its time and how it ended, and why when it failed.
 */

// ----------[ Setup ]----------

defineProps<{
    runs: ChatAutomationRunData[];
}>();

// ----------[ Composables ]----------

const now = useNow();
</script>

<template>
    <template v-if="runs.length > 0">
        <ol class="m-0 grid gap-1 p-0" :aria-label="translate('chat.frontend.automations.runs')">
            <li
                v-for="run in runs"
                :key="run.id"
                class="grid grid-cols-[auto_1fr] gap-x-3 text-text-3"
                data-automation-run
            >
                <time class="tabular-nums" :datetime="run.at">{{ dayTime(run.at, now) }}</time>
                <span class="wrap-anywhere" :class="{ 'text-tone-warn': run.hasFailed }">
                    {{ run.reason ? `${run.outcome}: ${run.reason}` : run.outcome }}
                </span>
            </li>
        </ol>
    </template>
    <template v-else>
        <p class="m-0 text-text-3">{{ translate("chat.frontend.automations.no_runs") }}</p>
    </template>
</template>
