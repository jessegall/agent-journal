<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref, useId, useTemplateRef, watch } from "vue";
import Dialog from "@components/dialog/Dialog.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import Input from "@components/form/Input.vue";
import ListBox from "@components/list/ListBox.vue";
import ListItem from "@components/list/ListItem.vue";
import { useSearchResults } from "@/composables/useSearchResults";
import { useShellOverlays } from "@/composables/useShellOverlays";
import type { SearchResultData, ShellData } from "@/generated/types/all";

/**
 * The search palette, a dialog opened from the topbar or with Control or Command and K: words typed in its box list the
 * records every domain found, its ListBox moves the active one with Up and Down, and Enter or a click opens its page.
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

// ----------[ Watchers ]----------

watch(results, () => (activeId.value = null));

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
    if (event.key === "ArrowDown" || event.key === "ArrowUp" || event.key === "Enter") {
        list.value?.controlKeys(event);
    }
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
        <div class="flex flex-col" @keydown="press">
            <div class="border-b border-line p-2">
                <Input
                    v-model="words"
                    data-search-input
                    type="search"
                    autocomplete="off"
                    :aria-label="shell.searchLabel"
                    :aria-controls="LIST_ID"
                    :aria-activedescendant="activeId ?? undefined"
                    :placeholder="shell.searchLabel"
                    class="w-full"
                />
            </div>
            <ListBox
                :id="LIST_ID"
                ref="list"
                v-model:active-id="activeId"
                size="bare"
                :label="shell.searchResultsLabel"
                :aria-busy="isLoading"
                class="max-h-[60dvh] overflow-y-auto"
            >
                <template v-if="isTooShort">
                    <EmptyState density="compact" :title="shell.searchHint" />
                </template>
                <template v-else-if="results.length === 0 && !isLoading">
                    <EmptyState density="compact" :title="shell.noResultsLabel" />
                </template>
                <template v-for="(result, index) in results" :key="result.key">
                    <ListItem
                        :id="resultId(index)"
                        variant="two"
                        option
                        :selected="resultId(index) === activeId"
                        @click="open(result)"
                        @mouseenter="activeId = resultId(index)"
                    >
                        <template #title>{{ result.title }}</template>
                        <template v-if="result.line" #subline>{{ result.line }}</template>
                    </ListItem>
                </template>
            </ListBox>
        </div>
    </Dialog>
</template>
