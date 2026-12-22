<script setup lang="ts">
/**
 * A text the journal's safe Markdown renderer turned into HTML on the server, such as a report's or a revision's text.
 * Its code blocks are coloured by the language they name, in the colour scheme chosen for all code.
 */
import { useTemplateRef } from "vue";
import CodeText from "./CodeText.vue";
import { useCodeColoring } from "@shared/useCodeColors";

// ----------[ Setup ]----------

const props = defineProps<{
    html: string;
}>();

const text = useTemplateRef<HTMLElement>("text");

// ----------[ Composables ]----------

useCodeColoring(
    () => text.value,
    () => props.html,
);
</script>

<template>
    <CodeText>
        <div ref="text" class="rich-text [overflow-wrap:anywhere]" v-html="html" />
    </CodeText>
</template>
