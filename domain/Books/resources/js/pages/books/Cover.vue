<script setup lang="ts">
import { computed } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";
import type { BookShowPage } from "@generated/types/books";
import CoverFacts from "../../components/CoverFacts.vue";
import CoverPage from "../../components/CoverPage.vue";

/**
 * The cover of a book: what it is about and how far it is, over every page of it by chapter.
 */

// ----------[ Setup ]----------

const props = defineProps<Pick<BookShowPage, "facts" | "typeLabel" | "chapters" | "progress">>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const firstPage = computed(() => props.chapters.flatMap((chapter) => chapter.pages)[0]);
</script>

<template>
    <div class="mx-auto max-w-200" data-book-cover>
        <template v-if="typeLabel">
            <p class="m-0 mb-2.5 text-body leading-5 font-medium text-text-2">{{ typeLabel }}</p>
        </template>
        <h1 class="reading-title">{{ facts.title }}</h1>
        <template v-if="facts.summary">
            <p class="reading-summary">{{ facts.summary }}</p>
        </template>
        <CoverFacts :facts="facts" class="mt-6" />
        <template v-if="firstPage">
            <div class="mt-6 flex gap-2">
                <template v-if="progress.lastReadHref">
                    <PrimaryButton size="large" :href="progress.lastReadHref">
                        {{ translate("books.frontend.cover.continue") }}
                    </PrimaryButton>
                </template>
                <template v-else>
                    <PrimaryButton size="large" :href="firstPage.href">
                        {{ translate("books.frontend.cover.read") }}
                    </PrimaryButton>
                </template>
                <template v-if="progress.firstNewHref">
                    <SecondaryButton size="large" :href="progress.firstNewHref" data-first-new-page>
                        {{ translate("books.frontend.cover.new", { count: progress.newCount }) }}
                    </SecondaryButton>
                </template>
            </div>
        </template>
        <template v-for="chapter in chapters" :key="chapter.title">
            <section class="mt-8">
                <h2 class="m-0 border-b border-line pb-2.5 text-body leading-5 font-medium text-text-2">
                    {{ chapter.title }}
                </h2>
                <template v-for="page in chapter.pages" :key="page.href">
                    <CoverPage :page="page" />
                </template>
            </section>
        </template>
    </div>
</template>
