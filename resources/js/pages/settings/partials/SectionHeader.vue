<script setup lang="ts">
import { computed } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import SettingsHeading from "@components/settings/SettingsHeading.vue";
import type { ChildScreenTabData, PageComponentData, SettingGroupData } from "@/generated/types/core";

/**
 * The open section's title with its line below it, and at its right end a button for each panel the section offers
 * that is not open, after what the section itself shows there.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    section: SettingGroupData;
    tabs: ChildScreenTabData[];
    openTab?: string;
    component?: PageComponentData | null;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const closedTabs = computed(() => props.tabs.filter((tab) => tab.key !== props.openTab));
</script>

<template>
    <SettingsHeading :title="section.title" :line="section.line">
        <template v-if="component || closedTabs.length > 0" #default>
            <template v-if="component">
                <PageComponent :named="component" v-bind="$attrs" />
            </template>
            <template v-for="tab in closedTabs" :key="tab.key">
                <SecondaryButton size="small" :href="tab.href" :data-settings-panel="tab.key">
                    {{ tab.label }}
                </SecondaryButton>
            </template>
        </template>
    </SettingsHeading>
</template>
