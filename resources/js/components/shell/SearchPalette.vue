<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import Dialog from "@components/dialog/Dialog.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import Input from "@components/form/Input.vue";
import ListItem from "@components/list/ListItem.vue";
import { useSearchResults } from "@/composables/useSearchResults";
import { useShellOverlays } from "@/composables/useShellOverlays";
import type { SearchResultData, ShellData } from "@/generated/types/all";

/**
 * The search palette, a dialog opened from the topbar or with Control or Command and K: words typed in its box list the
 * records every domain found, Up and Down choose one, and Enter or a click opens its page.
 */
defineProps<{ shell: ShellData }>();

const { isSearchOpen } = useShellOverlays();
const { words, results, isLoading, isTooShort, reset } = useSearchResults();
const active = ref(0);

watch(results, () => (active.value = 0));
watch(isSearchOpen, (isOpen) => {
    if (!isOpen) {
        reset();
    }
});

function close(): void {
    isSearchOpen.value = false;
}

function open(result: SearchResultData): void {
    close();
    router.visit(result.address);
}

function move(step: 1 | -1): void {
    active.value = Math.min(Math.max(active.value + step, 0), results.value.length - 1);
}

function press(event: KeyboardEvent): void {
    const chosen = results.value[active.value];

    if (event.key === "ArrowDown" || event.key === "ArrowUp") {
        event.preventDefault();
        move(event.key === "ArrowDown" ? 1 : -1);
    }

    if (event.key === "Enter" && chosen !== undefined) {
        event.preventDefault();
        open(chosen);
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
                    :placeholder="shell.searchLabel"
                    class="w-full"
                />
            </div>
            <div
                class="max-h-[60dvh] overflow-y-auto"
                role="listbox"
                :aria-label="shell.searchResultsLabel"
                :aria-busy="isLoading"
            >
                <template v-if="isTooShort">
                    <EmptyState density="compact" :title="shell.searchHint" />
                </template>
                <template v-else-if="results.length === 0 && !isLoading">
                    <EmptyState density="compact" :title="shell.noResultsLabel" />
                </template>
                <template v-for="(result, index) in results" :key="result.key">
                    <ListItem
                        variant="two"
                        option
                        :selected="index === active"
                        @click="open(result)"
                        @mouseenter="active = index"
                    >
                        <template #title>{{ result.title }}</template>
                        <template v-if="result.line !== null" #subline>{{ result.line }}</template>
                    </ListItem>
                </template>
            </div>
        </div>
    </Dialog>
</template>
