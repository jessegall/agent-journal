<script setup lang="ts">
import SectionLine from "@components/list/SectionLine.vue";
import { translate } from "@shared/translate";
import PluginSection from "./PluginSection.vue";

/**
 * The skills a release shares with agents; nothing for a release without skills.
 */

// ----------[ Setup ]----------

defineProps<{
    skills: readonly string[];
}>();
</script>

<template>
    <template v-if="skills.length > 0">
        <PluginSection :title="translate('plugins.frontend.plugin_skills.title')" :count="skills.length">
            <ul>
                <template v-for="skill in skills" :key="skill">
                    <SectionLine icon="book" :name="skill" />
                </template>
            </ul>
        </PluginSection>
    </template>
</template>
