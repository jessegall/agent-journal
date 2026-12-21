<script setup lang="ts">
import CardParagraph from "@components/display/CardParagraph.vue";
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
        <CardParagraph :text="card.start" data-document-card-start />
    </template>
</template>
