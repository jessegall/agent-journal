<script setup lang="ts">
import { computed } from 'vue';
import ComponentView from '@/components/ComponentView/ComponentView.vue';
import LibraryTabs from '@/components/library/Tabs.vue';
import { useWindowReload } from '@/framework/useWindowQuery';
import type { Tabs } from '@/generated/types/core';

const props = defineProps<{ node: Tabs }>();
const reload = useWindowReload();
const selected = computed(() => props.node.choices.find((tab) => tab.isChosen)?.key ?? '');

function choose(tab: string): void {
    if (tab !== selected.value) {
        reload({ tab }, { preserveErrors: true });
    }
}
</script>

<template>
    <LibraryTabs
        :model-value="selected"
        :tabs="node.choices"
        :label="node.key"
        @update:model-value="choose"
    >
        <template v-for="tab in node.choices" :key="tab.key" #[tab.key]>
            <ComponentView v-if="tab.isChosen" :node="node.shown" />
        </template>
    </LibraryTabs>
</template>
