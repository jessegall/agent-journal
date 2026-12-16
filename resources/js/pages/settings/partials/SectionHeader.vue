<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { useHostedActions } from "@/composables/usePageActions";
import type { ChangedSettingsData, ChildScreenTabData, SettingGroupData } from "@/generated/types/core";

/**
 * The open section's title with its line below it; at its right end how many of its settings are changed with Reset
 * all, which asks first, and a button for each panel the section offers that is not open.
 */

// ----------[ Setup ]----------

defineProps<{
    section: SettingGroupData;
    changedSettings: ChangedSettingsData | null;
    tabs: ChildScreenTabData[];
    openTab?: string;
}>();

// ----------[ Composables ]----------

const { choose } = useHostedActions();
</script>

<template>
    <header class="flex flex-none items-center gap-3 border-b border-line px-8 pt-5 pb-4">
        <div class="min-w-0 flex-1">
            <h2 class="truncate text-[15px] font-semibold text-text">{{ section.title }}</h2>
            <p class="mt-0.75 truncate text-small text-text-2" data-settings-section-line>{{ section.line }}</p>
        </div>
        <template v-if="changedSettings">
            <span class="text-small text-text-3 tabular-nums" data-settings-changed>{{ changedSettings.text }}</span>
            <GhostButton size="small" data-settings-reset-all @click="choose(changedSettings.resetAll)">
                <Icon name="reset" :size="13" />
                {{ changedSettings.resetAll.label }}
            </GhostButton>
        </template>
        <template v-for="tab in tabs" :key="tab.key">
            <template v-if="tab.key !== openTab">
                <SecondaryButton size="small" :href="tab.href" :data-settings-panel="tab.key">
                    {{ tab.label }}
                </SecondaryButton>
            </template>
        </template>
    </header>
</template>
