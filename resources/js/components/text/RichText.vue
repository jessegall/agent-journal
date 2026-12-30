<script setup lang="ts">
import { nextTick, onMounted, useTemplateRef, watch } from "vue";
import FlowDiagram from "@components/reading/FlowDiagram.vue";
import { useDiagrams } from "./useDiagrams";
import { colorCode } from "@shared/codeColors";

/**
 * A text the journal's safe Markdown renderer turned into HTML on the server, such as a report's or a revision's text.
 * Its code blocks are coloured by the language they name, in the colour scheme chosen for all code, and its diagrams are
 * drawn.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    html: string;
}>();

// ----------[ State ]----------

const text = useTemplateRef<HTMLElement>("text");

// ----------[ Composables ]----------

const diagrams = useDiagrams(
    () => text.value,
    () => props.html,
);

// ----------[ Lifecycle ]----------

onMounted(colorBlocks);
watch(
    () => props.html,
    () => nextTick(colorBlocksAgain),
);

// ----------[ Methods ]----------

function colorBlocks(): void {
    if (text.value !== null) void colorCode(text.value);
}

function colorBlocksAgain(): void {
    text.value?.querySelectorAll("code[data-colored]").forEach((code) => code.removeAttribute("data-colored"));
    colorBlocks();
}
</script>

<template>
    <div class="relative">
        <div ref="text" class="rich-text [overflow-wrap:anywhere]" v-html="html" />
        <template v-for="({ place, diagram }, index) in diagrams" :key="index">
            <Teleport :to="place"><FlowDiagram :diagram="diagram" /></Teleport>
        </template>
    </div>
</template>
