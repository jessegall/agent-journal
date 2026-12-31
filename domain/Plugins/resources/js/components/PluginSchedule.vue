<script setup lang="ts">
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import type { CheckRuns, ProjectPluginPageData, RunSchedule } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { useProjectSave } from "../composables/projectSaves";
import PluginSection from "./PluginSection.vue";

/**
 * When the checks of a plugin run on a project; each choice saves in place.
 */

// ----------[ Setup ]----------

defineProps<{
    settings: ProjectPluginPageData["settings"];
    disabled: boolean;
}>();

const RUNS: readonly { value: CheckRuns; label: string }[] = [
    { value: "manual", label: translate("plugins.frontend.project.by_hand") },
    { value: "after_edits", label: translate("plugins.frontend.project.after_edits") },
];

const RUN_SCHEDULES: readonly { value: RunSchedule; label: string }[] = [
    { value: "never", label: translate("plugins.frontend.project.never") },
    { value: "weekly", label: translate("plugins.frontend.project.weekly") },
    { value: "daily", label: translate("plugins.frontend.project.daily") },
];

// ----------[ Composables ]----------

const save = useProjectSave();
</script>

<template>
    <PluginSection :title="translate('plugins.frontend.project.when')">
        <SegmentedControl
            class="mt-1 self-start"
            :label="translate('plugins.frontend.project.when')"
            :items="RUNS"
            :model-value="settings.checkRuns"
            :disabled="disabled"
            @update:model-value="save({ checkRuns: $event })"
        />
    </PluginSection>
    <PluginSection :title="translate('plugins.frontend.project.whole')">
        <SegmentedControl
            class="mt-1 self-start"
            :label="translate('plugins.frontend.project.whole')"
            :items="RUN_SCHEDULES"
            :model-value="settings.wholeRuns"
            :disabled="disabled"
            @update:model-value="save({ wholeRuns: $event })"
        />
    </PluginSection>
</template>
