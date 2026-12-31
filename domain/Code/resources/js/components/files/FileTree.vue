<script setup lang="ts">
import { computed, nextTick, ref, useTemplateRef, watch } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import LoadingText from "@components/feedback/LoadingText.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import { translate } from "@shared/translate";
import type { CodeAnswerData, CodeFolderData } from "@generated/types/code";
import { folderOf, treeLines, type TreeLine } from "../../fileTree";
import { refusalWords } from "../../refusalWords";
import RefusalState from "../RefusalState.vue";
import FileTreeLine from "./FileTreeLine.vue";

/**
 * The files of a project as a tree that reads a folder when it opens. The arrow keys walk through it: right opens a
 * folder, left closes it or goes to the one above.
 */

// ----------[ Types ]----------

type Entry = Extract<TreeLine, { type: "folder" | "file" }>;

// ----------[ Setup ]----------

const props = defineProps<{
    folders: string[];
    current: string | null;
    read: (path: string) => CodeAnswerData | undefined;
    otherFolder?: CodeFolderData;
}>();

const emit = defineEmits<{
    toggle: [folder: string];
    open: [file: string];
    retry: [folder: string];
}>();

const NOTE_INDENT = 26;
const STEP = 14;

// ----------[ State ]----------

const list = useTemplateRef<HTMLElement>("list");
const focused = ref<string | null>(null);

// ----------[ Computed ]----------

const lines = computed(() => treeLines("", (path) => props.folders.includes(path), props.read));
const entries = computed(() => lines.value.filter(isEntry));
const root = computed(() => props.read(""));
const rootRefusal = computed(() => (root.value?.folder == null ? (root.value?.refusal ?? null) : null));

const focusable = computed(() => {
    const known = [focused.value, props.current].find((path) => entries.value.some((entry) => entry.path === path));

    return known ?? entries.value[0]?.path;
});

// ----------[ Watchers ]----------

watch(() => [props.current, entries.value.length], showCurrent, { flush: "post", immediate: true });

// ----------[ Methods ]----------

function isEntry(line: TreeLine): line is Entry {
    return line.type === "folder" || line.type === "file";
}

function choose(entry: Entry): void {
    focused.value = entry.path;

    if (entry.type === "folder") emit("toggle", entry.path);
    else if (!entry.isPrivate) emit("open", entry.path);
}

function elementOf(path: string | null): HTMLElement | null {
    return path === null ? null : (list.value?.querySelector(`[data-path="${CSS.escape(path)}"]`) ?? null);
}

function showCurrent(): void {
    elementOf(props.current)?.scrollIntoView({ block: "nearest" });
}

async function focus(path: string | undefined): Promise<void> {
    if (path === undefined) return;

    focused.value = path;
    await nextTick();
    elementOf(path)?.focus();
}

function walk(event: KeyboardEvent): void {
    const place = entries.value.findIndex(({ path }) => path === focusable.value);
    const entry = entries.value[place];

    if (entry === undefined) return;

    const isOpenFolder = entry.type === "folder" && entry.isOpen;

    const steps: Record<string, () => void> = {
        ArrowDown: () => void focus(entries.value[place + 1]?.path),
        ArrowUp: () => void focus(entries.value[place - 1]?.path),
        Home: () => void focus(entries.value[0]?.path),
        End: () => void focus(entries.value.at(-1)?.path),
        ArrowRight: () => {
            if (isOpenFolder) void focus(entries.value[place + 1]?.path);
            else if (entry.type === "folder") choose(entry);
        },
        ArrowLeft: () => {
            if (isOpenFolder) choose(entry);
            else if (entry.depth > 0) void focus(folderOf(entry.path));
        },
    };

    if (!(event.key in steps)) return;

    event.preventDefault();
    steps[event.key]();
}
</script>

<template>
    <template v-if="root === undefined">
        <SkeletonLines class="px-3 py-2" :count="8" :label="translate('code.frontend.files.label')" />
    </template>
    <template v-else-if="rootRefusal !== null">
        <RefusalState density="panel" :refusal="rootRefusal" type="folder">
            <template v-if="rootRefusal !== 'preparing'" #actions>
                <SecondaryButton class="mt-3" @click="emit('retry', '')">
                    {{ translate("code.frontend.file.try_again") }}
                </SecondaryButton>
                <template v-if="otherFolder">
                    <SecondaryButton class="mt-3" :href="otherFolder.address" data-other-folder>
                        {{ otherFolder.label }}
                    </SecondaryButton>
                </template>
            </template>
        </RefusalState>
    </template>
    <template v-else>
        <div
            ref="list"
            role="tree"
            class="h-full overflow-y-auto px-1.5 pb-3"
            scroll-region
            scroll-stays
            :aria-label="translate('code.frontend.files.label')"
            data-file-tree
            @keydown="walk"
        >
            <template v-for="line in lines" :key="line.key">
                <template v-if="isEntry(line)">
                    <FileTreeLine
                        :line="line"
                        :is-current="line.path === current"
                        :is-focusable="line.path === focusable"
                        @choose="choose(line)"
                    />
                </template>
                <template v-else>
                    <div
                        class="flex min-h-6 items-center text-small text-text-3"
                        :style="{ paddingLeft: `${NOTE_INDENT + line.depth * STEP}px` }"
                    >
                        <template v-if="line.type === 'loading'">
                            <LoadingText :text="translate('core.frontend.reading.loading')" />
                        </template>
                        <template v-else-if="line.type === 'refused'">
                            {{ refusalWords(line.refusal, "folder").title }}
                        </template>
                        <template v-else>
                            {{
                                line.type === "cut"
                                    ? translate("code.frontend.files.cut", { count: line.count })
                                    : translate("code.frontend.files.empty")
                            }}
                        </template>
                    </div>
                </template>
            </template>
        </div>
    </template>
</template>
