<script setup lang="ts">
import SectionLine from "@components/list/SectionLine.vue";
import type { PluginToolData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginSection from "./PluginSection.vue";

/**
 * The tools a release adds for agents; nothing for a release without tools.
 */

// ----------[ Setup ]----------

defineProps<{
    tools: readonly PluginToolData[];
}>();
</script>

<template>
    <template v-if="tools.length > 0">
        <PluginSection :title="translate('plugins.frontend.plugin_tools.title')" :count="tools.length">
            <ul>
                <template v-for="tool in tools" :key="tool.name">
                    <SectionLine icon="toolbox" :name="tool.title" :line="tool.description" />
                </template>
            </ul>
        </PluginSection>
    </template>
</template>
