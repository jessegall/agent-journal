<script setup lang="ts">
import ListPageRow from "@components/list/ListPageRow.vue";
import type { ListPageRowData } from "@/generated/types/core";

/**
 * An agent's Subagents tab: the subagents it started, each a row that opens its own page.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ subagents: ListPageRowData[] }>();
</script>

<template>
    <template v-if="subagents.length === 0">
        <p class="px-1 py-3 text-small text-text-3">It has started no subagents.</p>
    </template>
    <template v-for="subagent in subagents" :key="subagent.key">
        <ListPageRow :item="subagent" :selected="false" />
    </template>
</template>
