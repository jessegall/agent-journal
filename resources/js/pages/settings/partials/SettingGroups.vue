<script setup lang="ts">
import { computed } from "vue";
import TitledSection from "@components/display/TitledSection.vue";
import SettingControl from "./SettingControl.vue";
import type { SettingData, SettingGroupData } from "@/generated/types/core";

/**
 * Every part of the journal's settings as a group, each setting with its control in one framed block, in two columns on
 * a wide page; with words searched for, only the settings whose name or line holds them, and a line when none does.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    groups: SettingGroupData[];
    words: string;
    noMatchText: string;
}>();

// ----------[ Computed ]----------

const shownGroups = computed(() => props.groups.map(shownGroupOf).filter((group) => group.settings.length > 0));

// ----------[ Methods ]----------

function shownGroupOf(group: SettingGroupData): SettingGroupData {
    return { ...group, settings: group.settings.filter(holdsWords) };
}

function holdsWords(setting: SettingData): boolean {
    const searched = props.words.trim().toLowerCase();

    return `${setting.label} ${setting.description} ${setting.key}`.toLowerCase().includes(searched);
}
</script>

<template>
    <div class="gap-x-8 px-5.5 py-4.5 @5xl:columns-2">
        <template v-if="shownGroups.length === 0">
            <p class="text-body text-text-3" data-settings-no-match>{{ noMatchText }}</p>
        </template>
        <template v-for="group in shownGroups" :key="group.title">
            <TitledSection
                class="mb-6 break-inside-avoid"
                :title="group.title"
                :level="2"
                :data-setting-group="group.key"
            >
                <p class="text-small text-text-3">{{ group.line }}</p>
                <div class="overflow-hidden rounded-card border border-line">
                    <template v-for="setting in group.settings" :key="setting.key">
                        <SettingControl :setting="setting" />
                    </template>
                </div>
            </TitledSection>
        </template>
    </div>
</template>
