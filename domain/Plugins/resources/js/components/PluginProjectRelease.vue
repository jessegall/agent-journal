<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { ProjectPluginReleaseData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginLine from "./PluginLine.vue";
import PluginSection from "./PluginSection.vue";

/**
 * The release a project has of a plugin, and the one before it, which can be restored.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    release: ProjectPluginReleaseData;
    isOn: boolean;
}>();

// ----------[ Methods ]----------

function restore(): void {
    const previous = props.release.previous;

    if (previous) router.post(previous.href, {}, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <PluginSection :title="translate('plugins.frontend.plugin_project_release.title')">
        <ul>
            <PluginLine
                icon="layers"
                :name="release.version"
                :line="isOn ? translate('plugins.frontend.plugin_project_release.in_use') : undefined"
            />
            <template v-if="release.previous">
                <PluginLine icon="layers" :name="release.previous.name" :line="release.previous.line">
                    <SecondaryButton size="touch" data-plugin-restore @click="restore">
                        {{ translate("plugins.frontend.plugin_project_release.restore") }}
                    </SecondaryButton>
                </PluginLine>
            </template>
        </ul>
    </PluginSection>
</template>
