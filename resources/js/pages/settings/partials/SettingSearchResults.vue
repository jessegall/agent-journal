<script setup lang="ts">
import { computed } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import type { SettingSearchSectionData } from "@/generated/types/core";
import { translate } from "@shared/translate";
import SettingSearchGroup from "./SettingSearchGroup.vue";
import { provideSearchedWords } from "@/composables/searchedWords";
import { itemCountOf, searchGroupsOf } from "./settingSearch";

/**
 * What the search in the header found across every section: a line with how many settings match, then each section
 * with its matching rows, editable in place; with nothing found, a line and Clear search.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    sections: readonly SettingSearchSectionData[];
    words: string;
    openSectionLabel: string;
    clearSearchLabel: string;
}>();

const emit = defineEmits<{
    clear: [];
}>();

// ----------[ Computed ]----------

const groups = computed(() => searchGroupsOf(props.sections, props.words));
const count = computed(() => itemCountOf(groups.value));
const shownWords = computed(() => props.words.trim());

const resultLine = computed(() => {
    if (count.value === 1) {
        return translate("core.frontend.pages.settings.search_results.match_one", { words: shownWords.value });
    }

    return translate("core.frontend.pages.settings.search_results.match_many", {
        count: count.value,
        words: shownWords.value,
    });
});

const noMatchText = computed(() =>
    translate("core.frontend.pages.settings.search_results.no_match", { words: shownWords.value }),
);

// ----------[ Lifecycle ]----------

provideSearchedWords(() => props.words);
</script>

<template>
    <div scroll-region class="min-h-0 flex-1 overflow-y-auto" data-settings-results>
        <template v-if="count > 0">
            <div class="flex flex-col gap-5.5 pt-5 pb-10">
                <p role="status" class="px-settings text-small text-text-2" data-settings-result-line>
                    {{ resultLine }}
                </p>
                <template v-for="group in groups" :key="group.section.href">
                    <SettingSearchGroup :group="group" :open-section-label="openSectionLabel" />
                </template>
            </div>
        </template>
        <template v-else>
            <EmptyState icon="search" :title="noMatchText" data-settings-no-match>
                <SecondaryButton size="small" data-settings-clear @click="emit('clear')">
                    {{ clearSearchLabel }}
                </SecondaryButton>
            </EmptyState>
        </template>
    </div>
</template>
