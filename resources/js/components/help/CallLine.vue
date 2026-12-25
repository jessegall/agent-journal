<script setup lang="ts">
import type { CallLine } from "@components/help/toolCall";

/**
 * A line of the example call of a tool. What only says what to fill in is grey.
 */

// ----------[ Setup ]----------

defineProps<{
    line: CallLine;
}>();

const TONES = {
    punctuation: "",
    key: "text-tone-commit",
    value: "text-tone-good",
    literal: "text-tone-warn",
    words: "text-text-3",
};
</script>

<template>
    <div class="call-line" :style="{ '--depth': line.depth }">
        <template v-for="(piece, position) in line.pieces" :key="position">
            <span :class="TONES[piece.tone]">{{ piece.text }}</span>
        </template>
    </div>
</template>
