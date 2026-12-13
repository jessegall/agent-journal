<script setup lang="ts">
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
    <p class="text-small text-text-2" data-memory-card-text v-text="card.text" />
</template>
