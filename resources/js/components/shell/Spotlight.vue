<script setup lang="ts">
import { computed, nextTick, ref, useId, useTemplateRef, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import Input from "@components/form/Input.vue";
import Icon from "@components/icon/Icon.vue";
import ListBox from "@components/list/ListBox.vue";
import KeyboardKey from "@components/text/KeyboardKey.vue";
import SpotlightItem from "@components/shell/SpotlightItem.vue";
import type { MenuTarget } from "@shared/menuTarget";
import { translate } from "@shared/translate";
import { useMenuHost } from "@shared/useContextMenu";
import { useSearchResults } from "@/composables/useSearchResults";
import { useShellOverlays } from "@/composables/useShellOverlays";
import { useSpotlightRows } from "@/composables/useSpotlightRows";
import type { ShellData } from "@/generated/types/all";

/**
 * The Spotlight, opened from the sidebar or with Control or Command and K: one box to type in that opens every page,
 * setting and record and starts what can be done. Up and Down move, Enter chooses, Tab shows what a record can do.
 */

// ----------[ Setup ]----------

defineProps<{
    shell: ShellData;
}>();

const LIST_ID = `spotlight-${useId()}`;

// ----------[ State ]----------

const list = useTemplateRef<InstanceType<typeof ListBox>>("list");
const activeId = ref<string | null>(null);

// ----------[ Composables ]----------

const { isSearchOpen } = useShellOverlays();
const menuHost = useMenuHost();
const { words, results, isLoading, reset } = useSearchResults();
const { rows, step, isReadingMenu, isNothingFound, read, openMenuOf, goBack } = useSpotlightRows(
    words,
    results,
    isLoading,
    close,
);

// ----------[ Computed ]----------

const isListShown = computed(() => step.value !== null || words.value.trim() !== "");

// ----------[ Watchers ]----------

watch([words, step, () => rows.value.length], () => void nextTick(activateFirst));
watch(menuHost.chosenTarget, closeAfterChoice);

watch(isSearchOpen, (isOpen) => {
    if (isOpen) {
        read();

        return;
    }

    goBack();
    reset();
});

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

/** Closes once something is chosen from the menu of one of its lines. */
function closeAfterChoice(target: MenuTarget | null): void {
    if (target?.element.closest("[data-spotlight]")) close();
}

function press(event: KeyboardEvent): void {
    const isLeavingStep =
        step.value !== null && (event.key === "Escape" || (event.key === "Backspace" && words.value === ""));

    if (isLeavingStep) {
        event.preventDefault();
        event.stopPropagation();
        goBack();

        return;
    }

    if (event.key === "Tab" && !event.shiftKey && step.value === null) {
        openActiveMenu(event);

        return;
    }

    if (["ArrowDown", "ArrowUp", "Enter"].includes(event.key)) list.value?.controlKeys(event);
}

/** Tab keeps the typing in the box, and opens the menu of the active line when it has one. */
function openActiveMenu(event: KeyboardEvent): void {
    const active = rows.value.find((_, index) => rowId(index) === activeId.value);

    event.preventDefault();

    if (active?.mark !== undefined) openMenuOf(active);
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
        <div class="flex flex-col" data-spotlight @keydown="press">
            <div class="flex items-center gap-2 px-4" :class="{ 'border-b border-line': isListShown }">
                <template v-if="step">
                    <IconButton icon="back" :label="translate('core.frontend.spotlight.back')" @click="goBack" />
                    <span class="max-w-1/2 flex-none truncate rounded-control bg-sel px-2 py-1 text-field text-text">
                        {{ step.name }}
                    </span>
                </template>
                <template v-else><Icon name="search" :size="16" class="flex-none text-text-3" /></template>
                <Input
                    v-model="words"
                    bare
                    data-search-input
                    data-focus-on-dialog
                    type="search"
                    autocomplete="off"
                    :aria-label="shell.searchLabel"
                    :aria-controls="isListShown ? LIST_ID : undefined"
                    :aria-activedescendant="activeId ?? undefined"
                    :placeholder="shell.searchLabel"
                    class="h-13 min-w-0 flex-1 text-title"
                />
            </div>
            <template v-if="isListShown">
                <ListBox
                    :id="LIST_ID"
                    ref="list"
                    v-model:active-id="activeId"
                    size="bare"
                    :label="shell.searchResultsLabel"
                    :aria-busy="isLoading || isReadingMenu"
                    class="max-h-[60dvh] overflow-y-auto p-2"
                >
                    <template v-if="isNothingFound">
                        <EmptyState density="compact" :title="translate('core.frontend.spotlight.nothing_found')" />
                    </template>
                    <template v-for="(row, index) in rows" :key="`${index}-${row.name}`">
                        <SpotlightItem
                            :id="rowId(index)"
                            :name="row.name"
                            :is-naming="row.isNaming"
                            :typed="words"
                            :place="row.place"
                            :icon="row.icon"
                            :mark="row.mark"
                            :is-active="rowId(index) === activeId"
                            :is-dangerous="row.isDangerous"
                            @choose="row.choose()"
                            @hover="activeId = rowId(index)"
                        />
                    </template>
                </ListBox>
                <div class="flex gap-4 border-t border-line px-4 py-2 text-small text-text-3 max-[760px]:hidden">
                    <span class="flex items-center gap-1.5">
                        <KeyboardKey variant="lined" decorative>↵</KeyboardKey>
                        {{ translate("core.frontend.spotlight.open") }}
                    </span>
                    <span class="flex items-center gap-1.5">
                        <KeyboardKey variant="lined" decorative>
                            {{ translate("core.frontend.spotlight.escape") }}
                        </KeyboardKey>
                        {{ translate("core.frontend.spotlight.close") }}
                    </span>
                </div>
            </template>
        </div>
    </Dialog>
</template>
