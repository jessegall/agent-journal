<script setup lang="ts">
import NoteBox from "@components/feedback/NoteBox.vue";
import InstructionPreviewPiece from "@components/instructions/InstructionPreviewPiece.vue";
import type { InstructionPreviewData } from "@/generated/types/core";

/**
 * Exactly what one agent reads, in reading order: whose access it is shown with, the whole size, which pieces to
 * shorten when the program reads less, and each piece with its source and size.
 */

// ----------[ Setup ]----------

defineProps<{
    preview: InstructionPreviewData;
}>();
</script>

<template>
    <div class="space-y-3" data-instruction-preview>
        <p class="text-small text-text-3">
            {{ preview.access }}
            {{ preview.size }}
        </p>
        <template v-if="preview.tooLongNote">
            <NoteBox tone="danger">{{ preview.tooLongNote }}</NoteBox>
        </template>
        <template v-for="note in preview.notes" :key="note">
            <NoteBox data-preview-note>{{ note }}</NoteBox>
        </template>
        <ol class="space-y-3">
            <template v-for="piece in preview.pieces" :key="piece.key">
                <InstructionPreviewPiece :piece="piece" />
            </template>
        </ol>
    </div>
</template>
