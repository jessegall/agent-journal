<script setup lang="ts">
import { computed } from "vue";
import CodeBlock from "@components/reader/CodeBlock.vue";
import FlowDiagram from "@components/reading/FlowDiagram.vue";
import { diagramIn } from "@components/reading/flowDiagram";
import RichText from "@components/text/RichText.vue";
import type { TextBlockData } from "@/generated/types/core";

/**
 * A text drawn from Markdown in blocks: its HTML, its diagrams, and each other code block with its menu. The last block of
 * a text that still grows stays a code until it is written.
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
        const diagram = block.code && isWritten ? diagramIn(block.code.language, block.code.code) : null;

        return { ...block, diagram };
    }),
);
</script>

<template>
    <template v-for="(block, index) in shown" :key="block.code?.key ?? index">
        <template v-if="block.diagram">
            <FlowDiagram :diagram="block.diagram" class="mt-9 mb-3" />
        </template>
        <template v-else-if="block.code">
            <CodeBlock :block="block.code" />
        </template>
        <template v-else-if="block.html">
            <RichText class="text-body" :html="block.html" />
        </template>
    </template>
</template>
