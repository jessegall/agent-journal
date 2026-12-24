<script setup lang="ts">
import { nextTick, useTemplateRef, watch } from "vue";
import { useShownPaths } from "@shared/shownPath";

/**
 * What a command printed, as plain text: it follows the newest line while you are at the bottom and stays where you
 * scrolled to otherwise; a line says so while nothing was printed.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    text: string | null;
    emptyText: string;
}>();

const BOTTOM_SLACK = 8;

// ----------[ State ]----------

const box = useTemplateRef<HTMLElement>("box");

// ----------[ Composables ]----------

const { shown } = useShownPaths();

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
    <template v-if="text">
        <pre
            ref="box"
            class="max-h-48 overflow-y-auto px-3 pb-1 break-words whitespace-pre-wrap"
            data-command-output
            v-text="shown(text)"
        />
    </template>
    <template v-else>
        <p class="px-3 pb-1 text-small whitespace-pre-line text-text-3" data-command-output-empty v-text="emptyText" />
    </template>
</template>
