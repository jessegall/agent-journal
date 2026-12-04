<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { SetupsPage } from "@generated/types/setups";

/**
 * Settings › Setups: every setup the owner was offered, where each stands, and a menu on each row to continue, start
 * or restart it.
 */
defineProps<SetupsPage>();
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="false" data-setups />
</template>
