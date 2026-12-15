<script setup lang="ts">
import { computed } from "vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import SettingControl from "./SettingControl.vue";
import type { SettingData, SettingGroupData } from "@/generated/types/core";

/**
 * The open section's settings, each with its control, in one framed block; with words searched for, only the settings
 * whose name or line holds them, and a line when none does or the section has no settings.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    section: SettingGroupData;
    words: string;
    noMatchText: string;
    emptyText: string;
}>();

// ----------[ Computed ]----------

const shownSettings = computed(() => props.section.settings.filter(holdsWords));
const emptyLine = computed(() => emptyLineOf());

// ----------[ Methods ]----------

function holdsWords(setting: SettingData): boolean {
    const searched = props.words.trim().toLowerCase();

    return `${setting.label} ${setting.description} ${setting.key}`.toLowerCase().includes(searched);
}

function emptyLineOf(): string | null {
    if (props.section.settings.length === 0) {
        return props.emptyText;
    }

    return shownSettings.value.length === 0 ? props.noMatchText : null;
}
</script>

<template>
    <div class="px-5.5 py-4.5" :data-setting-group="section.key">
        <template v-if="emptyLine">
            <EmptyState density="panel" :title="emptyLine" data-settings-empty />
        </template>
        <template v-else>
            <div class="overflow-hidden rounded-card border border-line">
                <template v-for="setting in shownSettings" :key="setting.key">
                    <SettingControl :setting="setting" />
                </template>
            </div>
        </template>
    </div>
</template>
