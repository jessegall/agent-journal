<script setup lang="ts">
/**
 * A line across the whole chat with its words in the middle, where the chat was compacted.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();
</script>

<template>
    <div class="flex items-center gap-3 text-meta text-text-4" data-chat-boundary>
        <span class="h-px flex-1 bg-line" aria-hidden="true"></span>
        <span class="flex-none">{{ text }}</span>
        <span class="h-px flex-1 bg-line" aria-hidden="true"></span>
    </div>
</template>
