<script setup lang="ts">
import EmptyState from "@components/feedback/EmptyState.vue";
import Button from "@components/button/Button.vue";
import type { ListSearchData } from "@/generated/types/core";

/**
 * What a list shows when nothing matches the words searched for.
 */
defineProps<{ listSearch: ListSearchData }>();
const emit = defineEmits<{ search: [words: string] }>();
</script>

<template>
    <EmptyState :title="listSearch.noMatch" data-list-page-no-match>
        <Button size="small" @click="emit('search', '')">{{ listSearch.clearLabel }}</Button>
    </EmptyState>
</template>
