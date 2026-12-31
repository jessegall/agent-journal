<script setup lang="ts">
import { computed } from "vue";
import CodeBlock from "@components/reader/CodeBlock.vue";
import type { TextBlockData } from "@generated/types/core";
import type { WrittenCode } from "../../writtenBlocks";

/**
 * A code block a writer typed, drawn as an agent's code block is. While the message is on its way, it has no menu
 * of its own.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    written: WrittenCode;
    blocks?: TextBlockData[];
}>();

// ----------[ Computed ]----------

const block = computed(() => {
    const drawn = props.blocks?.find(({ code }) => code?.code === `${props.written.code}\n`)?.code;
    const menu = { key: "written", subject: "written", groups: [], forms: [] };

    return drawn ?? { key: "written", ...props.written, menu };
});
</script>

<template>
    <CodeBlock :block="block" />
</template>
