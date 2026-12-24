<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import Toggle from "@components/form/Toggle.vue";
import SectionLine from "@components/list/SectionLine.vue";
import type { PluginProjectData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginSection from "./PluginSection.vue";
import { usePluginSend } from "../composables/pluginSend";

/**
 * The projects with the switch of the plugin for each; a project without a checkout cannot be switched on.
 */

// ----------[ Setup ]----------

defineProps<{
    projects: readonly PluginProjectData[];
}>();

// ----------[ Composables ]----------

const send = usePluginSend();

// ----------[ Methods ]----------

function flip(project: PluginProjectData): void {
    if (project.switchHref) send(project.switchHref);
}

function lineOf(project: PluginProjectData): string {
    return project.switchHref ? project.line : translate("plugins.frontend.plugin_projects.no_checkout");
}
</script>

<template>
    <PluginSection :title="translate('plugins.frontend.plugin_projects.title')" :count="projects.length">
        <ul>
            <template v-for="project in projects" :key="project.id">
                <SectionLine icon="folder" :name="project.name" :line="lineOf(project)" :href="project.href">
                    <template v-if="project.state"><StateBadge v-bind="project.state" /></template>
                    <template v-if="project.updateHref">
                        <SecondaryButton size="touch" :href="project.updateHref" data-plugin-update-link>
                            {{ translate("plugins.frontend.plugin_projects.update") }}
                        </SecondaryButton>
                    </template>
                    <Toggle
                        :label="project.name"
                        :model-value="project.isOn"
                        :disabled="!project.switchHref"
                        data-plugin-switch
                        @update:model-value="flip(project)"
                    />
                </SectionLine>
            </template>
        </ul>
        <template v-if="projects.length === 0">
            <p class="m-0 text-small text-text-3">{{ translate("plugins.frontend.plugin_projects.none") }}</p>
        </template>
    </PluginSection>
</template>
