<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import ReadReceipt from "@components/record/ReadReceipt.vue";
import Reader from "@components/reader/Reader.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { pageComponent } from "@layouts/pageComponents";
import { provideHostProp } from "@shared/hostProp";
import { provideRecordQuery } from "@shared/useRecordQuery";
import type { PageComponentData } from "@shared/CoreTypes";
import type { ReportPageTargetData } from "@generated/types/documents";

/**
 * A report beside the library: its number, whether it was read, title and abstract, and its tabs. Each tab is a page of
 * its own at its own address, and the page names the component that fills the space below the tabs.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ target: ReportPageTargetData; tab: string; tabComponent: PageComponentData }>();
const chosen = ref(props.tab);
const tabView = computed(() => pageComponent(props.tabComponent));

// A form or a comment drawn on a tab reloads the report and the tab it changed.
provideRecordQuery(["target", "text", "links", "details"]);
provideHostProp("text");

watch(
    () => props.tab,
    (tab) => (chosen.value = tab),
);

watch(chosen, (key) => {
    const tab = props.target.tabs.find((candidate) => candidate.key === key);

    if (key !== props.tab && tab !== undefined) router.visit(tab.href, { preserveScroll: true });
});
</script>

<template>
    <Reader :page="target.page" data-report-record>
        <template #meta>
            <span class="font-mono">report {{ target.report.number }}</span>
            <ReadReceipt target-key="report" :target-id="target.report.number" />
        </template>
        <Tabs v-model="chosen" :tabs="target.tabs" label="Report">
            <template #[tab]>
                <component :is="tabView" v-bind="{ ...$attrs, target }" />
            </template>
        </Tabs>
    </Reader>
</template>
