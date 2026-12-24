<script setup lang="ts">
import { computed } from "vue";
import ContentsLink from "@components/reading/ContentsLink.vue";
import FoldRegion from "@components/layout/FoldRegion.vue";
import { isInChapter, isPageAt } from "@components/reading/contents";
import type { ReadingChapterData } from "@/generated/types/core";

/**
 * A chapter of the contents with its pages under it, along a line; a chapter that is a page itself is one line.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    chapter: ReadingChapterData;
    currentPath: string;
    isOpen: boolean;
    hasNames: boolean;
    isEmpty?: boolean;
}>();

const emit = defineEmits<{
    toggle: [];
}>();

// ----------[ Computed ]----------

const isFolding = computed(() => props.chapter.href === null);
const isCurrentChapter = computed(() => isInChapter(props.chapter, props.currentPath));

const fold = computed(() => {
    if (!isFolding.value) return undefined;

    return props.isOpen ? "open" : "closed";
});

const isCurrentPage = computed(() => isPageAt(props.chapter.href, props.currentPath));

const hasPages = computed(() => props.chapter.pages.length > 0);
const count = computed(() => (fold.value === "open" ? undefined : props.chapter.count));

// ----------[ Methods ]----------

function press(): void {
    if (isFolding.value) emit("toggle");
}
</script>

<template>
    <li data-contents-chapter>
        <ContentsLink
            :label="chapter.label"
            :href="chapter.href"
            :count="count"
            :fold="fold"
            :is-current="isCurrentPage"
            :is-strong="isCurrentChapter"
            :is-quiet="isEmpty"
            @click="press"
        />
        <template v-if="hasPages">
            <FoldRegion :is-open="isOpen">
                <ul class="m-0 mt-0.5 mb-2 ml-[11px] flex list-none flex-col gap-px border-l border-line pl-2">
                    <template v-for="page in chapter.pages" :key="page.href">
                        <li>
                            <ContentsLink
                                :label="page.label"
                                :href="page.href"
                                :is-current="isPageAt(page.href, currentPath)"
                                :is-name="hasNames"
                            />
                        </li>
                    </template>
                </ul>
            </FoldRegion>
        </template>
    </li>
</template>
