<script setup lang="ts">
import type { DocumentCardData } from "@generated/types/documents";

/**
 * What stands under a document's title on its card: its first lines.
 */

// ----------[ Setup ]----------

defineProps<{
    card: DocumentCardData;
}>();
</script>

<template>
    <template v-if="card.start">
        <p class="px-3 pt-0.5 pb-3 text-body wrap-anywhere text-text-2" data-document-card-start v-text="card.start" />
    </template>
</template>
