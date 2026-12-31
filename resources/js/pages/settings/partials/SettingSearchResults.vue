<script setup lang="ts">
import { computed } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import SettingsContent from "@components/settings/SettingsContent.vue";
import SettingsEmpty from "@components/settings/SettingsEmpty.vue";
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
            <SettingsContent is-tight>
                <p role="status" class="m-0 text-small text-text-2" data-settings-result-line>{{ resultLine }}</p>
            </SettingsContent>
            <div class="mb-10">
                <template v-for="group in groups" :key="group.section.href">
                    <SettingSearchGroup :group="group" :open-section-label="openSectionLabel" />
                </template>
            </div>
        </template>
        <template v-else>
            <SettingsEmpty :title="noMatchText" data-settings-no-match>
                <SecondaryButton size="small" data-settings-clear @click="emit('clear')">
                    {{ clearSearchLabel }}
                </SecondaryButton>
            </SettingsEmpty>
        </template>
    </div>
</template>
