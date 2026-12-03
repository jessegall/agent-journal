<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { SequenceRunsPage } from "@generated/types/sequences";
import RunReader from "./partials/RunReader.vue";

/**
 * The sequence runs as their page object lays them out, beside the run asked for.
 */
defineProps<SequenceRunsPage>();
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="Boolean(run)" data-runs>
        <template v-if="run" #reader><RunReader :run="run" /></template>
    </ListPageLayout>
</template>
