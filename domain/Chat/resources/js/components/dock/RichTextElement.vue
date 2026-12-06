<script setup lang="ts">
import type { RichTextNode } from "@generated/types/chat";
import RichText from "@components/Text/RichText.vue";

/**
 * A longer text, such as the skill a mark names, scrolling within its height.
 */
defineProps<{ node: RichTextNode }>();
</script>

<template>
    <div class="max-h-80 overflow-y-auto text-small" data-rich-text-element>
        <RichText :html="node.html" />
    </div>
</template>
