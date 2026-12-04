<script setup lang="ts">
import CodeBlock from "@components/Text/CodeBlock.vue";
import Icon from "@components/icon/Icon.vue";

/**
 * A terminal window inside other content: a bar naming the stream and the lines under it. A flush terminal has square
 * corners, to reach the edges of the card it sits in.
 */
withDefaults(defineProps<{ language: string; flush?: boolean }>(), { flush: false });
</script>

<template>
    <div class="overflow-hidden bg-term text-term-text" :class="{ 'rounded-field': !flush }" data-terminal-block>
        <div class="flex items-center gap-2 border-b border-term-dim/30 px-3 py-1.5 text-small">
            <Icon name="term" :size="14" class="text-term-dim" />
            <span>Terminal</span>
            <span class="rounded-badge border border-term-dim/40 px-1.5 font-mono text-badge text-term-dim">
                {{ language }}
            </span>
            <div class="ml-auto flex items-center gap-2"><slot name="actions" /></div>
        </div>
        <CodeBlock wrap class="max-h-28 overflow-y-auto p-3 text-term-out"><slot /></CodeBlock>
    </div>
</template>
