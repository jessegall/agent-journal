<script setup lang="ts">
import CodeBlock from "@components/reader/CodeBlock.vue";
import RichText from "@components/text/RichText.vue";
import type { TextBlockData } from "@/generated/types/core";

/**
 * A text drawn from Markdown in blocks: its HTML, and each code block with its menu.
 */

// ----------[ Setup ]----------

defineProps<{
    blocks: TextBlockData[];
}>();
</script>

<template>
    <template v-for="(block, index) in blocks" :key="block.code?.key ?? index">
        <template v-if="block.code">
            <CodeBlock :block="block.code" />
        </template>
        <template v-else-if="block.html">
            <RichText class="text-body" :html="block.html" />
        </template>
    </template>
</template>
