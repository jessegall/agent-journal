<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import HighlightedText from "@components/text/HighlightedText.vue";
import { excerptAround, firstSentenceOf } from "@shared/wordStart";
import type { HelpToolLineData } from "@/generated/types/core";

/**
 * A tool in a list: its name and the first sentence of what it does, or the piece around the words somebody looks for.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        tool: HelpToolLineData;
        words?: string;
        isNarrow?: boolean;
    }>(),
    {
        words: "",
        isNarrow: false,
    },
);

// ----------[ Computed ]----------

const about = computed(() => {
    const { description } = props.tool;

    return props.words.trim() === "" ? firstSentenceOf(description) : excerptAround(description, props.words);
});
</script>

<template>
    <Link
        :href="tool.href"
        preserve-state
        class="grid min-h-9.5 items-center gap-x-5 border-b border-line text-body hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus max-[760px]:min-h-15 max-[760px]:grid-cols-[minmax(0,1fr)_auto] max-[760px]:py-2.5"
        :class="isNarrow ? 'grid-cols-[minmax(128px,max-content)_minmax(0,1fr)_auto]' : 'grid-cols-[260px_minmax(0,1fr)_auto]'"
        data-tool-line
    >
        <span class="min-w-0 truncate font-mono text-text">
            <HighlightedText :text="tool.name" :words="words" place="word-start" />
        </span>
        <span class="min-w-0 truncate text-text-3 max-[760px]:col-start-1 max-[760px]:row-start-2">
            <HighlightedText :text="about" :words="words" place="word-start" />
        </span>
        <Icon
            name="chevron"
            :size="12"
            class="text-text-3 max-[760px]:col-start-2 max-[760px]:row-span-2 max-[760px]:row-start-1"
        />
    </Link>
</template>
