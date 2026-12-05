<script setup lang="ts">
import CodeBlock from "@components/Text/CodeBlock.vue";
import Icon from "@components/icon/Icon.vue";
import { onBeforeUpdate, onMounted, onUpdated, useTemplateRef } from "vue";

/**
 * A terminal window inside other content: a bar naming the stream and the lines under it, opened at its newest lines.
 * It follows new lines unless it was scrolled up or the pointer is over it, keeps the lines in view when earlier lines
 * are added above them, and says when it is scrolled to its top. A flush terminal has square corners.
 */
withDefaults(defineProps<{ language: string; flush?: boolean }>(), { flush: false });
const emit = defineEmits<{ reachedTop: [] }>();

// Pixels from the bottom that still count as showing the newest line.
const BOTTOM_SLACK = 4;

const box = useTemplateRef<HTMLElement>("box");
let distanceFromBottom = 0;
let isScrolledUp = false;
let isPointerOver = false;
let isEarlierRequested = false;

function distanceOf(element: HTMLElement): number {
    return element.scrollHeight - element.scrollTop - element.clientHeight;
}

function showNewestLines(): void {
    if (box.value !== null) box.value.scrollTop = box.value.scrollHeight;
}

function keepDistanceFromBottom(): void {
    if (box.value === null) return;

    box.value.scrollTop = box.value.scrollHeight - box.value.clientHeight - distanceFromBottom;
}

function pointAt(isOver: boolean): void {
    isPointerOver = isOver;
}

function noticeScroll(): void {
    if (box.value === null) return;

    isScrolledUp = distanceOf(box.value) > BOTTOM_SLACK;

    if (box.value.scrollTop > 0) return;

    isEarlierRequested = true;
    emit("reachedTop");
}

/** New lines follow at the bottom; earlier lines added above leave the shown lines where they were. */
function locationLines(): void {
    if (!isScrolledUp && !isPointerOver) {
        showNewestLines();

        return;
    }

    if (isEarlierRequested) {
        isEarlierRequested = false;
        keepDistanceFromBottom();
    }
}

onMounted(showNewestLines);
onBeforeUpdate(() => {
    if (box.value !== null) distanceFromBottom = distanceOf(box.value);
});
onUpdated(locationLines);
</script>

<template>
    <div
        class="overflow-hidden bg-term text-term-text"
        :class="{ 'rounded-field': !flush }"
        data-terminal-block
        @pointerenter="pointAt(true)"
        @pointerleave="pointAt(false)"
    >
        <div class="flex items-center gap-2 border-b border-term-dim/30 px-3 py-1.5 text-small">
            <Icon name="term" :size="14" class="text-term-dim" />
            <span>Terminal</span>
            <span class="rounded-badge border border-term-dim/40 px-1.5 font-mono text-badge text-term-dim">
                {{ language }}
            </span>
            <div class="ml-auto flex items-center gap-2"><slot name="actions" /></div>
        </div>
        <div ref="box" class="max-h-28 overflow-y-auto" data-terminal-lines @scroll="noticeScroll">
            <slot name="before" />
            <CodeBlock wrap class="p-3 text-term-out"><slot /></CodeBlock>
        </div>
    </div>
</template>
