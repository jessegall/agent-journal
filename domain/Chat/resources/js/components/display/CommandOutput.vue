<script setup lang="ts">
import { nextTick, useTemplateRef, watch } from "vue";

/**
 * What a command printed, as plain text: it follows the newest line while you are at the bottom and stays where you
 * scrolled to otherwise; a line says so while nothing was printed. In a dialog it may grow taller and lines up with the
 * dialog's 16-pixel edge.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    text: string | null;
    emptyText: string;
    dialog?: boolean;
}>();

const BOTTOM_SLACK = 8;

// ----------[ State ]----------

const box = useTemplateRef<HTMLElement>("box");

// ----------[ Watchers ]----------

watch(() => props.text, followNewest);

// ----------[ Methods ]----------

function followNewest(): void {
    const element = box.value;
    const wasAtBottom = element
        ? element.scrollHeight - element.scrollTop - element.clientHeight <= BOTTOM_SLACK
        : true;

    if (wasAtBottom) void nextTick(scrollToBottom);
}

function scrollToBottom(): void {
    if (box.value) box.value.scrollTop = box.value.scrollHeight;
}
</script>

<template>
    <pre
        v-if="text"
        ref="box"
        class="overflow-y-auto pb-1 break-words whitespace-pre-wrap text-term-out"
        :class="dialog ? 'max-h-[236px] px-4' : 'max-h-48 px-3'"
        data-command-output
        v-text="text"
    />
    <p
        v-else
        class="pb-1 text-small text-text-3"
        :class="dialog ? 'px-4' : 'px-3'"
        data-command-output-empty
        v-text="emptyText"
    />
</template>
