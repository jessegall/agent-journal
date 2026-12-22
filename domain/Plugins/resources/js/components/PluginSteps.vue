<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * Where adding a plugin stands: its source, its review and the projects it is turned on for.
 */

// ----------[ Types ]----------

export type PluginStep = "source" | "review" | "project";

// ----------[ Setup ]----------

defineProps<{
    at: PluginStep;
}>();

const STEPS: readonly { key: PluginStep; label: string }[] = [
    { key: "source", label: translate("plugins.frontend.plugin_steps.source") },
    { key: "review", label: translate("plugins.frontend.plugin_steps.review") },
    { key: "project", label: translate("plugins.frontend.plugin_steps.project") },
];
</script>

<template>
    <ol
        class="ml-4 flex flex-none items-center gap-1.5 text-small text-text-4"
        :aria-label="translate('plugins.frontend.plugin_steps.label')"
    >
        <template v-for="(step, position) in STEPS" :key="step.key">
            <li class="flex items-center gap-1.5" :aria-current="step.key === at ? 'step' : undefined">
                <template v-if="position > 0"><Icon name="chevron" :size="12" /></template>
                <span :class="{ 'font-medium text-text': step.key === at }">{{ step.label }}</span>
            </li>
        </template>
    </ol>
</template>
