<script setup lang="ts">
import { computed, nextTick, ref, useId, useTemplateRef, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import Input from "@components/form/Input.vue";
import ListBox from "@components/list/ListBox.vue";
import SpotlightFilters from "@components/shell/SpotlightFilters.vue";
import SpotlightFooter from "@components/shell/SpotlightFooter.vue";
import SpotlightLead from "@components/shell/SpotlightLead.vue";
import SpotlightLines from "@components/shell/SpotlightLines.vue";
import SpotlightSkeleton from "@components/shell/SpotlightSkeleton.vue";
import { hasCommandKey } from "@shared/hasCommandKey";
import type { MenuTarget } from "@shared/menuTarget";
import { translate } from "@shared/translate";
import { useMenuHost } from "@shared/useContextMenu";
import { useDelayedWork } from "@shared/useDelayedWork";
import { useShortcuts } from "@shared/shortcuts";
import { useShellOverlays } from "@/composables/useShellOverlays";
import { resultsText, useSpotlightRows } from "@/composables/useSpotlightRows";
import { periodName, unfiltered, useSpotlightSearch } from "@/composables/useSpotlightSearch";
import type { SearchOfferData, ShellData } from "@/generated/types/all";

/**
 * The Spotlight, opened from the sidebar or with Control or Command and K: one box to type in that opens every page,
 * setting and record, finds what was said and starts what can be done. Up and Down move, Enter chooses, Tab shows what a
 * record can do, and the filter button or Control or Command and K again narrows the search.
 */

// ----------[ Setup ]----------

defineProps<{
    shell: ShellData;
}>();

const LIST_ID = `spotlight-${useId()}`;
const SLOW_MS = 300;
const NEAR_END = 80;

// ----------[ State ]----------

const list = useTemplateRef<InstanceType<typeof ListBox>>("list");
const filterRow = useTemplateRef<InstanceType<typeof SpotlightFilters>>("filterRow");
const box = useTemplateRef<HTMLElement>("box");
const activeId = ref<string | null>(null);
const isRowAsked = ref(false);
const isSlow = ref(false);

// ----------[ Composables ]----------

const { isSearchOpen } = useShellOverlays();
const menuHost = useMenuHost();
const { words, filters, search, isAnswered, isLoading, isNarrowed, isTooShort, readMore, reset } = useSpotlightSearch();

const { rows, step, isExpanded, isReadingMenu, isNothingFound, read, openMenuOf, goBack } = useSpotlightRows(
    words,
    search,
    isLoading,
    {
        isNarrowed,
        periodName: computed(() => (filters.value.date === null ? "" : periodName(filters.value.date))),
        apply: applyOffer,
    },
    close,
);

const slowness = useDelayedWork(() => (isSlow.value = true), SLOW_MS);

// ----------[ Computed ]----------

const isRowShown = computed(() => step.value === null && (isRowAsked.value || isNarrowed.value));
const isListShown = computed(() => step.value !== null || words.value.trim() !== "");
const isSearching = computed(() => isLoading.value && rows.value.length === 0);

const resultCount = computed(() => {
    const isCounted = isRowShown.value && isAnswered.value && !isTooShort.value && search.value.count > 0;

    return isCounted ? resultsText(search.value.count, search.value.isCountCapped) : null;
});

const status = computed(() => (isSlow.value ? translate("core.frontend.spotlight.searching") : resultCount.value));

// ----------[ Watchers ]----------

watch([words, step, isAnswered, filters], () => void nextTick(activateFirst));
watch(menuHost.chosenTarget, closeAfterChoice);

watch(isLoading, (loading) => {
    slowness.drop();
    isSlow.value = false;

    if (loading) slowness.askFor();
});

watch(isSearchOpen, (isOpen) => {
    if (isOpen) {
        read();

        return;
    }

    goBack();
    reset();
    isRowAsked.value = false;
});

// ----------[ Lifecycle ]----------

useShortcuts(translate("core.frontend.spotlight.label"), [
    { keys: ["Ctrl", "K"], does: translate("core.frontend.spotlight.filters") },
]);

// ----------[ Methods ]----------

function rowId(index: number): string {
    return `${LIST_ID}-${index}`;
}

function activateFirst(): void {
    activeId.value = rows.value.length > 0 ? rowId(0) : null;
}

function close(): void {
    isSearchOpen.value = false;
}

function closeAfterChoice(target: MenuTarget | null): void {
    if (target?.element.closest("[data-spotlight]")) close();
}

function focusField(): void {
    box.value?.querySelector<HTMLElement>("[data-search-input]")?.focus();
}

function openRow(): void {
    isRowAsked.value = true;
    void nextTick(() => filterRow.value?.focusFirst());
}

function toggleRow(): void {
    if (!isRowShown.value) {
        openRow();

        return;
    }

    if (isNarrowed.value) {
        filterRow.value?.focusFirst();

        return;
    }

    isRowAsked.value = false;
    focusField();
}

function applyOffer(offer: SearchOfferData["type"]): void {
    const changes = {
        "all-words": { match: "all" },
        "any-word": { match: "any" },
        "without-date": { date: null },
        cleared: unfiltered(),
    } as const;

    filters.value = { ...filters.value, ...changes[offer] };
    focusField();
}

function takeAwayLast(): void {
    const { date, writer, match } = filters.value;
    const last = date ? { date: null } : writer ? { writer: null } : match !== "phrase" ? { match: "phrase" } : null;

    filters.value = { ...filters.value, ...(last ?? { chat: null }) } as typeof filters.value;
}

function scrolled(event: Event): void {
    const scroller = event.target as HTMLElement;
    const isNearEnd = scroller.scrollTop + scroller.clientHeight >= scroller.scrollHeight - NEAR_END;

    if (isExpanded.value && isNearEnd) readMore();
}

function press(event: KeyboardEvent): void {
    if (hasCommandKey(event) && event.key.toLowerCase() === "k" && step.value === null) {
        event.preventDefault();
        event.stopPropagation();
        openRow();

        return;
    }

    if ((event.target as HTMLElement).closest("[data-popover-panel]") !== null) return;

    const isLeavingStep =
        step.value !== null && (event.key === "Escape" || (event.key === "Backspace" && words.value === ""));

    if (isLeavingStep) {
        event.preventDefault();
        event.stopPropagation();
        goBack();

        return;
    }

    if (event.key === "Backspace" && words.value === "" && isNarrowed.value) {
        event.preventDefault();
        takeAwayLast();

        return;
    }

    if (event.key === "Tab" && !event.shiftKey && step.value === null) {
        openActiveMenu(event);

        return;
    }

    if (["ArrowDown", "ArrowUp", "Enter"].includes(event.key)) list.value?.controlKeys(event);
}

function openActiveMenu(event: KeyboardEvent): void {
    const active = rows.value.find((_, index) => rowId(index) === activeId.value);

    if (active === undefined) return;

    event.preventDefault();

    if (active.mark !== undefined) openMenuOf(active);
}
</script>

<template>
    <Dialog
        :open="isSearchOpen"
        :title="translate('core.frontend.spotlight.label')"
        :header="false"
        initial-focus="[data-search-input]"
        @close="close"
    >
        <div ref="box" class="flex flex-col" data-spotlight @keydown="press">
            <div class="flex items-center gap-2 pr-2.5 pl-4">
                <SpotlightLead :step="step?.name ?? null" :is-slow="isSlow" @back="goBack" />
                <Input
                    v-model="words"
                    bare
                    data-search-input
                    type="search"
                    autocomplete="off"
                    :aria-label="shell.searchLabel"
                    :aria-controls="isListShown ? LIST_ID : undefined"
                    :aria-activedescendant="activeId ?? undefined"
                    :placeholder="shell.searchLabel"
                    class="h-13 min-w-0 flex-1 text-title [&::-webkit-search-cancel-button]:appearance-none"
                />
                <template v-if="!step">
                    <IconButton
                        icon="filter"
                        :label="translate('core.frontend.spotlight.filters')"
                        round
                        :pressed="isRowShown"
                        data-filter-toggle
                        @click="toggleRow"
                    />
                </template>
            </div>
            <template v-if="isRowShown">
                <SpotlightFilters ref="filterRow" v-model="filters" @leave="focusField" />
            </template>
            <template v-if="isListShown">
                <ListBox
                    :id="LIST_ID"
                    ref="list"
                    v-model:active-id="activeId"
                    size="bare"
                    :label="shell.searchResultsLabel"
                    :aria-busy="isLoading || isReadingMenu"
                    class="max-h-[60dvh] overflow-y-auto border-t border-line p-2"
                    @scroll="scrolled"
                >
                    <template v-if="isNothingFound">
                        <EmptyState density="compact" :title="translate('core.frontend.spotlight.nothing_found')" />
                    </template>
                    <template v-else-if="isSearching"><SpotlightSkeleton /></template>
                    <SpotlightLines
                        :rows="rows"
                        :active-id="activeId"
                        :id-prefix="LIST_ID"
                        :typed="words"
                        @hover="activeId = $event"
                    />
                </ListBox>
                <SpotlightFooter :status="status" />
            </template>
        </div>
    </Dialog>
</template>
