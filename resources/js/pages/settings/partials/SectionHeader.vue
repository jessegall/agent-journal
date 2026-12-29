<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import type { ChildScreenTabData, PageComponentData, SettingGroupData } from "@/generated/types/core";

/**
 * The open section's title with its line below it, and at its right end a button for each panel the section offers
 * that is not open, after what the section itself shows there.
 */

// ----------[ Setup ]----------

defineProps<{
    section: SettingGroupData;
    tabs: ChildScreenTabData[];
    openTab?: string;
    component?: PageComponentData | null;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <header class="flex flex-none items-center gap-3 border-b border-line px-settings pt-5 pb-4">
        <div class="min-w-0 flex-1">
            <h2 class="truncate text-[15px] font-semibold text-text">{{ section.title }}</h2>
            <p class="mt-0.75 text-small text-text-2" data-settings-section-line>{{ section.line }}</p>
        </div>
        <template v-if="component">
            <PageComponent :named="component" v-bind="$attrs" />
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
