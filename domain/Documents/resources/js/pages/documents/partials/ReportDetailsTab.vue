<script setup lang="ts">
import { settleReport } from "@generated/routes/documents";
import type { RecordHeaderData, ReportDetailsPage } from "@generated/types/documents";
import RecordDetails from "./RecordDetails.vue";

/**
 * A report's Details tab: what needs attention and how it was settled.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ record: RecordHeaderData; details: ReportDetailsPage["details"] }>();
</script>

<template>
    <RecordDetails
        :label="`report ${record.number}`"
        editing="free"
        :attention="record.attention"
        :settlements="details.settlements"
        :settle-url="settleReport.url(record.number)"
        :revision="1"
    />
</template>
