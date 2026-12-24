<script setup lang="ts">
import HighlightedText from "@components/text/HighlightedText.vue";
import { useSearchedWords } from "@/composables/searchedWords";

/**
 * One setting in a SettingGroup: its title with its hint, and its control at the end of the line. A changed setting gets
 * a dot in the line's left margin. The words searched for are marked in the title and hint.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    changeLabel?: string;
    hint?: string;
    start?: boolean;
}>();

// ----------[ Composables ]----------

const markedWords = useSearchedWords();
</script>

<template>
    <div
        class="group/setting relative flex min-h-8.5 justify-between gap-4 border-b border-line px-2 py-2"
        :class="start ? 'items-start' : 'items-center'"
    >
        <template v-if="changeLabel">
            <span class="absolute top-4 -left-1 size-1.5 rounded-full bg-brand" data-setting-changed>
                <span class="sr-only">{{ changeLabel }}</span>
            </span>
        </template>
        <div class="flex min-w-0 flex-col gap-0.75 pt-px">
            <p class="text-field text-text"><HighlightedText :text="title" :words="markedWords" /></p>
            <template v-if="hint">
                <p class="max-w-105 text-small text-text-3"><HighlightedText :text="hint" :words="markedWords" /></p>
            </template>
        </div>
        <div class="flex shrink-0 items-center justify-end text-right"><slot /></div>
    </div>
</template>
