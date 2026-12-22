<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { PluginUpdateProjectData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginLine from "./PluginLine.vue";
import PluginSection from "./PluginSection.vue";

/**
 * The project of an update and the others that use an older release, each with the way to its own comparison.
 */

// ----------[ Setup ]----------

defineProps<{
    projects: readonly PluginUpdateProjectData[];
}>();
</script>

<template>
    <PluginSection
        :title="translate('plugins.frontend.update.projects')"
        :count="projects.length"
    >
        <ul>
            <template v-for="project in projects" :key="project.href ?? ''">
                <PluginLine icon="folder" :name="project.name" :line="project.line">
                    <template v-if="project.href">
                        <SecondaryButton size="touch" :href="project.href">
                            {{ translate("plugins.frontend.update.compare") }}
                        </SecondaryButton>
                    </template>
                    <template v-else>
                        <span class="text-small text-text-3">
                            {{ translate("plugins.frontend.update.this_one") }}
                        </span>
                    </template>
                </PluginLine>
            </template>
        </ul>
    </PluginSection>
</template>
