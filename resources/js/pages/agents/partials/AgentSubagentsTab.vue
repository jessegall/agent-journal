<script setup lang="ts">
import ListPageItem from "@components/list/ListPageItem.vue";
import type { ListPageItemData } from "@/generated/types/core";

/**
 * An agent's Subagents tab: the subagents it started, each a row that opens its own page.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ subagentItems: ListPageItemData[] }>();
</script>

<template>
    <template v-if="subagentItems.length === 0">
        <p class="px-1 py-3 text-small text-text-3">It has started no subagents.</p>
    </template>
    <template v-for="subagent in subagentItems" :key="subagent.key">
        <ListPageItem :item="subagent" :selected="false" />
    </template>
</template>
