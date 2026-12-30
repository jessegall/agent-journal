<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { computed, onMounted, reactive, ref, shallowRef, watch } from "vue";
import { keepStoredJson, readStoredJson } from "@shared/browserStorage";
import ChatEditedFile from "./ChatEditedFile.vue";
import ChatGitMove from "./ChatGitMove.vue";
import type { ChatEditedFileData, ChatFileEditDetailsData, ChatGitMoveData } from "@generated/types/chat";

/**
 * The expandable files changed by a chat's agent, in the order they are given, with those a Git command brought in
 * together under one row.
 */

// ----------[ Types ]----------

type Row =
    | { key: string; move: null; file: ChatEditedFileData }
    | { key: string; move: ChatGitMoveData; files: ChatEditedFileData[] };

// ----------[ Setup ]----------

const props = defineProps<{
    files: ChatEditedFileData[];
    openByDefault: boolean;
    showsWholeFile: boolean;
}>();

// ----------[ State ]----------

const choices = shallowRef(new Map<string, boolean>());
const details = reactive(new Map<string, ChatFileEditDetailsData>());
const failed = reactive(new Set<string>());
const ready = ref(false);
const loading = ref(false);

// ----------[ Composables ]----------

const page = usePage<{ fileEditDetails?: ChatFileEditDetailsData[] }>();

// ----------[ Computed ]----------

const storageKey = computed(() => `journal.file-edits:${page.url.split(/[?#]/, 1)[0]}`);

const rows = computed(() => {
    const listed: Row[] = [];
    const moves = new Map<string, ChatEditedFileData[]>();

    for (const file of props.files) {
        const move = file.gitMove;

        if (!move) {
            listed.push({ key: file.path, move: null, file });
            continue;
        }

        const files = moves.get(move.call);

        if (files) {
            files.push(file);
            continue;
        }

        const started = [file];
        moves.set(move.call, started);
        listed.push({ key: `git:${move.call}`, move, files: started });
    }

    return listed;
});

const needed = computed(() =>
    props.files.filter(
        (file) =>
            isShown(file) &&
            isOpen(file) &&
            details.get(keyOf(file))?.editKey !== file.editKey &&
            !failed.has(file.editKey),
    ),
);

// ----------[ Watchers ]----------

watch(storageKey, () => {
    readChoices();
    details.clear();
    failed.clear();
    loading.value = false;
});

watch(
    [needed, ready, loading],
    () => {
        const canLoad = ready.value && !loading.value;

        if (canLoad && needed.value.length > 0) loadDetails(needed.value);
    },
    { flush: "post" },
);

// An edit can get its lines after its file was named, under the same key, so an open row reads it again.
watch(
    () => props.files,
    (files, previous) => {
        for (const file of files) {
            const before = previous.find((other) => other.editKey === file.editKey);

            const isCountedAnew = before && (before.added !== file.added || before.removed !== file.removed);

            if (isCountedAnew) {
                details.delete(keyOf(file));
                failed.delete(file.editKey);
            }
        }
    },
);

// ----------[ Lifecycle ]----------

onMounted(() => {
    readChoices();
    ready.value = true;
});

// ----------[ Methods ]----------

function keyOf(file: ChatEditedFileData): string {
    return file.gitMove ? `${file.gitMove.call}|${file.path}` : file.path;
}

function isOpen(file: ChatEditedFileData): boolean {
    return choices.value.get(keyOf(file)) ?? props.openByDefault;
}

function isShown(file: ChatEditedFileData): boolean {
    return !file.gitMove || isMoveOpen(file.gitMove);
}

function isMoveOpen(move: ChatGitMoveData): boolean {
    return choices.value.get(`git:${move.call}`) ?? false;
}

function readChoices(): void {
    choices.value =
        readStoredJson("session", storageKey.value, (value) => {
            if (!value || typeof value !== "object") return null;

            return new Map(
                Object.entries(value).filter((entry): entry is [string, boolean] => typeof entry[1] === "boolean"),
            );
        }) ?? new Map();
}

function setOpen(file: ChatEditedFileData, open: boolean): void {
    failed.delete(file.editKey);
    keepChoice(keyOf(file), open);
}

function keepChoice(key: string, open: boolean): void {
    const next = new Map(choices.value);
    next.set(key, open);
    choices.value = next;
    keepStoredJson("session", storageKey.value, Object.fromEntries(next));
}

function loadDetails(files: ChatEditedFileData[]): void {
    const scope = storageKey.value;
    const keys = files.map((file) => file.editKey);
    loading.value = true;

    router.reload({
        only: ["fileEditDetails"],
        data: { fileEdits: keys.join(",") },
        preserveErrors: true,
        preserveUrl: true,
        onSuccess: ({ props }) => {
            if (scope !== storageKey.value) return;

            const read = props.fileEditDetails as ChatFileEditDetailsData[] | undefined;

            const rows = read ?? [];

            for (const row of rows) {
                const file = files.find((other) => other.editKey === row.editKey);

                if (file) details.set(keyOf(file), row);
            }
        },
        onFinish: () => {
            if (scope !== storageKey.value) return;

            for (const file of files) {
                if (details.get(keyOf(file))?.editKey !== file.editKey) failed.add(file.editKey);
            }
            loading.value = false;
        },
    });
}
</script>

<template>
    <ol class="min-w-0 border-t border-line" data-chat-file-edits>
        <template v-for="row in rows" :key="row.key">
            <template v-if="row.move">
                <ChatGitMove
                    :move="row.move"
                    :count="row.files.length"
                    :open="isMoveOpen(row.move)"
                    @update:open="keepChoice(row.key, $event)"
                >
                    <template v-for="file in row.files" :key="file.path">
                        <ChatEditedFile
                            :file="file"
                            :open="isOpen(file)"
                            :details="details.get(keyOf(file))"
                            :failed="failed.has(file.editKey)"
                            :shows-whole-file="showsWholeFile"
                            @update:open="setOpen(file, $event)"
                            @retry="failed.delete(file.editKey)"
                        />
                    </template>
                </ChatGitMove>
            </template>
            <template v-else>
                <ChatEditedFile
                    :file="row.file"
                    :open="isOpen(row.file)"
                    :details="details.get(keyOf(row.file))"
                    :failed="failed.has(row.file.editKey)"
                    :shows-whole-file="showsWholeFile"
                    @update:open="setOpen(row.file, $event)"
                    @retry="failed.delete(row.file.editKey)"
                />
            </template>
        </template>
    </ol>
</template>
