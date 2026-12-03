<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import { provideHostProp } from "@shared/hostProp";
import { provideRecordQuery } from "@shared/useRecordQuery";
import type { DocumentsPage } from "@generated/types/documents";
import DocumentRecord from "./partials/DocumentRecord.vue";
import ReportRecord from "./partials/ReportRecord.vue";

/**
 * The documents and reports as their page object lays them out; a record opens beside the list at its own address,
 * with all its tabs.
 */
defineProps<DocumentsPage>();

provideRecordQuery(["record"]);
// The record is what a form or a comment drawn in it changes or reads: it reloads after one sends.
provideHostProp("record");
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="Boolean(record)" data-library>
        <template v-if="record && 'document' in record" #reader>
            <DocumentRecord :key="record.document.number" :view="record" />
        </template>
        <template v-else-if="record && 'report' in record" #reader>
            <ReportRecord :key="record.report.number" :view="record" />
        </template>
    </ListPageLayout>
</template>
