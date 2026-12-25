<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { computed, nextTick, ref, useId, useTemplateRef, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import BackButton from "@components/reading/BackButton.vue";
import ContentsSheet from "@components/reading/ContentsSheet.vue";
import ContentsSidebar from "@components/reading/ContentsSidebar.vue";
import EditContentsButton from "@components/reading/EditContentsButton.vue";
import PhoneBar from "@components/reading/PhoneBar.vue";
import PhoneContentsEditor from "@components/reading/PhoneContentsEditor.vue";
import ReadingContent from "@components/reading/ReadingContent.vue";
import ReadingSearch from "@components/reading/ReadingSearch.vue";
import SearchHits from "@components/reading/SearchHits.vue";
import { chapterLabelIn, hasOnePage, isInContents, labelIn, pagePathOf } from "@components/reading/contents";
import { provideReadingPage, type ReadingPage } from "@/composables/readingPage";
import { useGonePage } from "@/composables/useGonePage";
import { useReadingHits } from "@/composables/useReadingHits";
import { useReadingKeys } from "@/composables/useReadingKeys";
import { useReadingVisit } from "@/composables/useReadingVisit";
import { useAppContext } from "@/framework/appContext";
import { home } from "@/routes";
import { pageBefore } from "@shared/pageBefore";
import { pathOf } from "@shared/pathOf";
import { translate } from "@shared/translate";
import { useMediaMatch } from "@shared/useMediaMatch";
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

// ----------[ State ]----------

const words = ref("");
const isContentsSheetOpen = ref(false);
const isPhoneSearchOpen = ref(false);
const isEditingContents = ref(false);
/** The contents of one page say nothing: they stay away until the reader asks for them. */
const isFolded = ref(props.contents !== null && hasOnePage(props.contents));
const writtenTitle: ReadingPage["writtenTitle"] = ref(null);
const hasWindowBeside = ref(false);
const counts: ReadingPage["counts"] = ref(null);
const sideSearch = useTemplateRef<InstanceType<typeof ReadingSearch>>("sideSearch");
const pageSearch = useTemplateRef<InstanceType<typeof ReadingSearch>>("pageSearch");

// ----------[ Composables ]----------

const page = usePage();
const { installation } = useAppContext();
const HITS_ID = useId();
const isPhone = useMediaMatch("(max-width: 760px)");
const contentsChoice = useStoredChoice("reading-contents", ["shown", "hidden"]);
const { search, cancel } = useSearchReload("hitGroups");
const { openGroup, shownGroups, activeHref, move, run } = useReadingHits(() => props.hitGroups ?? []);
const { loadingPath, isLate, failed } = useReadingVisit((path) => isInContents(props.contents, path));
const { shownContents, gonePath } = useGonePage(
    () => props.contents,
    () => currentPath.value,
);

// ----------[ Computed ]----------

const currentPath = computed(() => pagePathOf(props.contents, loadingPath.value ?? failed.value ?? pathOf(page.url)));
const chapterLabel = computed(() => chapterLabelIn(shownContents.value, currentPath.value));
const hasSidebar = computed(() => props.contents !== null && contentsChoice.value === "shown" && !isFolded.value);
const isSearching = computed(() => words.value.trim() !== "");
const isPhoneSearching = computed(() => isPhoneSearchOpen.value && !isCover.value);

const phoneTitle = computed(() => {
    if (isPhoneSearching.value) return translate("core.frontend.reading.search");

    return writtenTitle.value ?? chapterLabel.value ?? props.name;
});

const isCover = computed(() => props.searchLabel !== null && props.contents === null);
const hasPageSearch = computed(() => isCover.value || isPhoneSearchOpen.value);
const activeHitId = computed(() => (activeHref.value === undefined ? undefined : `${HITS_ID}-${activeHref.value}`));
const backPage = computed(() => props.back ?? pageBefore() ?? { label: installation.value.name, href: home().url });

const shows = computed(() => {
    if (isSearching.value) return props.hitGroups === undefined ? "nothing" : "hits";
    if (isPhoneSearchOpen.value) return "nothing";
    if (failed.value !== null) return "fault";
    if (isLate.value) return "skeleton";

    return props.mainComponent === null ? "article" : "component";
});

/** The bar keeps its room while a page loads, so nothing jumps once the page is there. */
const hasBar = computed(() => props.bar !== null && ["article", "component", "skeleton"].includes(shows.value));

// ----------[ Watchers ]----------

watch(() => page.url, closeSearch);
watch(currentPath, () => (isContentsSheetOpen.value = false));

watch(words, (typed) => {
    if (typed.trim() === "") cancel();
});

// ----------[ Lifecycle ]----------

provideReadingPage({ counts, gonePath, writtenTitle, hasWindowBeside, searchAll, openSearch, editContents });

useReadingKeys(
    { search: openSearch, previous: goToPrevious, next: goToNext, back: goOneStepBack },
    () => props.searchLabel,
);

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

function showContents(): void {
    isFolded.value = false;
    contentsChoice.value = "shown";
}

function editContents(): void {
    isContentsSheetOpen.value = false;
    isEditingContents.value = true;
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
        <template v-if="shownContents && hasSidebar">
            <ContentsSidebar
                :name="name"
                :contents="shownContents"
                :current-path="currentPath"
                :back-page="backPage"
                :counts="counts"
                :is-editing="isEditingContents"
                @fold="contentsChoice = 'hidden'"
            >
                <template v-if="contentsEditor" #name-end>
                    <EditContentsButton v-model="isEditingContents" />
                </template>
                <template v-if="isEditingContents && contentsEditor" #editor>
                    <PageComponent :named="contentsEditor" v-bind="$attrs" />
                </template>
                <template v-if="searchLabel && !isEditingContents" #search>
                    <ReadingSearch
                        ref="sideSearch"
                        v-model="words"
                        :label="searchLabel"
                        :shortcut="translate('core.frontend.shell.app_sidebar.search_shortcut')"
                        :controls="HITS_ID"
                        :active-descendant="activeHitId"
                        @move="move"
                        @run="run"
                        @search="searchTyped"
                    />
                </template>
            </ContentsSidebar>
        </template>
        <div
            class="@container/reading relative flex min-w-0 flex-1 flex-col"
            :class="{ 'min-[1280px]:mr-104': hasWindowBeside }"
        >
            <PhoneBar
                :title="phoneTitle"
                :is-writing="writtenTitle !== null"
                :back-label="backPage.label"
                :has-contents="contents !== null"
                :search-label="searchLabel"
                @back="goOneStepBack"
                @contents="isContentsSheetOpen = true"
                @search="openSearch"
            >
                <template v-if="bar" #start>
                    <PageComponent :named="bar" v-bind="$attrs" :article="article" phone-place="start" />
                </template>
                <template v-if="bar" #end>
                    <PageComponent :named="bar" v-bind="$attrs" :article="article" phone-place="end" />
                </template>
            </PhoneBar>
            <template v-if="!hasSidebar">
                <div class="absolute top-2.5 left-2.5 z-10 flex items-center gap-1 max-[760px]:hidden">
                    <template v-if="contents">
                        <IconButton
                            icon="sidebar-expand"
                            :label="translate('core.frontend.reading.show_contents')"
                            @click="showContents"
                        />
                    </template>
                    <BackButton :page="backPage" />
                </div>
            </template>
            <template v-if="hasBar">
                <div
                    class="reading-bar flex h-13 flex-none items-center px-3.5 max-[760px]:hidden"
                    :class="hasSidebar ? '' : 'pl-28'"
                >
                    <template v-if="bar && !isEditingContents && shows !== 'skeleton'">
                        <PageComponent :named="bar" v-bind="$attrs" :article="article" />
                    </template>
                </div>
            </template>
            <main
                :id="TEXT_ID"
                class="reading-page min-h-0 flex-1 overflow-y-auto outline-none"
                :class="{ 'reading-cover': isCover, 'reading-under-bar': hasBar }"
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
                <ReadingContent
                    v-bind="$attrs"
                    :shows="shows"
                    :article="article"
                    :main-component="mainComponent"
                    :chapter="chapterLabel"
                    :page-label="labelIn(shownContents, currentPath)"
                    @try-again="tryAgain"
                >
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
                </ReadingContent>
            </main>
        </div>
        <template v-if="shownContents">
            <ContentsSheet
                :is-open="isContentsSheetOpen"
                :name="name"
                :contents="shownContents"
                :outline="article?.outline ?? []"
                :current-path="currentPath"
                :back-page="backPage"
                @close="isContentsSheetOpen = false"
            >
                <template v-if="contentsEditor" #end>
                    <IconButton
                        icon="pencil"
                        size="lg"
                        :label="translate('core.frontend.reading.edit_contents')"
                        @click="editContents"
                    />
                </template>
            </ContentsSheet>
            <template v-if="isEditingContents && contentsEditor && isPhone">
                <PhoneContentsEditor @done="isEditingContents = false">
                    <PageComponent :named="contentsEditor" v-bind="$attrs" />
                </PhoneContentsEditor>
            </template>
        </template>
    </div>
</template>
