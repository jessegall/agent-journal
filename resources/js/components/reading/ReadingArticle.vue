<script setup lang="ts">
import { computed } from "vue";
import PageOutline from "@components/reading/PageOutline.vue";
import PageSteps from "@components/reading/PageSteps.vue";
import ReadingBlock from "@components/reading/ReadingBlock.vue";
import RelatedLinks from "@components/reading/RelatedLinks.vue";
import type { ReadingArticleData } from "@/generated/types/core";

/**
 * The page that is read: its title and the line that sums it up, its text, what belongs to it and the pages around it,
 * with its headings beside it where there is room.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    article: ReadingArticleData;
}>();

// ----------[ Computed ]----------

const hasSteps = computed(() => props.article.previous !== null || props.article.next !== null);
const hasFooter = computed(() => hasSteps.value || props.article.related.length > 0);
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
            <template v-if="article.summary">
                <p class="reading-summary" v-html="article.summary" />
            </template>
            <div class="reading-text">
                <template v-for="(block, index) in article.blocks" :key="index">
                    <ReadingBlock :block="block" />
                </template>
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
            <template v-if="article.outline.length > 1">
                <PageOutline :entries="article.outline" class="sticky top-0" />
            </template>
        </aside>
    </div>
</template>
