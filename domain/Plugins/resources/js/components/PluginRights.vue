<script setup lang="ts">
import SectionLine from "@components/list/SectionLine.vue";
import type { PluginRightData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginSection from "./PluginSection.vue";

/**
 * What a release may do in the projects it is on for.
 */

// ----------[ Setup ]----------

defineProps<{
    rights: readonly PluginRightData[];
}>();
</script>

<template>
    <PluginSection :title="translate('plugins.frontend.plugin_rights.title')" :count="rights.length">
        <ul>
            <template v-for="right in rights" :key="right.label">
                <SectionLine :icon="right.icon" :name="right.label" :line="right.line ?? undefined" />
            </template>
        </ul>
    </PluginSection>
</template>
