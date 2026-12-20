<script setup lang="ts">
import SettingBlock from "./SettingBlock.vue";
import type { SettingGroupData } from "@/generated/types/core";

/**
 * The open section's settings, and below them each group with a title of its own; a line when the section has no
 * settings.
 */

// ----------[ Setup ]----------

defineProps<{
    section: SettingGroupData;
    emptyText: string;
}>();
</script>

<template>
    <div class="flex max-w-190 flex-col gap-8 px-8 pt-6 pb-10" :data-setting-group="section.key">
        <template v-if="section.settings.length > 0">
            <SettingBlock :settings="section.settings" :label="section.settingsLabel" />
        </template>
        <template v-else>
            <p class="px-0.5 text-field text-text-3" data-settings-empty>{{ emptyText }}</p>
        </template>
        <template v-for="group in section.groups" :key="group.key">
            <SettingBlock :settings="group.settings" :label="group.title" :line="group.line" />
        </template>
    </div>
</template>
