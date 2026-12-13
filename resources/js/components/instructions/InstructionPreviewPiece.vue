<script setup lang="ts">
import type { InstructionPreviewPieceData } from "@/generated/types/core";

/**
 * One piece of what an agent reads: its key, where it comes from and its size above its text.
 */

// ----------[ Setup ]----------

defineProps<{
    piece: InstructionPreviewPieceData;
}>();
</script>

<template>
    <li class="rounded-field border border-line" data-instruction-piece>
        <p class="flex gap-3 border-b border-line px-3 py-2 text-small">
            <span class="flex-1 font-mono text-text" v-text="piece.key" />
            <span class="text-text-3">{{ piece.source }}</span>
            <span class="text-text-3">{{ piece.size }}</span>
        </p>
        <pre class="max-h-64 overflow-auto px-3 py-2 text-small whitespace-pre-wrap text-text-2" v-text="piece.text" />
    </li>
</template>
