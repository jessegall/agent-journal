<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { RemindersPage } from "@generated/types/reminders";

/**
 * The calling actor's reminders as their page object lays them out.
 */
defineProps<RemindersPage>();
</script>

<template>
    <ListPageLayout :layout="layout" data-reminders />
</template>
