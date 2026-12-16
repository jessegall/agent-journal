<script setup lang="ts">
import SettingControl from "./SettingControl.vue";
import type { SettingGroupData } from "@/generated/types/core";

/**
 * The open section's settings, each a row with its control, in one framed block under the section's small label when
 * it has one; a line when the section has no settings.
 */

// ----------[ Setup ]----------

defineProps<{
    section: SettingGroupData;
    emptyText: string;
}>();
</script>

<template>
    <div class="flex max-w-190 flex-col gap-2 px-8 pt-6 pb-10" :data-setting-group="section.key">
        <template v-if="section.settingsLabel">
            <h3 class="px-0.5 text-small font-semibold text-text-2" data-settings-label>{{ section.settingsLabel }}</h3>
        </template>
        <template v-if="section.settings.length > 0">
            <div class="rounded-card border border-line">
                <template v-for="setting in section.settings" :key="setting.key">
                    <SettingControl :setting="setting" />
                </template>
            </div>
        </template>
        <template v-else>
            <p class="px-0.5 text-field text-text-3" data-settings-empty>{{ emptyText }}</p>
        </template>
    </div>
</template>
