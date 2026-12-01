<script setup lang="ts">
import { computed, ref } from "vue";
import Notice from "@library/Notice";
import ReadReceipt from "@library/ReadReceipt";
import Reader from "@library/Reader";
import RichText from "@library/RichText";
import Tabs from "@library/Tabs";
import { useRecordQuery } from "@library/useRecordQuery";
import RecordComments from "@domain/comments/exports/RecordComments";
import { settleReport } from "@generated/routes/documents";
import type { ReportRecordView } from "@generated/types/documents";
import RecordLinks from "../RecordLinks.vue";
import RecordDetails from "./RecordDetails.vue";

/**
 * A report on its own page: its number, whether it was read, title and abstract, and its Text, Links and Details tabs,
 * each read when it is chosen.
 */
const props = defineProps<{ view: ReportRecordView }>();
const tab = ref(props.view.tab);
const ask = useRecordQuery();
const label = computed(() => `report ${props.view.report.number}`);

const TABS = [
    { key: "text", label: "Text" },
    { key: "links", label: "Links" },
    { key: "details", label: "Details" },
];

function choose(chosen: string): void {
    tab.value = chosen;
    ask({ tab: chosen });
}
</script>

<template>
    <Reader :title="view.report.title" :abstract="view.report.abstract" data-report-record>
        <template #meta>
            <span class="font-mono">{{ label }}</span>
            <ReadReceipt target-key="report" :target-id="view.report.number" />
        </template>
        <Tabs :model-value="tab" :tabs="TABS" label="Report" @update:model-value="choose">
            <template #text>
                <div class="flex flex-col gap-3">
                    <RichText :html="view.bodyHtml" />
                    <template v-if="view.isPublic">
                        <Notice>This report is shared publicly: a comment you leave here will be public.</Notice>
                    </template>
                    <template v-if="view.comments"><RecordComments v-bind="view.comments" /></template>
                </div>
            </template>
            <template #links>
                <template v-if="view.links"><RecordLinks :source="label" :links="view.links" /></template>
            </template>
            <template #details>
                <template v-if="view.details">
                    <RecordDetails
                        :label="label"
                        editing="free"
                        :attention="view.report.attention"
                        :settlements="view.details.settlements"
                        :settle-url="settleReport.url(view.report.number)"
                        :revision="1"
                    />
                </template>
            </template>
        </Tabs>
    </Reader>
</template>
