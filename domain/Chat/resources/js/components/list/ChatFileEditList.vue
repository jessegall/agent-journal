<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { computed, onMounted, reactive, ref, shallowRef, watch } from "vue";
import { keepStoredJson, readStoredJson } from "@shared/browserStorage";
import ChatEditedFile from "./ChatEditedFile.vue";
import type { ChatEditedFileData, ChatFileEditDetailsData } from "@generated/types/chat";

/**
 * The expandable files changed by a chat's agent, in the order they are given.
 */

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

const needed = computed(() =>
    props.files.filter(
        (file) => isOpen(file) && details.get(file.path)?.editKey !== file.editKey && !failed.has(file.editKey),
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
        if (ready.value && !loading.value && needed.value.length > 0) loadDetails(needed.value);
    },
    { flush: "post" },
);

// An edit can get its lines after its file was named, under the same key, so an open row reads it again.
watch(
    () => props.files,
    (files, previous) => {
        for (const file of files) {
            const before = previous.find((other) => other.editKey === file.editKey);

            if (before && (before.added !== file.added || before.removed !== file.removed)) {
                details.delete(file.path);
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

function isOpen(file: ChatEditedFileData): boolean {
    return choices.value.get(file.path) ?? props.openByDefault;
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
    const next = new Map(choices.value);
    next.set(file.path, open);
    choices.value = next;
    failed.delete(file.editKey);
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

            const rows = props.fileEditDetails as ChatFileEditDetailsData[] | undefined;
            for (const row of rows ?? []) details.set(row.path, row);
        },
        onFinish: () => {
            if (scope !== storageKey.value) return;

            for (const file of files) {
                if (details.get(file.path)?.editKey !== file.editKey) failed.add(file.editKey);
            }
            loading.value = false;
        },
    });
}
</script>

<template>
    <ol class="min-w-0 border-t border-line" data-chat-file-edits>
        <template v-for="file in files" :key="file.path">
            <ChatEditedFile
                :file="file"
                :open="isOpen(file)"
                :details="details.get(file.path)"
                :failed="failed.has(file.editKey)"
                :shows-whole-file="showsWholeFile"
                @update:open="setOpen(file, $event)"
                @retry="failed.delete(file.editKey)"
            />
        </template>
    </ol>
</template>
