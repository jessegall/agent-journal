<script setup lang="ts">
import CardParagraph from "@components/display/CardParagraph.vue";
import type { NoteCardData } from "@generated/types/notes";

/**
 * What stands under a note's title on its card: the start of its text.
 */

// ----------[ Setup ]----------

defineProps<{
    card: NoteCardData;
}>();
</script>

<template>
    <CardParagraph :text="card.start" data-note-card-start />
</template>
