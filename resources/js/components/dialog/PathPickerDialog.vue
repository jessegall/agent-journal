<script setup lang="ts">
import { computed, ref } from "vue";
import Button from "@components/button/Button.vue";
import Dialog from "@components/dialog/Dialog.vue";
import Spinner from "@components/feedback/Spinner.vue";
import SearchField from "@components/form/SearchField.vue";
import Icon from "@components/icon/Icon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";

/**
 * A dialog that picks one folder from a tree the page loads lazily: opening a folder asks the page for the folders in
 * it, typing asks the page for the folders whose names match, and Select gives the chosen path.
 */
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

const emit = defineEmits<{ expand: [path: string]; search: [words: string]; select: [path: string]; close: [] }>();

const query = ref("");
const expanded = ref(new Set<string>());
const picked = ref<string | null>(null);

type TreeItem = { kind: "folder" | "loading" | "empty"; path: string; depth: number; isOpen: boolean };

const isSearching = computed(() => query.value.trim() !== "" && props.matches !== null);
const tops = computed(() => (isSearching.value ? (props.matches ?? []) : (props.children[props.rootPath] ?? [])));
const items = computed(() => tops.value.flatMap((path) => itemsOf(path, 0)));
const isRootLoading = computed(() => !isSearching.value && props.loadingPaths.includes(props.rootPath));
const isNoMatch = computed(() => isSearching.value && tops.value.length === 0);

function itemsOf(path: string, depth: number): TreeItem[] {
    const isOpen = expanded.value.has(path);
    const item: TreeItem = { kind: "folder", path, depth, isOpen };

    if (!isOpen) return [item];

    return [item, ...innerItemsOf(path, depth + 1)];
}

function innerItemsOf(path: string, depth: number): TreeItem[] {
    const inner = props.children[path];

    if (inner === undefined) return [{ kind: "loading", path, depth, isOpen: false }];
    if (inner.length === 0) return [{ kind: "empty", path, depth, isOpen: false }];

    return inner.flatMap((child) => itemsOf(child, depth));
}

function nameOf(path: string): string {
    return (
        path
            .split("/")
            .filter((segment) => segment !== "")
            .pop() ?? path
    );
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
    emit("search", words);
}
</script>

<template>
    <Dialog :open="open" :title="title" size="lg" @close="emit('close')">
        <div class="flex flex-col gap-3 px-4 py-3.5" data-path-picker>
            <SearchField
                v-model="query"
                :label="searchLabel"
                :placeholder="searchLabel"
                :search-delay="250"
                @search="search"
            />
            <p class="text-small text-text-3" data-path-picker-root>{{ isSearching ? matchesLabel : rootLabel }}</p>
            <div class="h-72 overflow-y-auto rounded-card border border-border" role="tree" :aria-label="rootLabel">
                <template v-if="isRootLoading">
                    <p class="flex items-center gap-2 px-3 py-2 text-small text-text-3"><Spinner />{{ loadingText }}</p>
                </template>
                <template v-else-if="isNoMatch">
                    <p class="px-3 py-2 text-small text-text-3" data-path-picker-no-match>{{ noMatchText }}</p>
                </template>
                <template v-for="item in items" :key="`${item.kind}-${item.path}`">
                    <SwitchCase :value="item.kind">
                        <template #folder>
                            <button
                                type="button"
                                role="treeitem"
                                :aria-expanded="item.isOpen"
                                :aria-selected="picked === item.path"
                                class="flex w-full items-center gap-1.5 py-1.5 pr-3 text-left text-field text-text hover:bg-hover"
                                :class="{ 'bg-selected': picked === item.path }"
                                :style="{ paddingLeft: `${12 + item.depth * 16}px` }"
                                :title="item.path"
                                data-path-picker-folder
                                @click="choose(item.path)"
                            >
                                <span class="text-text-3 transition-transform" :class="{ 'rotate-90': item.isOpen }"
                                    ><Icon name="chevron" :size="12"
                                /></span>
                                <span class="text-text-2"><Icon name="folder" :size="14" /></span>
                                <span class="min-w-0 truncate">{{ nameOf(item.path) }}</span>
                            </button>
                        </template>
                        <template #loading>
                            <p
                                class="flex items-center gap-2 py-1.5 text-small text-text-3"
                                :style="{ paddingLeft: `${28 + item.depth * 16}px` }"
                            >
                                <Spinner />{{ loadingText }}
                            </p>
                        </template>
                        <template #empty>
                            <p
                                class="py-1.5 text-small text-text-3"
                                :style="{ paddingLeft: `${28 + item.depth * 16}px` }"
                            >
                                {{ emptyText }}
                            </p>
                        </template>
                    </SwitchCase>
                </template>
            </div>
        </div>
        <template #footer>
            <span class="min-w-0 flex-1 truncate font-mono text-small text-text-2" data-path-picker-chosen>{{
                picked ?? noChosenText
            }}</span>
            <Button variant="ghost" @click="emit('close')">{{ cancelLabel }}</Button>
            <Button
                variant="primary"
                :disabled="picked === null"
                data-path-picker-select
                @click="picked !== null && emit('select', picked)"
                >{{ selectLabel }}</Button
            >
        </template>
    </Dialog>
</template>
