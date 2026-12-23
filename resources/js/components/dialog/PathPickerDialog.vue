<script setup lang="ts">
import LoadingText from "@components/feedback/LoadingText.vue";
import type { FolderTreeEntry } from "@components/dialog/folderTree";
import FolderTreeItem from "@components/dialog/FolderTreeItem.vue";
import { computed, ref, watch } from "vue";
import Dialog from "@components/dialog/Dialog.vue";
import DialogTitle from "@components/dialog/DialogTitle.vue";
import SearchField from "@components/form/SearchField.vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";

/**
 * A dialog that picks one folder from a tree the page loads lazily: opening a folder asks the page for the folders in
 * it, typing asks the page for the folders whose names match, and Select gives the chosen path.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    open: boolean;
    title: string;
    rootPath: string;
    rootLabel: string;
    children: Record<string, string[]>;
    loadingPaths: string[];
    matches: string[] | null;
    matchesLabel: string;
    noMatchText: string;
    searchLabel: string;
    loadingText: string;
    emptyText: string;
    noChosenText: string;
    selectLabel: string;
    cancelLabel: string;
}>();

const emit = defineEmits<{
    expand: [path: string];
    search: [words: string];
    select: [path: string];
    close: [];
}>();

// ----------[ State ]----------

const query = ref("");
const expanded = ref(new Set<string>());
const picked = ref<string | null>(null);

// ----------[ Computed ]----------

const isSearching = computed(() => query.value.trim() !== "" && props.matches !== null);
const tops = computed(() => (isSearching.value ? (props.matches ?? []) : (props.children[props.rootPath] ?? [])));
const items = computed(() => tops.value.flatMap((path) => itemsOf(path, 0)));
const isRootLoading = computed(() => !isSearching.value && props.loadingPaths.includes(props.rootPath));
const isPickedShown = computed(() => items.value.some((item) => item.path === picked.value));
const isNoMatch = computed(() => isSearching.value && tops.value.length === 0);

// ----------[ Watchers ]----------

watch(() => props.open, startOver);

// ----------[ Methods ]----------

function startOver(): void {
    query.value = "";
    expanded.value = new Set();
    picked.value = null;
}

function itemsOf(path: string, depth: number): FolderTreeEntry[] {
    const isOpen = expanded.value.has(path);
    const item: FolderTreeEntry = { kind: "folder", path, depth, isOpen };

    if (!isOpen) return [item];

    return [item, ...innerItemsOf(path, depth + 1)];
}

function innerItemsOf(path: string, depth: number): FolderTreeEntry[] {
    const inner = props.children[path];

    if (inner === undefined) return [{ kind: "loading", path, depth, isOpen: false }];
    if (inner.length === 0) return [{ kind: "empty", path, depth, isOpen: false }];

    return inner.flatMap((child) => itemsOf(child, depth));
}

function choose(path: string): void {
    picked.value = path;
    const next = new Set(expanded.value);

    if (next.has(path)) {
        next.delete(path);
    } else {
        next.add(path);
        if (props.children[path] === undefined) emit("expand", path);
    }

    expanded.value = next;
}

function search(words: string): void {
    expanded.value = new Set();
    picked.value = null;
    emit("search", words);
}
</script>

<template>
    <Dialog :open="open" :title="title" size="lg" @close="emit('close')">
        <template #header>
            <DialogTitle class="sr-only">{{ title }}</DialogTitle>
            <SearchField
                v-model="query"
                plain
                class="[&_input]:text-title [&_input]:font-semibold"
                :label="searchLabel"
                :placeholder="title"
                :search-delay="250"
                data-focus-on-dialog
                @search="search"
            />
        </template>
        <div class="mx-3 mt-2.5 border-y border-line" data-path-picker>
            <p class="px-3 pt-2 text-small text-text-3" data-path-picker-root>
                {{ isSearching ? matchesLabel : rootLabel }}
            </p>
            <div class="h-72 overflow-y-auto py-1.5" role="tree" :aria-label="rootLabel">
                <template v-if="isRootLoading">
                    <LoadingText class="px-3 py-2" :text="loadingText" />
                </template>
                <template v-else-if="isNoMatch">
                    <p class="px-3 py-2 text-small text-text-3" data-path-picker-no-match>{{ noMatchText }}</p>
                </template>
                <template v-for="item in items" :key="`${item.kind}-${item.path}`">
                    <FolderTreeItem
                        :entry="item"
                        :is-picked="picked === item.path"
                        :note="item.kind === 'empty' ? emptyText : loadingText"
                        @choose="choose(item.path)"
                    />
                </template>
            </div>
        </div>
        <template #footer>
            <span class="min-w-0 flex-1 truncate text-body text-text-2" data-path-picker-chosen>
                {{ picked ?? noChosenText }}
            </span>
            <GhostButton @click="emit('close')">{{ cancelLabel }}</GhostButton>
            <PrimaryButton
                :disabled="!isPickedShown"
                data-path-picker-select
                @click="isPickedShown && picked !== null && emit('select', picked)"
            >
                {{ selectLabel }}
            </PrimaryButton>
        </template>
    </Dialog>
</template>
