<script setup lang="ts">
import { computed, ref, watch } from "vue";
import ContentsChapter from "@components/reading/ContentsChapter.vue";
import ContentsLink from "@components/reading/ContentsLink.vue";
import { countedAs, isInChapter } from "@components/reading/contents";
import type { ReadingChapterData, ReadingContentsData } from "@/generated/types/core";

/**
 * The contents of a whole: its parts, then the chapters of the open part. The chapter of the page that is read is open,
 * and any other opens and folds with a press.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    contents: ReadingContentsData;
    currentPath: string;
    label: string;
    counts?: Record<string, number> | null;
}>();

// ----------[ State ]----------

const openChapters = ref<string[]>(chaptersOpenAtFirst());

// ----------[ Computed ]----------

const shownContents = computed(() => (props.counts ? countedAs(props.contents, props.counts) : props.contents));

// ----------[ Watchers ]----------

watch(() => [props.currentPath, props.contents.chapters], openCurrent);

// ----------[ Methods ]----------

function chaptersOpenAtFirst(): string[] {
    return props.contents.chapters
        .filter((chapter) => chapter.isOpen || isInChapter(chapter, props.currentPath))
        .map(({ label }) => label);
}

function openCurrent(): void {
    openChapters.value = [...new Set([...openChapters.value, ...chaptersOpenAtFirst()])];
}

function toggle({ label }: ReadingChapterData): void {
    openChapters.value = openChapters.value.includes(label)
        ? openChapters.value.filter((other) => other !== label)
        : [...openChapters.value, label];
}
</script>

<template>
    <nav :aria-label="label" class="flex flex-col" data-contents-list>
        <template v-if="contents.sections.length > 0">
            <ul class="m-0 mb-2.5 flex list-none flex-col gap-px border-b border-line pb-2.5">
                <template v-for="section in contents.sections" :key="section.href">
                    <li>
                        <ContentsLink
                            :label="section.label"
                            :href="section.href"
                            :icon="section.icon"
                            :is-strong="section.isCurrent"
                            is-quiet
                        />
                    </li>
                </template>
            </ul>
        </template>
        <template v-if="contents.overview">
            <ContentsLink
                :label="contents.overview.label"
                :href="contents.overview.href"
                :count="shownContents.overview?.count"
                :is-current="isInChapter(contents.overview, currentPath)"
            />
        </template>
        <template v-if="contents.chaptersLabel">
            <p class="m-0 px-2 pt-4 pb-2 text-small text-text-3">{{ contents.chaptersLabel }}</p>
        </template>
        <ul class="m-0 flex list-none flex-col gap-px">
            <template v-for="chapter in shownContents.chapters" :key="chapter.label">
                <ContentsChapter
                    :chapter="chapter"
                    :current-path="currentPath"
                    :is-open="openChapters.includes(chapter.label)"
                    :has-names="contents.hasNames"
                    :is-empty="Boolean(counts) && chapter.count === null"
                    @toggle="toggle(chapter)"
                />
            </template>
        </ul>
    </nav>
</template>
