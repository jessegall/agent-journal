<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref, useId, useTemplateRef, watch } from "vue";
import Button from "@components/button/Button.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuGroup from "@components/menu/MenuGroup.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import Popover from "@components/menu/Popover.vue";
import SearchField from "@components/form/SearchField.vue";
import { useShellOverlays } from "@/composables/useShellOverlays";
import type { PaletteHitData, PaletteSourceData, ShellData } from "@/generated/types/all";
import SearchPaletteResults from "./SearchPaletteResults.vue";
import { MINIMUM_CHARACTERS, useSearchPalette } from "./useSearchPalette";
import { isFocusLeaving } from "@shared/focus";

/**
 * The topbar's search box: its results open below it once words are typed, never on focus, and a filter button at its
 * end, shown on focus or while a filter is set, chooses one type of record. Up and Down move through the results, Enter
 * opens one, and Escape or leaving the box closes them.
 */
const props = defineProps<{ shell: ShellData }>();
const { isSearchOpen } = useShellOverlays();
const search = useSearchPalette();
const hasFocus = ref(false);
const field = useTemplateRef<InstanceType<typeof SearchField>>("field");
const panelId = `search-panel-${useId()}`;
const results = useTemplateRef<InstanceType<typeof SearchPaletteResults>>("results");
const unavailable = ref(false);

const tooShort = computed(() => search.words.value.trim().length < MINIMUM_CHARACTERS);
const hasWords = computed(() => search.words.value.trim() !== "");
const within = computed(() => search.within.value);
const isFilterShown = computed(() => hasFocus.value || within.value !== null);
const placeholder = computed(() =>
    within.value === null ? props.shell.searchLabel : props.shell.filteredPlaceholder.replace("{type}", within.value.label.toLowerCase()),
);
const filterLabel = computed(() =>
    within.value === null ? props.shell.filterLabel : props.shell.filterActiveLabel.replace("{type}", within.value.label),
);
const filterClass = computed(() => {
    const look =
        "relative size-[22px] justify-center rounded-button hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-text";

    return within.value === null ? `${look} text-text-3` : `${look} bg-sel text-text`;
});

function open(): void {
    isSearchOpen.value = true;
}

function close(): void {
    isSearchOpen.value = false;
}

function enter(): void {
    if (!hasFocus.value) {
        hasFocus.value = true;
        void search.readSources("");
    }
}

function leave(event: FocusEvent): void {
    if (isFocusLeaving(event)) {
        hasFocus.value = false;
        close();
    }
}

/**
 * Searches in one type of record, or in all when none is given, and gives the box its focus back.
 */
function choose(source: PaletteSourceData | null): void {
    search.searchWithin(source);
    field.value?.focus();

    if (hasWords.value) {
        open();
    }
}

/**
 * Opens a hit's page; a hit whose record is gone says so and leaves the panel on the same search.
 */
function visit(hit: PaletteHitData): void {
    if (hit.href === null) {
        return;
    }

    router.visit(hit.href, {
        onSuccess: () => close(),
        onHttpException: () => {
            unavailable.value = true;

            return false;
        },
    });
}

/**
 * Enter in the box opens the active result, or the direct open when none is active yet, so a complete reference opens
 * with one Enter.
 */
function run(): void {
    const direct = search.answer.value?.directOpen ?? null;

    if (results.value?.activeId === null && direct !== null) {
        visit(direct);

        return;
    }

    results.value?.press("Enter");
}

function move(step: 1 | -1): void {
    if (!hasWords.value) {
        return;
    }

    open();
    results.value?.press(step === 1 ? "ArrowDown" : "ArrowUp");
}

function openResult(): void {
    if (!hasWords.value) {
        return;
    }

    open();
    run();
}

watch(search.words, () => {
    unavailable.value = false;

    if (!hasWords.value) {
        close();

        return;
    }

    open();
    search.searchSoon();
});

watch(isSearchOpen, (isOpen) => {
    if (!isOpen) {
        search.cancel();

        return;
    }

    unavailable.value = false;

    if (!tooShort.value) {
        search.searchSoon();
    }
});
</script>

<template>
    <div class="relative w-72" @focusin="enter" @focusout="leave">
        <SearchField
            ref="field"
            v-model="search.words.value"
            inset
            :label="shell.searchLabel"
            :placeholder="placeholder"
            :expanded="isSearchOpen"
            :controls="panelId"
            :active-descendant="results?.activeId ?? undefined"
            @move="move"
            @run="openResult"
            @close="close"
        >
            <template v-if="isFilterShown" #end>
                <Menu :label="filterLabel" :trigger-class="filterClass" @opened="close">
                    <template #trigger>
                        <Icon name="filter" :size="13" />
                        <template v-if="within !== null">
                            <span aria-hidden="true" class="absolute top-0.5 right-0.5 size-1.5 rounded-full bg-brand" data-filter-mark />
                        </template>
                    </template>
                    <MenuGroup :label="shell.searchInLabel">
                        <MenuItem radio :checked="within === null" @click="choose(null)">
                            <template #leading><Icon name="records" :size="13" /></template>
                            {{ shell.allRecordsLabel }}
                        </MenuItem>
                        <MenuSeparator />
                        <template v-for="source in search.sources.value" :key="source.key">
                            <MenuItem radio :checked="within?.key === source.key" @click="choose(source)">
                                <template #leading><Icon :name="source.icon" :size="13" /></template>
                                {{ source.label }}
                            </MenuItem>
                        </template>
                    </MenuGroup>
                </Menu>
            </template>
        </SearchField>
        <Popover
            v-model:open="isSearchOpen"
            :label="shell.searchResultsLabel"
            :anchor="field?.anchor ?? null"
            align="right"
            :width="512"
            keeps-focus
        >
            <div :id="panelId" role="region" :aria-label="shell.searchResultsLabel" class="flex max-h-[70dvh] flex-col p-1.5">
                <template v-if="within !== null">
                    <div class="flex items-center gap-2 px-2 py-1.5 text-small text-text-3" data-filter-line>
                        {{ shell.searchingOnlyLabel }}
                        <Button variant="bordered" size="small" :aria-label="shell.removeFilterLabel" @click="choose(null)">
                            {{ within.label }}
                            <Icon name="close" :size="11" />
                        </Button>
                    </div>
                </template>
                <template v-if="tooShort">
                    <p role="status" class="px-3 py-2 text-small text-text-3">
                        {{ shell.searchHint }}
                        <template v-for="hint in search.answer.value?.hints ?? []" :key="hint">
                            <span class="ml-1 text-text-2">{{ hint }}</span>
                        </template>
                    </p>
                </template>
                <template v-else>
                    <SearchPaletteResults
                        ref="results"
                        :search="search"
                        :unavailable="unavailable"
                        @open="visit"
                        @search-all="choose(null)"
                    />
                </template>
            </div>
        </Popover>
    </div>
</template>
