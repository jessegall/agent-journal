<script setup lang="ts">
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingControl from "./SettingControl.vue";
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
    <div class="flex max-w-190 flex-col gap-6 px-4 @2xl/page:px-8 pt-6 pb-10" :data-setting-group="section.key">
        <template v-if="section.settings.length > 0">
            <SettingGroup :title="section.settingsLabel">
                <template v-for="setting in section.settings" :key="setting.key">
                    <SettingControl :setting="setting" />
                </template>
            </SettingGroup>
        </template>
        <template v-else>
            <p class="px-0.5 text-field text-text-3" data-settings-empty>{{ emptyText }}</p>
        </template>
        <template v-for="group in section.groups" :key="group.key">
            <SettingGroup :title="group.title" :line="group.line">
                <template v-for="setting in group.settings" :key="setting.key">
                    <SettingControl :setting="setting" />
                </template>
            </SettingGroup>
        </template>
    </div>
</template>
