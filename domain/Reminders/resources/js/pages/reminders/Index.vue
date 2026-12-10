<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { RemindersPage } from "@generated/types/reminders";

/**
 * The calling actor's reminders as their page object lays them out.
 */
defineProps<RemindersPage>();
</script>

<template>
    <ListPageLayout :results="results" :frame="frame" :filters="filters" :selected-key="selectedKey" data-reminders />
</template>
