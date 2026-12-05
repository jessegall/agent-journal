<script setup lang="ts">
import { settleReport } from "@generated/routes/documents";
import type { ReportDetailsPage, ReportPageTargetData } from "@generated/types/documents";
import RecordDetails from "./RecordDetails.vue";

/**
 * A report's Details tab: what needs attention and how it was settled.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ target: ReportPageTargetData; details: ReportDetailsPage["details"] }>();
</script>

<template>
    <RecordDetails
        :label="`report ${target.report.number}`"
        editing="free"
        :attention="target.report.attention"
        :settlements="details.settlements"
        :settle-url="settleReport.url(target.report.number)"
        :revision="1"
    />
</template>
