<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed } from "vue";
import PathPickerDialog from "@components/dialog/PathPickerDialog.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import FieldNote from "@components/form/FieldNote.vue";
import { usePageError } from "@shared/usePageError";
import { useFolderPicker } from "@shared/useFolderPicker";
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

// ----------[ Composables ]----------

const picker = useFolderPicker();
const connectError = usePageError("folder");

// ----------[ Computed ]----------

const shownFailure = computed(() => picker.failure.value ?? connectError.value ?? null);

// ----------[ Methods ]----------

function choose(option: { choice: string }): void {
    if (option.choice === "command") {
        router.post(props.commandHref);

        return;
    }

    picker.open(props.homeFolder);
}

function connect(folder: string): void {
    picker.close();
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
                <SecondaryButton size="small" class="self-start" data-folder-try-again @click="picker.open(homeFolder)">
                    {{ tryAgainLabel }}
                </SecondaryButton>
            </div>
        </template>
        <PathPickerDialog
            :open="picker.isPicking.value"
            :title="pickerTitle"
            :root-path="homeFolder"
            :root-label="rootLabel"
            :children="picker.children.value"
            :loading-paths="picker.loadingPaths.value"
            :matches="picker.matches.value"
            :matches-label="picker.matchesLabel.value"
            :no-match-text="picker.noMatchText.value"
            :search-label="searchLabel"
            :loading-text="loadingText"
            :empty-text="emptyText"
            :no-chosen-text="noChosenText"
            :select-label="selectLabel"
            :cancel-label="cancelLabel"
            @expand="picker.expand"
            @search="picker.search"
            @select="connect"
            @close="picker.close"
        />
    </SetupStepPageLayout>
</template>
