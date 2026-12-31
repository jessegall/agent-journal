<script setup lang="ts">
import { computed } from "vue";
import CodeBlock from "@components/reader/CodeBlock.vue";
import { drawnCodeOf } from "@components/reading/drawnCode";
import RichText from "@components/text/RichText.vue";
import type { TextBlockData } from "@/generated/types/core";

/**
 * A text drawn from Markdown in blocks: its HTML, its charts and diagrams, and each other code block with its menu. The last
 * block of a text that still grows is not written yet: a chart shows its frame, and a diagram stays a code.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    blocks: TextBlockData[];
    isGrowing?: boolean;
}>();

// ----------[ Computed ]----------

const shown = computed(() =>
    props.blocks.map((block, index) => {
        const isWritten = !props.isGrowing || index < props.blocks.length - 1;
        const drawn = block.code ? drawnCodeOf(block.code.language, block.code.code, !isWritten) : null;

        return { ...block, drawn };
    }),
);
</script>

<template>
    <template v-for="(block, index) in shown" :key="block.code?.key ?? index">
        <template v-if="block.drawn">
            <component :is="block.drawn.is" v-bind="block.drawn.props" class="mt-9 mb-3" />
        </template>
        <template v-else-if="block.code">
            <CodeBlock :block="block.code" />
        </template>
        <template v-else-if="block.html">
            <RichText class="text-body" :html="block.html" />
        </template>
    </template>
</template>
