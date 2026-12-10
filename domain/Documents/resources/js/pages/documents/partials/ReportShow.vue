<script setup lang="ts">
import { computed } from "vue";
import ReadReceipt from "@components/record/ReadReceipt.vue";
import Reader from "@components/reader/Reader.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { pageComponent } from "@layouts/pageComponents";
import { provideHostKey } from "@shared/hostKey";
import { provideRecordQuery } from "@shared/useRecordQuery";
import type { PageComponentData } from "@shared/CoreTypes";
import type { RecordHeaderData } from "@generated/types/documents";

/**
 * A report beside the library: its number, whether it was read, title and abstract, and its tabs. Each tab is a page of
 * its own at its own address, and the page names the component that fills the space below the tabs.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ record: RecordHeaderData; tab: string; tabComponent: PageComponentData }>();
const tabView = computed(() => pageComponent(props.tabComponent));

// A form or a comment drawn on a tab reloads the header and the parts of the tab it changed, never the text.
provideRecordQuery(["record", "commentContext", "comments", "links", "details"]);
provideHostKey("commentContext");
</script>

<template>
    <Reader :page="record.page" data-report-record>
        <template #meta>
            <span class="font-mono">report {{ record.number }}</span>
            <ReadReceipt target-key="report" :target-id="record.number" />
        </template>
        <Tabs :model-value="tab" :tabs="record.tabs" label="Report">
            <template #[tab]>
                <component :is="tabView" v-bind="{ ...$attrs, record }" />
            </template>
        </Tabs>
    </Reader>
</template>
