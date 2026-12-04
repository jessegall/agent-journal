<script setup lang="ts">
import CodeBlock from "@components/Text/CodeBlock.vue";
import Icon from "@components/icon/Icon.vue";
import { onBeforeUpdate, onMounted, onUpdated, useTemplateRef } from "vue";

/**
 * A terminal window inside other content: a bar naming the stream and the lines under it, opened at its newest lines.
 * It says when it is scrolled to its top, keeps the lines in view when lines are added above them, and follows the
 * newest lines while it shows them. A flush terminal has square corners, to reach the edges of the card it sits in.
 */
withDefaults(defineProps<{ language: string; flush?: boolean }>(), { flush: false });
const emit = defineEmits<{ reachedTop: [] }>();

const box = useTemplateRef<HTMLElement>("box");
let distanceFromBottom = 0;

function distanceOf(element: HTMLElement): number {
    return element.scrollHeight - element.scrollTop - element.clientHeight;
}

function keepDistanceFromBottom(): void {
    if (box.value === null) return;

    box.value.scrollTop = box.value.scrollHeight - box.value.clientHeight - distanceFromBottom;
}

function noticeTop(): void {
    if (box.value !== null && box.value.scrollTop <= 0) emit("reachedTop");
}

onMounted(keepDistanceFromBottom);
onBeforeUpdate(() => {
    if (box.value !== null) distanceFromBottom = distanceOf(box.value);
});
onUpdated(keepDistanceFromBottom);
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
        <div ref="box" class="max-h-28 overflow-y-auto" data-terminal-lines @scroll="noticeTop">
            <slot name="before" />
            <CodeBlock wrap class="p-3 text-term-out"><slot /></CodeBlock>
        </div>
    </div>
</template>
