<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import PathPickerDialog from "@components/dialog/PathPickerDialog.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import FieldNote from "@components/form/FieldNote.vue";
import { usePageError } from "@shared/usePageError";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { FolderSetupPage } from "@generated/types/projects";

/**
 * The step that chooses the project's folder: the picker reads the machine's folders through the system bridge a
 * folder at a time, and Select connects the chosen folder; the command way runs one command in the folder instead.
 */

// ----------[ Setup ]----------

const props = defineProps<
    Required<Omit<FolderSetupPage, "folderListing" | "folderMatches">> &
        Pick<FolderSetupPage, "folderListing" | "folderMatches">
>();

// ----------[ State ]----------

const isPicking = ref(false);
const children = ref<Record<string, string[]>>({});
const loadingPaths = ref<string[]>([]);
const failure = ref<string | null>(null);
const searchedWords = ref("");

// ----------[ Composables ]----------

const connectError = usePageError("folder");

// ----------[ Computed ]----------

const matches = computed(() =>
    searchedWords.value === "" || props.folderMatches === undefined ? null : props.folderMatches.folders,
);

const shownFailure = computed(() => failure.value ?? connectError.value ?? null);

// ----------[ Methods ]----------

function choose(option: { choice: string }): void {
    if (option.choice === "command") {
        router.post(props.commandHref);

        return;
    }

    openPicker();
}

function openPicker(): void {
    failure.value = null;
    children.value = {};
    isPicking.value = true;
    expand(props.homeFolder);
}

function expand(path: string): void {
    loadingPaths.value = [...loadingPaths.value, path];
    router.reload({
        only: ["folderListing"],
        data: { path },
        preserveErrors: true,
        preserveUrl: true,
        onSuccess: () => keepListing(path),
        onFinish: () => (loadingPaths.value = loadingPaths.value.filter((loading) => loading !== path)),
    });
}

function keepListing(path: string): void {
    const listing = props.folderListing;

    if (listing === undefined || listing.path !== path) return;
    if (listing.failure !== null) {
        isPicking.value = false;
        failure.value = listing.failure;

        return;
    }

    children.value = { ...children.value, [path]: listing.folders };
}

function search(words: string): void {
    searchedWords.value = words.trim();
    if (searchedWords.value === "") return;

    router.reload({
        only: ["folderMatches"],
        data: { words: searchedWords.value },
        preserveErrors: true,
        preserveUrl: true,
    });
}

function connect(folder: string): void {
    isPicking.value = false;
    router.post(props.connectHref, { folder }, { preserveState: true });
}
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" @option="choose">
        <template v-if="!isBridgeOn">
            <NoteBox data-bridge-note>{{ bridgeNote }}</NoteBox>
        </template>
        <template v-if="shownFailure">
            <div class="flex flex-col gap-2" data-folder-failure>
                <FieldNote tone="error" role="alert">{{ shownFailure }}</FieldNote>
                <SecondaryButton size="small" class="self-start" data-folder-try-again @click="openPicker">
                    {{ tryAgainLabel }}
                </SecondaryButton>
            </div>
        </template>
        <PathPickerDialog
            :open="isPicking"
            :title="pickerTitle"
            :root-path="homeFolder"
            :root-label="rootLabel"
            :children="children"
            :loading-paths="loadingPaths"
            :matches="matches"
            :matches-label="folderMatches?.label ?? ''"
            :no-match-text="folderMatches?.noMatchText ?? ''"
            :search-label="searchLabel"
            :loading-text="loadingText"
            :empty-text="emptyText"
            :no-chosen-text="noChosenText"
            :select-label="selectLabel"
            :cancel-label="cancelLabel"
            @expand="expand"
            @search="search"
            @select="connect"
            @close="isPicking = false"
        />
    </SetupStepPageLayout>
</template>
