<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import HighlightedText from "@components/text/HighlightedText.vue";
import type { ReadingHitData } from "@/generated/types/core";

/**
 * One place a search found: its heading, the text around the words with those marked, and the page it stands on.
 */

// ----------[ Setup ]----------

defineProps<{
    hit: ReadingHitData;
    words: string;
    isActive: boolean;
}>();
</script>

<template>
    <Link
        :href="hit.href"
        preserve-state
        role="option"
        :aria-selected="isActive"
        class="-mx-2.5 flex min-h-9 items-center gap-3 rounded-field px-2.5 py-2 max-[760px]:min-h-15 hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-selected:bg-hover"
        data-search-hit
    >
        <span class="min-w-0 flex-1">
            <span
                class="block truncate leading-5 text-text max-[760px]:text-[15px]"
                :class="hit.isName ? 'font-mono text-body' : 'text-card font-medium'"
            >
                <HighlightedText :text="hit.title" :words="words" match="word-start" />
            </span>
            <template v-if="hit.excerpt">
                <span class="mt-px block truncate text-body leading-5 text-text-3">
                    <HighlightedText :text="hit.excerpt" :words="words" match="word-start" />
                </span>
            </template>
        </span>
        <template v-if="hit.owner">
            <span class="max-w-60 flex-none truncate text-small text-text-3 max-[760px]:hidden">{{ hit.owner }}</span>
        </template>
        <Icon name="chevron" :size="12" class="flex-none text-text-3" />
    </Link>
</template>
