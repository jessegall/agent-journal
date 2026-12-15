<script setup lang="ts">
import TextPiece from "@components/display/TextPiece.vue";
import type { InstructionPreviewPieceData } from "@/generated/types/core";

/**
 * One piece of what an agent reads: its name, where it comes from, its size and its action, such as Edit, above its text.
 */

// ----------[ Setup ]----------

defineProps<{
    piece: InstructionPreviewPieceData;
}>();
</script>

<template>
    <TextPiece
        :label="piece.label"
        :notes="[piece.source, piece.size]"
        :text="piece.text"
        :is-mono="piece.isProjectFile"
        data-instruction-piece
    />
</template>
