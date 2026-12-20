<script setup lang="ts">
import Tab from "@components/tabs/Tab.vue";
import Tabs from "@components/tabs/Tabs.vue";
import type { PagePanelData } from "@/generated/types/core";

/**
 * The tabs of a panel beside a page, one round icon for each child page; the open one shows its name.
 */

// ----------[ Setup ]----------

defineProps<{
    panel: PagePanelData;
}>();
</script>

<template>
    <Tabs
        :model-value="panel.openKey ?? ''"
        class="min-w-0"
        :label="panel.label"
        variant="bare"
        :has-panels="false"
        keeps-page-state
        data-page-panel-tabs
    >
        <template #tabs>
            <template v-for="tab in panel.tabs" :key="tab.key">
                <Tab bare pill compact :value="tab.key" :label="tab.label" :icon="tab.icon" :href="tab.href" />
            </template>
        </template>
    </Tabs>
</template>
