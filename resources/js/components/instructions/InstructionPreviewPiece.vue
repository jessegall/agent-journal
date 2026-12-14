<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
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
    <li class="rounded-field border border-line" data-instruction-piece>
        <p class="flex items-center gap-3 border-b border-line px-3 py-2 text-small">
            <span class="flex-1 text-text" :class="{ 'font-mono': piece.isProjectFile }" v-text="piece.label" />
            <span class="text-text-3">{{ piece.source }}</span>
            <span class="text-text-3">{{ piece.size }}</span>
            <template v-if="piece.action">
                <PageActionButton :action="piece.action" />
            </template>
        </p>
        <pre class="max-h-64 overflow-auto px-3 py-2 text-small whitespace-pre-wrap text-text-2" v-text="piece.text" />
    </li>
</template>
