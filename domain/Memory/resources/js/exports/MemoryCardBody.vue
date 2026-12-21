<script setup lang="ts">
import CardParagraph from "@components/display/CardParagraph.vue";
import type { MemoryCardData } from "@generated/types/memory";

/**
 * What stands under a memory's title on its card: its whole text.
 */

// ----------[ Setup ]----------

defineProps<{
    card: MemoryCardData;
}>();
</script>

<template>
    <CardParagraph :text="card.text" class="whitespace-pre-wrap" data-memory-card-text />
</template>
