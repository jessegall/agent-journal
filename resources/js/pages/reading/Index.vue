<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { refDebounced } from "@vueuse/core";
import { computed, nextTick, ref, useId, useTemplateRef, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import BackButton from "@components/reading/BackButton.vue";
import ContentsSheet from "@components/reading/ContentsSheet.vue";
import ContentsSidebar from "@components/reading/ContentsSidebar.vue";
import PhoneBar from "@components/reading/PhoneBar.vue";
import ReadingArticle from "@components/reading/ReadingArticle.vue";
import ReadingSearch from "@components/reading/ReadingSearch.vue";
import ReadingSkeleton from "@components/reading/ReadingSkeleton.vue";
import ReadingState from "@components/reading/ReadingState.vue";
import SearchHits from "@components/reading/SearchHits.vue";
import { chapterLabelIn, isInContents, labelIn } from "@components/reading/contents";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { provideReadingPage, type ReadingPage } from "@/composables/readingPage";
import { useReadingHits } from "@/composables/useReadingHits";
import { useReadingKeys } from "@/composables/useReadingKeys";
import { useReadingVisit } from "@/composables/useReadingVisit";
import { useAppContext } from "@/framework/appContext";
import { home } from "@/routes";
import { pageBefore } from "@shared/pageBefore";
import { pathOf } from "@shared/pathOf";
import { translate } from "@shared/translate";
import { useSearchReload } from "@shared/useSearchReload";
import { useStoredChoice } from "@shared/useStoredChoice";
import { pressedJournalLink } from "@shared/writtenLinks";
import type { ReadingPageLayout } from "@/generated/types/core";

/**
 * A page that is read, on the whole screen: the contents and the search beside it, what is read in the middle, and one
 * way back. It draws what the page gives it, such as a page of the help or of a book.
 */

// ----------[ Setup ]----------

const props = defineProps<ReadingPageLayout>();

defineOptions({
    inheritAttrs: false,
});

const TEXT_ID = "reading-text";
const SHOWN_LATE_MILLISECONDS = 150;

// ----------[ State ]----------

const words = ref("");
const isContentsSheetOpen = ref(false);
const isPhoneSearchOpen = ref(false);
const counts: ReadingPage["counts"] = ref(null);
const sideSearch = useTemplateRef<InstanceType<typeof ReadingSearch>>("sideSearch");
const pageSearch = useTemplateRef<InstanceType<typeof ReadingSearch>>("pageSearch");

// ----------[ Composables ]----------

const page = usePage();
const { installation } = useAppContext();
const HITS_ID = useId();
const contentsChoice = useStoredChoice("reading-contents", ["shown", "hidden"]);
const { search, cancel } = useSearchReload("hitGroups");
const { openGroup, shownGroups, activeHref, move, run } = useReadingHits(() => props.hitGroups ?? []);
const { loadingPath, failed } = useReadingVisit((path) => isInContents(props.contents, path));
const isComingLate = refDebounced(loadingPath, SHOWN_LATE_MILLISECONDS);

provideReadingPage({ counts, searchAll });
useReadingKeys({ search: openSearch, previous: goToPrevious, next: goToNext, back: goOneStepBack }, () => props.searchLabel);

// ----------[ Computed ]----------

const currentPath = computed(() => loadingPath.value ?? failed.value ?? pathOf(page.url));
const chapterLabel = computed(() => chapterLabelIn(props.contents, currentPath.value));
const hasSidebar = computed(() => props.contents !== null && contentsChoice.value === "shown");
const isSearching = computed(() => words.value.trim() !== "");
const isCover = computed(() => props.searchLabel !== null && props.contents === null);
const hasPageSearch = computed(() => isCover.value || isPhoneSearchOpen.value);
const activeHitId = computed(() => (activeHref.value === undefined ? undefined : `${HITS_ID}-${activeHref.value}`));

const backPage = computed(
    () => props.back ?? pageBefore() ?? { label: installation.value.name, href: home().url },
);

const shows = computed(() => {
    if (isSearching.value) return props.hitGroups === undefined ? "nothing" : "hits";
    if (isPhoneSearchOpen.value) return "nothing";
    if (failed.value !== null) return "fault";
    if (loadingPath.value !== null && isComingLate.value !== null) return "skeleton";

    return props.article === null ? "component" : "article";
});

// ----------[ Watchers ]----------

watch(() => page.url, closeSearch);
watch(currentPath, () => (isContentsSheetOpen.value = false));

watch(words, (typed) => {
    if (typed.trim() === "") cancel();
});

// ----------[ Methods ]----------

function openSearch(): void {
    if (hasPageSearch.value) {
        pageSearch.value?.focus();
    } else if (hasSidebar.value && window.matchMedia("(min-width: 761px)").matches) {
        sideSearch.value?.focus();
    } else {
        isPhoneSearchOpen.value = true;
        void nextTick(() => pageSearch.value?.focus());
    }
}

function closeSearch(): void {
    words.value = "";
    isPhoneSearchOpen.value = false;
}

function goToPrevious(): void {
    visitPage(props.article?.previous?.href);
}

function goToNext(): void {
    visitPage(props.article?.next?.href);
}

function visitPage(href: string | undefined): void {
    if (href !== undefined && !isSearching.value) router.visit(href, { preserveState: true });
}

function goOneStepBack(): void {
    if (isSearching.value || isPhoneSearchOpen.value) closeSearch();
    else router.visit(backPage.value.href);
}

function goToText(): void {
    document.getElementById(TEXT_ID)?.focus();
}

function searchTyped(typed: string): void {
    if (typed.trim() !== "") search(typed);
}

function searchAll(typed: string): void {
    words.value = typed;
    search(typed);
    openSearch();
}

/** Opens a link in the text in place, so the contents beside it stay as they are. */
function followLink(event: MouseEvent): void {
    const url = pressedJournalLink(event);

    if (url === null) return;

    event.preventDefault();
    router.visit(url, { preserveState: true });
}

function tryAgain(): void {
    if (failed.value !== null) router.visit(failed.value, { preserveState: true });
}
</script>

<template>
    <div class="relative flex h-full min-h-0" data-reading-page>
        <SecondaryButton
            class="absolute! top-2 left-2 z-10 h-9! w-31 not-focus:sr-only"
            data-skip-contents
            @click="goToText"
        >
            {{ translate("core.frontend.reading.go_to_text") }}
        </SecondaryButton>
        <template v-if="contents && hasSidebar">
            <ContentsSidebar
                :name="name"
                :contents="contents"
                :current-path="currentPath"
                :back-page="backPage"
                :counts="counts"
                @fold="contentsChoice = 'hidden'"
            >
                <template v-if="searchLabel" #search>
                    <ReadingSearch
                        ref="sideSearch"
                        v-model="words"
                        :label="searchLabel"
                        shortcut="Ctrl K"
                        :controls="HITS_ID"
                        :active-descendant="activeHitId"
                        @move="move"
                        @run="run"
                        @search="searchTyped"
                    />
                </template>
            </ContentsSidebar>
        </template>
        <div class="@container/reading relative flex min-w-0 flex-1 flex-col">
            <PhoneBar
                :title="chapterLabel ?? name"
                :back-label="backPage.label"
                :has-contents="contents !== null"
                :search-label="searchLabel"
                @back="goOneStepBack"
                @contents="isContentsSheetOpen = true"
                @search="openSearch"
            />
            <template v-if="!hasSidebar">
                <div class="absolute top-2.5 left-2.5 z-10 flex items-center gap-1 max-[760px]:hidden">
                    <template v-if="contents">
                        <IconButton
                            icon="sidebar-expand"
                            :label="translate('core.frontend.reading.show_contents')"
                            @click="contentsChoice = 'shown'"
                        />
                    </template>
                    <BackButton :page="backPage" />
                </div>
            </template>
            <main
                :id="TEXT_ID"
                class="reading-page min-h-0 flex-1 overflow-y-auto outline-none"
                :class="{ 'reading-cover': isCover }"
                tabindex="-1"
                scroll-region
                data-reader-scroll
                @click="followLink"
            >
                <template v-if="hasPageSearch && searchLabel">
                    <ReadingSearch
                        ref="pageSearch"
                        v-model="words"
                        size="large"
                        class="mb-4"
                        :label="searchLabel"
                        :controls="HITS_ID"
                        :active-descendant="activeHitId"
                        @move="move"
                        @run="run"
                        @search="searchTyped"
                    />
                </template>
                <SwitchCase :value="shows">
                    <template #hits>
                        <SearchHits
                            :id="HITS_ID"
                            v-model:open-group="openGroup"
                            class="reading-hits"
                            :groups="hitGroups ?? []"
                            :shown-groups="shownGroups"
                            :words="words"
                            :active-href="activeHref"
                            @clear="closeSearch"
                        />
                    </template>
                    <template #fault>
                        <ReadingState
                            icon="alert"
                            is-fault
                            class="reading-middle"
                            :title="translate('core.frontend.reading.could_not_load')"
                            :detail="labelIn(contents, currentPath)"
                        >
                            <SecondaryButton @click="tryAgain">
                                {{ translate("core.frontend.words.try_again") }}
                            </SecondaryButton>
                        </ReadingState>
                    </template>
                    <template #skeleton><ReadingSkeleton :chapter="chapterLabel" /></template>
                    <template #article>
                        <template v-if="article">
                            <ReadingArticle :key="article.title" :article="article" />
                        </template>
                    </template>
                    <template #component>
                        <template v-if="mainComponent">
                            <PageComponent :named="mainComponent" v-bind="$attrs" />
                        </template>
                    </template>
                </SwitchCase>
            </main>
        </div>
        <template v-if="contents">
            <ContentsSheet
                :is-open="isContentsSheetOpen"
                :name="name"
                :contents="contents"
                :outline="article?.outline ?? []"
                :current-path="currentPath"
                :back-page="backPage"
                @close="isContentsSheetOpen = false"
            />
        </template>
    </div>
</template>
