<script setup lang="ts">
import EmptyState from "@components/feedback/EmptyState.vue";
import GhostButton from "@components/button/GhostButton.vue";
import type { ListSearchData } from "@/generated/types/core";

/**
 * What a list shows when nothing matches the words searched for.
 */

// ----------[ Setup ]----------

defineProps<{
    listSearch: ListSearchData;
}>();

const emit = defineEmits<{
    search: [words: string];
}>();
</script>

<template>
    <EmptyState :title="listSearch.noMatch" data-list-page-no-match>
        <GhostButton size="small" @click="emit('search', '')">{{ listSearch.clearLabel }}</GhostButton>
    </EmptyState>
</template>
