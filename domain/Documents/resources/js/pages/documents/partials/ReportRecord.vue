<script setup lang="ts">
import { computed } from "vue";
import Notice from "./Notice.vue";
import ReadReceipt from "@components/record/ReadReceipt.vue";
import Reader from "@components/reader/Reader.vue";
import RichText from "@components/Text/RichText.vue";
import RecordComments from "@domain/comments/exports/RecordComments";
import { report as reportRoute, reportTab, settleReport } from "@generated/routes/documents";
import type { ReportRecordView } from "@generated/types/documents";
import RecordDetails from "./RecordDetails.vue";
import RecordTabs from "./RecordTabs.vue";

/**
 * A report on its own page: its number, whether it was read, title and abstract, and its Text, Links and Details tabs,
 * each read when it is chosen.
 */
const props = defineProps<{ view: ReportRecordView }>();
const label = computed(() => `report ${props.view.report.number}`);

const TABS = [
    { key: "text", label: "Text" },
    { key: "links", label: "Links" },
    { key: "details", label: "Details" },
];

// The address of each tab: Text is the report's own, the others follow it.
const tabAddresses = computed(() => {
    const report = props.view.report.number;

    return {
        text: reportRoute.url({ report }),
        links: reportTab.url({ report, tab: "links" }),
        details: reportTab.url({ report, tab: "details" }),
    };
});
</script>

<template>
    <Reader :page="view.reader" data-report-record>
        <template #meta>
            <span class="font-mono">{{ label }}</span>
            <ReadReceipt target-key="report" :target-id="view.report.number" />
        </template>
        <RecordTabs :tab="view.tab" :tabs="TABS" label="Report" :source="label" :links="view.links" :addresses="tabAddresses">
            <template #text>
                <div class="flex flex-col gap-3">
                    <RichText :html="view.bodyHtml" />
                    <template v-if="view.isPublic">
                        <Notice>This report is shared publicly: a comment you leave here will be public.</Notice>
                    </template>
                    <template v-if="view.comments"><RecordComments v-bind="view.comments" /></template>
                </div>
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
        </RecordTabs>
    </Reader>
</template>
