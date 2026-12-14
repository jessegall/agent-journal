<script setup lang="ts">
import TitledSection from "@components/display/TitledSection.vue";
import SettingControl from "./SettingControl.vue";
import type { SettingGroupData } from "@/generated/types/core";

/**
 * Every part of the journal's settings as a group, each setting with its control.
 */

// ----------[ Setup ]----------

defineProps<{
    groups: SettingGroupData[];
    saveLabel: string;
    resetLabel: string;
}>();
</script>

<template>
    <div class="flex max-w-190 flex-col gap-6 px-5.5 py-4.5">
        <template v-for="group in groups" :key="group.title">
            <TitledSection :title="group.title" :level="2" data-setting-group>
                <template v-for="setting in group.settings" :key="setting.key">
                    <SettingControl :setting="setting" :save-label="saveLabel" :reset-label="resetLabel" />
                </template>
            </TitledSection>
        </template>
    </div>
</template>
