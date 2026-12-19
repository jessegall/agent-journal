<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import PathPickerDialog from "@components/dialog/PathPickerDialog.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import FieldNote from "@components/form/FieldNote.vue";
import SetupStepBody from "@components/layout/SetupStepBody.vue";
import type { AddProjectStepPageLayout, FolderPickerData } from "@generated/types/projects";
import { useFolderPicker } from "../../composables/useFolderPicker";
import { usePageError } from "@shared/usePageError";

/**
 * The step that chooses the project's folder, in the setup and in the add project dialog: the picker reads the
 * machine's folders through the system bridge a folder at a time, and Choose connects the chosen folder; the command
 * way runs one command in the folder instead.
 */

// ----------[ Types ]----------

type StepLayout = NonNullable<AddProjectStepPageLayout["layout"]>;

// ----------[ Setup ]----------

const props = defineProps<{
    layout: StepLayout;
    folder: FolderPickerData;
    connectHref: string;
    commandHref: string;
    connectedHref: string;
    commandStepHref: string;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const picker = useFolderPicker();
const connectError = usePageError("folder");

// ----------[ Computed ]----------

const shownFailure = computed(() => picker.failure.value ?? connectError.value ?? null);

// ----------[ Methods ]----------

function choose(option: { choice: string }): void {
    if (option.choice === "command") {
        useForm({ next: props.commandStepHref }).post(props.commandHref);

        return;
    }

    picker.open(props.folder.homeFolder);
}

function connect(folder: string): void {
    picker.close();
    useForm({ folder, next: props.connectedHref }).post(props.connectHref, { preserveState: true });
}
</script>

<template>
    <div class="p-5">
        <SetupStepBody :layout="layout" @option="choose">
            <template v-if="!folder.isBridgeOn && folder.isBridgeOffered">
                <NoteBox data-bridge-note>{{ folder.bridgeNote }}</NoteBox>
            </template>
            <template v-if="shownFailure">
                <div class="flex flex-col gap-2" data-folder-failure>
                    <FieldNote tone="error" role="alert">{{ shownFailure }}</FieldNote>
                    <SecondaryButton
                        size="small"
                        class="self-start"
                        data-folder-try-again
                        @click="picker.open(folder.homeFolder)"
                    >
                        {{ folder.tryAgainLabel }}
                    </SecondaryButton>
                </div>
            </template>
            <PathPickerDialog
                :open="picker.isPicking.value"
                :title="folder.pickerTitle"
                :root-path="folder.homeFolder"
                :root-label="folder.rootLabel"
                :children="picker.children.value"
                :loading-paths="picker.loadingPaths.value"
                :matches="picker.matches.value"
                :matches-label="picker.matchesLabel.value"
                :no-match-text="picker.noMatchText.value"
                :search-label="folder.searchLabel"
                :loading-text="folder.loadingText"
                :empty-text="folder.emptyText"
                :no-chosen-text="folder.noChosenText"
                :select-label="folder.selectLabel"
                :cancel-label="folder.cancelLabel"
                @expand="picker.expand"
                @search="picker.search"
                @select="connect"
                @close="picker.close"
            />
        </SetupStepBody>
    </div>
</template>
