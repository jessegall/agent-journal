<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import SectionLine from "@components/list/SectionLine.vue";
import type { ProjectPluginReleaseData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginSection from "./PluginSection.vue";

/**
 * The release a project has of a plugin, a newer one to update to, and the one before it with the way back to it.
 */

// ----------[ Setup ]----------

defineProps<{
    release: ProjectPluginReleaseData;
    isOn: boolean;
}>();
</script>

<template>
    <PluginSection :title="translate('plugins.frontend.plugin_project_release.title')">
        <ul>
            <SectionLine
                icon="layers"
                :name="release.version"
                :line="isOn ? translate('plugins.frontend.plugin_project_release.in_use') : undefined"
            />
            <template v-if="release.update">
                <SectionLine icon="layers" :name="release.update.name" :line="release.update.line">
                    <SecondaryButton size="touch" :href="release.update.href" data-plugin-update-link>
                        {{ translate("plugins.frontend.plugin_project_release.update") }}
                    </SecondaryButton>
                </SectionLine>
            </template>
            <template v-if="release.previous && release.restore">
                <SectionLine
                    icon="layers"
                    :name="release.previous"
                    :line="translate('plugins.frontend.plugin_project_release.previous')"
                >
                    <PageActionButton :action="release.restore" size="touch" data-plugin-restore />
                </SectionLine>
            </template>
        </ul>
    </PluginSection>
</template>
