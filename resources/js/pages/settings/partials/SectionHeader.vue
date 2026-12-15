<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { ChildScreenTabData, SettingGroupData } from "@/generated/types/core";

/**
 * The open section's title with its line below it, and a button for each panel the settings offer at its right end.
 */

// ----------[ Setup ]----------

defineProps<{
    section: SettingGroupData;
    tabs: ChildScreenTabData[];
    hasSearch: boolean;
}>();
</script>

<template>
    <header class="flex flex-none items-center gap-2.5 px-5.5 pt-4.5 pb-3" :class="{ 'border-b border-line': !hasSearch }">
        <div class="min-w-0">
            <h2 class="truncate text-[15px] font-semibold text-text">{{ section.title }}</h2>
            <p class="truncate text-[12px] text-text-2" data-settings-section-line>{{ section.line }}</p>
        </div>
        <div class="ml-auto flex items-center gap-2">
            <template v-for="tab in tabs" :key="tab.key">
                <SecondaryButton size="small" :href="tab.href" :data-settings-panel="tab.key">
                    {{ tab.label }}
                </SecondaryButton>
            </template>
        </div>
    </header>
</template>
