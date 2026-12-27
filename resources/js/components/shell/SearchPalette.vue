<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref, useId, useTemplateRef, watch } from "vue";
import Dialog from "@components/dialog/Dialog.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import Input from "@components/form/Input.vue";
import ListBox from "@components/list/ListBox.vue";
import type { MenuTarget } from "@shared/menuTarget";
import { useMenuHost } from "@shared/useContextMenu";
import SearchResultItem from "@components/shell/SearchResultItem.vue";
import { useSearchResults } from "@/composables/useSearchResults";
import { useShellOverlays } from "@/composables/useShellOverlays";
import type { SearchResultData, ShellData } from "@/generated/types/all";

/**
 * The search palette, a dialog opened from the topbar or with Control or Command and K. It is only a box to type in, until
 * its words list the records every domain found: Up and Down move the active one, Enter or a click opens its page.
 */

// ----------[ Setup ]----------

defineProps<{
    shell: ShellData;
}>();

const LIST_ID = `search-${useId()}`;

// ----------[ State ]----------

const list = useTemplateRef<InstanceType<typeof ListBox>>("list");
const activeId = ref<string | null>(null);

// ----------[ Composables ]----------

const { isSearchOpen } = useShellOverlays();
const { words, results, isLoading, isTooShort, reset } = useSearchResults();
const menuHost = useMenuHost();

// ----------[ Watchers ]----------

watch(results, () => (activeId.value = null));
watch(menuHost.chosenTarget, closeAfterChoice);

watch(isSearchOpen, (isOpen) => {
    if (!isOpen) {
        reset();
    }
});

// ----------[ Methods ]----------

function resultId(index: number): string {
    return `${LIST_ID}-${index}`;
}

function close(): void {
    isSearchOpen.value = false;
}

function open(result: SearchResultData): void {
    close();
    router.visit(result.address);
}

function press(event: KeyboardEvent): void {
    const isMenuKey = event.key === "ContextMenu" || (event.key === "F10" && event.shiftKey);

    if (isMenuKey) return openActiveMenu(event);

    if (event.key === "ArrowDown" || event.key === "ArrowUp" || event.key === "Enter") {
        list.value?.controlKeys(event);
    }
}

function openActiveMenu(event: KeyboardEvent): void {
    const active = activeId.value === null ? null : document.getElementById(activeId.value);
    const mark = active?.dataset.contextMenu;

    if (!active || !mark || !(event.target instanceof HTMLElement)) return;

    event.preventDefault();
    event.stopPropagation();

    const box = active.getBoundingClientRect();

    menuHost.open({ mark, element: active, opener: event.target }, { left: box.left, top: box.bottom });
}

function closeAfterChoice(target: MenuTarget | null): void {
    if (target?.element.closest("[data-search-palette]")) close();
}
</script>

<template>
    <Dialog
        :open="isSearchOpen"
        :title="shell.searchLabel"
        :header="false"
        initial-focus="[data-search-input]"
        @close="close"
    >
        <div class="flex flex-col" data-search-palette @keydown="press">
            <div class="px-4" :class="{ 'border-b border-line': !isTooShort }">
                <Input
                    v-model="words"
                    bare
                    data-search-input
                    data-focus-on-dialog
                    type="search"
                    autocomplete="off"
                    :aria-label="shell.searchLabel"
                    :aria-controls="isTooShort ? undefined : LIST_ID"
                    :aria-activedescendant="activeId ?? undefined"
                    :placeholder="shell.searchLabel"
                    class="h-13 w-full text-title"
                />
            </div>
            <template v-if="!isTooShort">
                <ListBox
                    :id="LIST_ID"
                    ref="list"
                    v-model:active-id="activeId"
                    size="bare"
                    :label="shell.searchResultsLabel"
                    :aria-busy="isLoading"
                    class="max-h-[60dvh] overflow-y-auto"
                >
                    <template v-if="results.length === 0 && !isLoading">
                        <EmptyState density="compact" :title="shell.noResultsLabel" />
                    </template>
                    <template v-for="(result, index) in results" :key="result.key">
                        <SearchResultItem
                            :id="resultId(index)"
                            :result="result"
                            :selected="resultId(index) === activeId"
                            @open="open(result)"
                            @hover="activeId = resultId(index)"
                        />
                    </template>
                </ListBox>
            </template>
        </div>
    </Dialog>
</template>
