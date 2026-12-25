<script setup lang="ts">
import { computed } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import PageOutline from "@components/reading/PageOutline.vue";
import { translate } from "@shared/translate";
import type { BookShowPage } from "@generated/types/books";
import { useRoomForChat } from "../../composables/useRoomForChat";
import CoverFacts from "../../components/CoverFacts.vue";
import CoverPage from "../../components/CoverPage.vue";

/**
 * The cover of a book: what it is about and how far it is, over every page of it by chapter. A long one has its
 * chapters beside it.
 */

// ----------[ Setup ]----------

const props = defineProps<Pick<BookShowPage, "facts" | "typeLabel" | "chapters" | "outline" | "progress">>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

useRoomForChat();

// ----------[ Computed ]----------

const isLong = computed(() => props.outline.length > 0);
const firstPage = computed(() => props.chapters.flatMap((chapter) => chapter.pages)[0]);
</script>

<template>
    <div class="min-[761px]:pt-4" :class="isLong ? 'reading-columns' : 'mx-auto max-w-200'" data-book-cover>
        <div class="min-w-0">
            <template v-if="typeLabel">
                <p class="m-0 mb-2.5 text-body leading-5 font-medium text-text-2 max-[760px]:hidden">{{ typeLabel }}</p>
            </template>
            <h1 class="reading-title">{{ facts.title }}</h1>
            <template v-if="facts.summary">
                <p class="reading-summary">{{ facts.summary }}</p>
            </template>
            <CoverFacts :facts="facts" class="mt-6" />
            <template v-if="firstPage">
                <div class="mt-6 flex gap-2">
                    <template v-if="progress.lastReadHref">
                        <PrimaryButton
                            class="h-8 px-3.5 max-[760px]:h-11 max-[760px]:px-4.5"
                            :href="progress.lastReadHref"
                        >
                            {{ translate("books.frontend.cover.continue") }}
                        </PrimaryButton>
                    </template>
                    <template v-else>
                        <PrimaryButton class="h-8 px-3.5 max-[760px]:h-11 max-[760px]:px-4.5" :href="firstPage.href">
                            {{ translate("books.frontend.cover.read") }}
                        </PrimaryButton>
                    </template>
                    <template v-if="progress.firstNewHref">
                        <SecondaryButton
                            class="h-8 px-3.5 max-[760px]:h-11 max-[760px]:px-4.5"
                            :href="progress.firstNewHref"
                            data-first-new-page
                        >
                            {{ translate("books.frontend.cover.new", { count: progress.newCount }) }}
                        </SecondaryButton>
                    </template>
                </div>
            </template>
            <template v-for="chapter in chapters" :key="chapter.id">
                <section :id="chapter.id" class="mt-8">
                    <h2 class="m-0 border-b border-line pb-2.5 text-body leading-5 font-medium text-text-3">
                        {{ chapter.title }}
                    </h2>
                    <template v-for="page in chapter.pages" :key="page.href">
                        <CoverPage :page="page" />
                    </template>
                </section>
            </template>
        </div>
        <template v-if="isLong">
            <aside>
                <PageOutline
                    :entries="outline"
                    :title="translate('books.frontend.cover.chapters')"
                    class="reading-outline sticky top-0"
                />
            </aside>
        </template>
    </div>
</template>
