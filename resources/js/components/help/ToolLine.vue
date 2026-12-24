<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import HighlightedText from "@components/text/HighlightedText.vue";
import { excerptAround } from "@shared/wordStart";
import type { HelpToolLineData } from "@/generated/types/core";

/**
 * A tool in a list: its name and what it does, from a little before the words somebody looks for.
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

const excerpt = computed(() => excerptAround(props.tool.description, props.words));
</script>

<template>
    <Link
        :href="tool.href"
        preserve-state
        class="grid min-h-9.5 items-center gap-x-5 border-b border-line text-body hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus max-[760px]:min-h-15 max-[760px]:grid-cols-[minmax(0,1fr)_auto] max-[760px]:py-2.5"
        :class="isNarrow ? 'grid-cols-[128px_minmax(0,1fr)_auto]' : 'grid-cols-[260px_minmax(0,1fr)_auto]'"
        data-tool-line
    >
        <span class="min-w-0 truncate font-mono text-text">
            <HighlightedText :text="tool.name" :words="words" place="word-start" />
        </span>
        <span class="min-w-0 truncate text-text-3 max-[760px]:col-start-1 max-[760px]:row-start-2">
            <HighlightedText :text="excerpt" :words="words" place="word-start" />
        </span>
        <Icon
            name="chevron"
            :size="12"
            class="mr-0.5 text-text-3 max-[760px]:col-start-2 max-[760px]:row-span-2 max-[760px]:row-start-1"
        />
    </Link>
</template>
