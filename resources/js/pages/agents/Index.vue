<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { AgentsPage } from "@shared/CoreTypes";
import AgentReader from "./partials/AgentReader.vue";

/**
 * Every agent that is not deleted and not a subagent, as the page object lays them out, and the one the address names
 * read beside them.
 */
defineProps<AgentsPage>();
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="Boolean(shown)" data-agents>
        <template v-if="shown" #reader><AgentReader :agent="shown" :tab="tab" /></template>
    </ListPageLayout>
</template>
