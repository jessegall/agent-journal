<script setup lang="ts">
import SettingsEmpty from "@components/settings/SettingsEmpty.vue";
import SettingsSection from "@components/settings/SettingsSection.vue";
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
    <div :data-setting-group="section.key">
        <template v-if="section.settings.length > 0 || section.groups.length === 0">
            <SettingsSection :title="section.settingsLabel">
                <template v-for="setting in section.settings" :key="setting.key">
                    <SettingControl :setting="setting" />
                </template>
                <template v-if="section.settings.length === 0">
                    <SettingsEmpty :title="emptyText" />
                </template>
            </SettingsSection>
        </template>
        <template v-for="group in section.groups" :key="group.key">
            <SettingsSection :title="group.title" :line="group.line">
                <template v-for="setting in group.settings" :key="setting.key">
                    <SettingControl :setting="setting" />
                </template>
            </SettingsSection>
        </template>
    </div>
</template>
