<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";

/**
 * What a list shows when its search or its filter leaves nothing, with the button that takes that off.
 */

// ----------[ Types ]----------

export type ListNoMatch = { title: string; text?: string | null; clearLabel: string };

// ----------[ Setup ]----------

defineProps<{
    noMatch: ListNoMatch;
}>();

const emit = defineEmits<{
    clear: [];
}>();
</script>

<template>
    <EmptyState :title="noMatch.title" :text="noMatch.text" data-list-page-no-match>
        <SecondaryButton size="small" @click="emit('clear')">{{ noMatch.clearLabel }}</SecondaryButton>
    </EmptyState>
</template>
