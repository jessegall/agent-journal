<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import PageOutline from "@components/reading/PageOutline.vue";
import PageSteps from "@components/reading/PageSteps.vue";
import ReadingBlock from "@components/reading/ReadingBlock.vue";
import RelatedLinks from "@components/reading/RelatedLinks.vue";
import type { ReadingArticleData } from "@/generated/types/core";

/**
 * The page that is read: its title and the line that sums it up, its text, what belongs to it and the pages around it,
 * with its headings beside it where there is room. While it is not written yet, the headings without words are faint,
 * and a cursor stands where somebody writes. A page can put its own parts under the title, over the text, in its place
 * and above the headings.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    article: ReadingArticleData;
    progress?: "planned" | "writing" | "written";
    newBlocks?: number[];
    hidesOutline?: boolean;
}>();

defineSlots<{
    actions?(): unknown;
    text?(): unknown;
    "over-text"?(props: { element: HTMLElement | null }): unknown;
    aside?(): unknown;
}>();

// ----------[ State ]----------

const text = useTemplateRef<HTMLElement>("text");

// ----------[ Computed ]----------

const hasSteps = computed(() => props.article.previous !== null || props.article.next !== null);
const hasOutline = computed(
    () => props.article.outline.length > 1 && props.progress !== "planned" && !props.hidesOutline,
);
const hasFooter = computed(() => hasSteps.value || props.article.related.length > 0);

// ----------[ Methods ]----------

/** Whether a new piece of the text starts at the block. */
function isNewPart(index: number): boolean {
    return Boolean(props.newBlocks?.includes(index)) && !props.newBlocks?.includes(index - 1);
}
</script>

<template>
    <div class="reading-columns" data-reading-article>
        <article class="min-w-0">
            <template v-if="article.chapter">
                <p class="m-0 mb-2.5 text-body leading-5 font-medium text-text-2 max-[760px]:hidden">
                    {{ article.chapter }}
                </p>
            </template>
            <h1 class="reading-title">{{ article.title }}</h1>
            <div class="relative">
                <div ref="text">
                    <template v-if="article.summary && !$slots.text">
                        <p class="reading-summary" v-html="article.summary" />
                    </template>
                    <slot name="actions" />
                    <div
                        class="reading-text"
                        :class="{
                            'is-unfinished': progress !== undefined && progress !== 'written',
                            'mt-4!': $slots.text,
                        }"
                        :data-progress="progress"
                    >
                        <slot name="text">
                            <template v-for="(block, index) in article.blocks" :key="index">
                                <ReadingBlock
                                    :block="block"
                                    :class="{ 'new-block': newBlocks?.includes(index) }"
                                    :data-new-part="isNewPart(index) || undefined"
                                />
                            </template>
                        </slot>
                    </div>
                </div>
                <slot name="over-text" :element="text" />
            </div>
            <template v-if="hasFooter">
                <footer class="mt-16 flex flex-col gap-6 border-t border-line pt-8" data-reading-footer>
                    <template v-if="article.related.length > 0">
                        <RelatedLinks :links="article.related" class="-mt-1" />
                    </template>
                    <template v-if="hasSteps">
                        <PageSteps :previous="article.previous" :next="article.next" />
                    </template>
                </footer>
            </template>
        </article>
        <aside class="reading-aside">
            <div class="sticky top-0">
                <slot name="aside" />
                <template v-if="hasOutline">
                    <PageOutline :entries="article.outline" class="reading-outline" />
                </template>
            </div>
        </aside>
    </div>
</template>
