<script setup lang="ts">
import ContentsLink from "@components/reading/ContentsLink.vue";
import { isPageAt } from "@components/reading/contents";
import { useReadingPage } from "@/composables/readingPage";
import type { ReadingLinkData } from "@/generated/types/core";

/**
 * The pages of an open chapter of the contents, along a line.
 */

// ----------[ Setup ]----------

defineProps<{
    pages: ReadingLinkData[];
    currentPath: string;
    hasNames: boolean;
}>();

// ----------[ Composables ]----------

const reading = useReadingPage();

// ----------[ Methods ]----------

function isGone(page: ReadingLinkData): boolean {
    const path = reading?.gonePath.value;

    return path ? isPageAt(page.href, path) : false;
}
</script>

<template>
    <ul class="m-0 mt-0.5 mb-2 ml-[11px] flex list-none flex-col gap-px border-l border-line pl-2">
        <template v-for="page in pages" :key="page.href">
            <li>
                <ContentsLink
                    :label="page.label"
                    :href="page.href"
                    :is-current="isPageAt(page.href, currentPath)"
                    :is-name="hasNames"
                    :is-gone="isGone(page)"
                    :mark="page.mark"
                />
            </li>
        </template>
    </ul>
</template>
