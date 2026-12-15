<script setup lang="ts">
import PageHeader from "@components/reader/PageHeader.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { ChildScreenTabData, SettingGroupData } from "@/generated/types/core";

/**
 * The open section's title with its line below it, and a button for each panel the settings offer at its right end.
 */

// ----------[ Setup ]----------

defineProps<{
    section: SettingGroupData;
    tabs: ChildScreenTabData[];
}>();
</script>

<template>
    <PageHeader :title="section.title">
        <template #detail>
            <p class="truncate text-small text-text-3" data-settings-section-line>{{ section.line }}</p>
        </template>
        <template #actions>
            <template v-for="tab in tabs" :key="tab.key">
                <SecondaryButton size="small" :href="tab.href" :data-settings-panel="tab.key">
                    {{ tab.label }}
                </SecondaryButton>
            </template>
        </template>
    </PageHeader>
</template>
