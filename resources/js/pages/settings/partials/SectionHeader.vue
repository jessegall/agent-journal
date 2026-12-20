<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { ChildScreenTabData, SettingGroupData } from "@/generated/types/core";

/**
 * The open section's title with its line below it, and at its right end a button for each panel the section offers
 * that is not open.
 */

// ----------[ Setup ]----------

defineProps<{
    section: SettingGroupData;
    tabs: ChildScreenTabData[];
    openTab?: string;
}>();
</script>

<template>
    <header class="flex flex-none items-center gap-3 border-b border-line px-4 @2xl/page:px-8 pt-5 pb-4">
        <div class="min-w-0 flex-1">
            <h2 class="truncate text-[15px] font-semibold text-text">{{ section.title }}</h2>
            <p class="mt-0.75 truncate text-small text-text-2" data-settings-section-line>{{ section.line }}</p>
        </div>
        <template v-for="tab in tabs" :key="tab.key">
            <template v-if="tab.key !== openTab">
                <SecondaryButton size="small" :href="tab.href" :data-settings-panel="tab.key">
                    {{ tab.label }}
                </SecondaryButton>
            </template>
        </template>
    </header>
</template>
