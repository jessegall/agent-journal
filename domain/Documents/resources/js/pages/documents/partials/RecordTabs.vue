<script setup lang="ts">
import { ref } from "vue";
import Tabs from "@components/tabs/Tabs.vue";
import type { TabItem } from "@components/display/tabs";
import { useRecordQuery } from "@shared/useRecordQuery";
import type { RecordLinksPartData } from "@generated/types/documents";
import RecordLinks from "../RecordLinks.vue";

/**
 * A document's or report's tabs: the chosen one is read when it is chosen, the Links tab shows the record's links, and
 * every other tab is the page's own slot.
 */
const props = defineProps<{
    tab: string;
    tabs: readonly TabItem[];
    label: string;
    source: string;
    links: RecordLinksPartData["links"] | null;
}>();
const slots = defineSlots<Record<string, () => unknown>>();
const chosen = ref(props.tab);
const ask = useRecordQuery();

function choose(tab: string): void {
    chosen.value = tab;
    ask({ tab });
}
</script>

<template>
    <Tabs :model-value="chosen" :tabs="tabs" :label="label" @update:model-value="choose">
        <template v-for="(_, name) in slots" #[name]><slot :name="name" /></template>
        <template #links>
            <template v-if="links"><RecordLinks :source="source" :links="links" /></template>
        </template>
    </Tabs>
</template>
