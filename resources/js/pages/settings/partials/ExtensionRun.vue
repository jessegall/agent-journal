<script setup lang="ts">
import CopyButton from "@components/button/CopyButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import SettingsContent from "@components/settings/SettingsContent.vue";
import SettingsSection from "@components/settings/SettingsSection.vue";
import ExtensionStep from "./ExtensionStep.vue";
import type { ExtensionRunData } from "@/generated/types/core";

/**
 * An install or removal under way, with its steps and Stop, or one that failed, with why and what is back.
 */

// ----------[ Setup ]----------

defineProps<{
    run: ExtensionRunData;
    copyLabel: string;
}>();
</script>

<template>
    <SettingsSection :title="run.title" data-extension-run>
        <template v-if="run.time" #actions>
            <span class="text-field text-text-3 tabular-nums">{{ run.time }}</span>
        </template>
        <SettingsContent is-tight>
            <ul class="m-0 list-none p-0" aria-live="polite">
                <template v-for="step in run.steps" :key="step.name">
                    <ExtensionStep :step="step" />
                </template>
            </ul>
        </SettingsContent>
        <SettingsContent>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                <template v-if="run.stop"><PageActionButton :action="run.stop" size="large" /></template>
                <template v-if="run.retry"><PageActionButton :action="run.retry" size="large" is-primary /></template>
                <template v-if="run.report"><CopyButton :text="run.report" :copy-label="copyLabel" /></template>
                <p class="m-0 min-w-0 text-body text-text-2">{{ run.line }} {{ run.footText }}</p>
            </div>
        </SettingsContent>
    </SettingsSection>
</template>
