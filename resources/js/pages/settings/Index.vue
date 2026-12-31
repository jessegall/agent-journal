<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import BreadcrumbBack from "@components/navigation/BreadcrumbBack.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import SectionNavigation from "@components/navigation/SectionNavigation.vue";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import PageComponent from "@components/layout/PageComponent.vue";
import HeaderSearch from "./partials/HeaderSearch.vue";
import { provideSettingList } from "./partials/settingList";
import SectionHeader from "./partials/SectionHeader.vue";
import SectionContent from "./partials/SectionContent.vue";
import SettingSearchResults from "./partials/SettingSearchResults.vue";
import { settings } from "@/routes";
import type { SettingSearchSectionData, SettingsPageLayout } from "@/generated/types/core";

/**
 * The settings page: the search, the links to the sections, and the open section, or what the search found. On a phone
 * the sections come first, and the open one takes the page with the way back above it.
 */

// ----------[ Setup ]----------

const props = defineProps<SettingsPageLayout>();

defineOptions({
    inheritAttrs: false,
});

const SECTION_PROPS = ["section", "danger", "installation"];
const SEARCH_PROPS = ["searchSections"];

// ----------[ State ]----------

const words = ref("");
const isSectionOpen = ref(!props.sectionGroups[0]?.links[0]?.isCurrent);
const foundSections = ref<SettingSearchSectionData[] | null>(null);
let isReadingSections = false;

// ----------[ Computed ]----------

const isSearching = computed(() => words.value.trim() !== "");
const sectionHrefs = computed(() => props.sectionGroups.flatMap(({ links }) => links.map(({ href }) => href)));
const phoneBack = computed(() => props.section.back ?? { label: props.title, href: settings().url });
const phoneShows = computed(() => (isSearching.value || isSectionOpen.value ? "section" : "list"));

// ----------[ Watchers ]----------

watch(() => props.searchSections, keepFoundSections, { immediate: true });
watch(words, readSectionsOnce);

// ----------[ Lifecycle ]----------

provideSettingList({
    changed: props.changedLabel,
    saving: props.savingLabel,
    saved: props.savedLabel,
    reloadedProps,
});

// ----------[ Methods ]----------

function keepFoundSections(sections: SettingSearchSectionData[] | undefined): void {
    if (sections !== undefined) foundSections.value = sections;
}

function readSectionsOnce(): void {
    if (!isSearching.value || foundSections.value !== null || isReadingSections) return;

    isReadingSections = true;

    router.reload({
        only: SEARCH_PROPS,
        preserveErrors: true,
        onFinish: () => (isReadingSections = false),
    });
}

function reloadedProps(): string[] {
    return foundSections.value === null ? SECTION_PROPS : [...SECTION_PROPS, ...SEARCH_PROPS];
}

function clearSearch(): void {
    words.value = "";
}
</script>

<template>
    <PagePanelLayout :panel="panel" :other-pages="sectionHrefs">
        <div class="@container/page flex h-full min-h-0 flex-col" data-settings-page>
            <PageHeader :title="title" over-sidebar>
                <template #search>
                    <HeaderSearch v-model="words" :labels="{ search: searchLabel, clear: clearSearchLabel }" />
                </template>
            </PageHeader>
            <div class="flex min-h-0 flex-1">
                <aside
                    class="w-full flex-none overflow-y-auto border-line pb-4 @2xl/page:block @2xl/page:w-75 @2xl/page:border-r"
                    :class="{ hidden: phoneShows === 'section' }"
                    scroll-region
                    data-settings-sidebar
                >
                    <SectionNavigation :groups="sectionGroups" :label="title" @open="isSectionOpen = true" />
                </aside>
                <div
                    class="min-h-0 min-w-0 flex-1 flex-col @2xl/page:flex"
                    :class="phoneShows === 'section' ? 'flex' : 'hidden'"
                >
                    <template v-if="!isSearching">
                        <div
                            class="flex flex-none px-2.5 pt-1 @2xl/page:px-settings @2xl/page:pt-3"
                            :class="{ '@2xl/page:hidden': !section.back }"
                        >
                            <BreadcrumbBack :label="phoneBack.label" :href="phoneBack.href" />
                        </div>
                        <template v-if="!section.isHeadless">
                            <SectionHeader
                                v-bind="$attrs"
                                :section="section"
                                :tabs="panel.tabs"
                                :open-tab="panel.openKey"
                                :component="sectionHeaderComponent"
                            />
                        </template>
                        <SectionContent
                            v-bind="$attrs"
                            :section="section"
                            :section-component="sectionComponent"
                            :section-block-component="sectionBlockComponent"
                            :section-footer-component="sectionFooterComponent"
                            :empty-text="emptyText"
                        />
                    </template>
                    <template v-else-if="foundSections">
                        <SettingSearchResults
                            :sections="foundSections"
                            :words="words"
                            :open-section-label="openSectionLabel"
                            :clear-search-label="clearSearchLabel"
                            @clear="clearSearch"
                        />
                    </template>
                </div>
            </div>
        </div>
        <template v-if="panel.component" #panel>
            <PageComponent :named="panel.component" v-bind="$attrs" />
        </template>
    </PagePanelLayout>
</template>
