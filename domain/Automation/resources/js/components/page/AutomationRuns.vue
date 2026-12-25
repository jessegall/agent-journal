<script setup lang="ts">
import { computed, ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import type { AutomationRunItemData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import PageSection from "./PageSection.vue";
import RunLine from "./RunLine.vue";

/**
 * The runs of an automation on its page, the newest first; the older ones show once they are asked for.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    runs: AutomationRunItemData[];
}>();

const FIRST_RUNS = 10;

// ----------[ State ]----------

const isWhole = ref(false);

// ----------[ Computed ]----------

const shownRuns = computed(() => (isWhole.value ? props.runs : props.runs.slice(0, FIRST_RUNS)));
</script>

<template>
    <PageSection :title="translate('automation.frontend.history.label')" :count="runs.length" data-automation-runs>
        <template v-if="runs.length > 0">
            <ol class="m-0 list-none border-t border-line p-0">
                <template v-for="run in shownRuns" :key="run.id">
                    <RunLine :run="run" />
                </template>
            </ol>
        </template>
        <template v-else>
            <p class="m-0 border-t border-line py-2 text-body text-text-3" data-no-runs>
                {{ translate("automation.frontend.history.empty") }}
            </p>
        </template>
        <template v-if="runs.length > shownRuns.length">
            <GhostButton size="touch" class="mt-1" data-all-runs @click="isWhole = true">
                {{ translate("automation.frontend.history.more", { count: runs.length }) }}
            </GhostButton>
        </template>
    </PageSection>
</template>
