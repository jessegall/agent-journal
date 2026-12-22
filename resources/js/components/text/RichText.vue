<script setup lang="ts">
/**
 * A text the journal's safe Markdown renderer turned into HTML on the server, such as a report's or a revision's text.
 * Its code blocks are coloured by the language they name.
 */
import { nextTick, onMounted, useTemplateRef, watch } from "vue";
import { colorCode } from "@shared/codeColors";

// ----------[ Setup ]----------

const props = defineProps<{
    html: string;
}>();

const text = useTemplateRef<HTMLElement>("text");

// ----------[ Lifecycle ]----------

function colorText(): void {
    if (text.value !== null) void colorCode(text.value);
}

onMounted(colorText);
watch(() => props.html, () => nextTick(colorText));
</script>

<template>
    <div ref="text" class="rich-text [overflow-wrap:anywhere]" v-html="html" />
</template>
