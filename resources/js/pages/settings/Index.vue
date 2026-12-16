<script setup lang="ts">
import { router, usePoll } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import PageHeader from "@components/reader/PageHeader.vue";
import UpdateBar from "@components/feedback/UpdateBar.vue";
import SectionNavigation from "@components/navigation/SectionNavigation.vue";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import { pageComponent } from "@layouts/pageComponents";
import HeaderSearch from "./partials/HeaderSearch.vue";
import { provideSettingList } from "./partials/settingList";
import SectionHeader from "./partials/SectionHeader.vue";
import SectionContent from "./partials/SectionContent.vue";
import SettingSearchResults from "./partials/SettingSearchResults.vue";
import type { SettingSearchSectionData, SettingsPageLayout } from "@/generated/types/core";

/**
 * The settings page: the page's header with the search across every section, a sidebar of grouped links to the
 * sections on the left, and on the right the open section's header with what the section shows above its settings and
 * the settings with their controls, or while a search runs what it found; the panels a section offers stand beside it.
 */

// ----------[ Setup ]----------

const props = defineProps<
    Required<Omit<SettingsPageLayout, "searchSections">> & Pick<SettingsPageLayout, "searchSections">
>();

defineOptions({
    inheritAttrs: false,
});

const POLL_INTERVAL = 2000;
const SECTION_PROPS = ["section", "changedSettings"];
const SEARCH_PROPS = ["searchSections"];

// ----------[ State ]----------

const words = ref("");
const foundSections = ref<SettingSearchSectionData[] | null>(null);

// ----------[ Composables ]----------

const barPoll = usePoll(POLL_INTERVAL, { only: ["updateBar"] }, { autoStart: false, background: "pause" });

// ----------[ Computed ]----------

const isSearching = computed(() => words.value.trim() !== "");

// ----------[ Watchers ]----------

watch(() => props.updateBar?.state === "working", followWorking, { immediate: true });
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

function followWorking(isWorking: boolean): void {
    if (isWorking) {
        barPoll.start();
    } else {
        barPoll.stop();
    }
}

function keepFoundSections(sections: SettingSearchSectionData[] | undefined): void {
    if (sections !== undefined) foundSections.value = sections;
}

function readSectionsOnce(): void {
    if (isSearching.value && foundSections.value === null) {
        router.reload({ only: SEARCH_PROPS, preserveErrors: true });
    }
}

function reloadedProps(): string[] {
    return foundSections.value === null ? SECTION_PROPS : [...SECTION_PROPS, ...SEARCH_PROPS];
}

function clearSearch(): void {
    words.value = "";
}
</script>

<template>
    <PagePanelLayout :panel="panel">
        <div class="flex h-full min-h-0 flex-col" data-settings-page>
            <template v-if="updateBar">
                <UpdateBar :bar="updateBar" />
            </template>
            <PageHeader :title="title" over-sidebar>
                <template #search>
                    <HeaderSearch v-model="words" :label="searchLabel" :clear-label="clearSearchLabel" />
                </template>
            </PageHeader>
            <div class="flex min-h-0 flex-1">
                <aside class="w-75 flex-none overflow-y-auto border-r border-line pb-4" scroll-region data-settings-sidebar>
                    <SectionNavigation :groups="sectionGroups" :label="title" />
                </aside>
                <div class="flex min-h-0 min-w-0 flex-1 flex-col">
                    <template v-if="isSearching">
                        <SettingSearchResults
                            v-if="foundSections"
                            :sections="foundSections"
                            :words="words"
                            :open-section-label="openSectionLabel"
                            :clear-search-label="clearSearchLabel"
                            @clear="clearSearch"
                        />
                    </template>
                    <template v-else>
                        <SectionHeader
                            :section="section"
                            :changed-settings="changedSettings"
                            :tabs="panel.tabs"
                            :open-tab="panel.openKey"
                        />
                        <SectionContent
                            v-bind="$attrs"
                            :section="section"
                            :section-component="sectionComponent"
                            :empty-text="emptyText"
                        />
                    </template>
                </div>
            </div>
        </div>
        <template v-if="panel.component" #panel>
            <component :is="pageComponent(panel.component)" v-bind="$attrs" />
        </template>
    </PagePanelLayout>
</template>
