<script setup lang="ts">
import { computed, ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import { translate } from "@shared/translate";
import HistoryRun from "./HistoryRun.vue";
import { useAutomationHistory } from "../../composables/useAutomationHistory";

/**
 * What an automation did, the newest run first, with the button that runs it now. The first few runs show until all are
 * asked for. The stamp is any text that changes when the automation ran or was changed.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    automationId: string;
    stamp: string;
}>();

const FIRST_RUNS = 5;

// ----------[ State ]----------

const isWhole = ref(false);

// ----------[ Composables ]----------

const { history, hasFailed } = useAutomationHistory(
    () => props.automationId,
    () => props.stamp,
);

// ----------[ Computed ]----------

const runs = computed(() => history.value?.runs ?? []);
const shownRuns = computed(() => (isWhole.value ? runs.value : runs.value.slice(0, FIRST_RUNS)));
</script>

<template>
    <div class="grid justify-items-start gap-2" data-run-history>
        <template v-if="shownRuns.length > 0">
            <ol
                class="m-0 grid w-full gap-2 p-0"
                :class="{ 'max-h-80 overflow-y-auto': isWhole }"
                :aria-label="translate('automation.frontend.history.label')"
            >
                <template v-for="run in shownRuns" :key="run.id">
                    <HistoryRun :run="run" />
                </template>
            </ol>
        </template>
        <template v-else-if="history">
            <p class="m-0 text-text-3" data-no-runs>{{ translate("automation.frontend.history.empty") }}</p>
        </template>
        <template v-if="hasFailed">
            <p class="m-0 text-tone-warn" role="status">{{ translate("automation.frontend.history.failed") }}</p>
        </template>
        <template v-if="runs.length > shownRuns.length">
            <GhostButton size="small" data-all-runs @click="isWhole = true">
                {{ translate("automation.frontend.history.more", { count: runs.length }) }}
            </GhostButton>
        </template>
        <template v-if="history?.runNow">
            <PageActionButton :action="history.runNow" size="touch" data-run-now />
        </template>
    </div>
</template>
