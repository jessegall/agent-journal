<script setup lang="ts">
import ListPageLayout from "@library/ListPageLayout";
import { provideHostProp } from "@library/hostProp";
import { provideRecordQuery } from "@library/useRecordQuery";
import type { TasksPage } from "@generated/types/tasks";
import TaskReader from "./partials/TaskReader.vue";

/**
 * The tasks as their page object lays them out; a task opens in the reader beside the list, on its own address.
 */
defineProps<TasksPage>();

provideRecordQuery(["reader"]);
// The reader is what a form drawn in it changes, such as a task's waits: it reloads after one sends.
provideHostProp("reader");
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="Boolean(reader)" data-tasks>
        <template v-if="reader" #reader><TaskReader :key="reader.task.number" :view="reader" /></template>
    </ListPageLayout>
</template>
