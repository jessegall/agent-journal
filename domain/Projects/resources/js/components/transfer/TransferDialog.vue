<script setup lang="ts">
import { computed } from "vue";
import ReadingDialog from "@components/dialog/ReadingDialog.vue";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import type { ProjectTransfersData } from "@generated/types/projects";
import { translate } from "@shared/translate";
import TransferFileList from "./TransferFileList.vue";

/**
 * The newest transfer of one direction between the linked machine and the journal: the command to run on the machine,
 * and each file it would move with the action that chooses it or leaves it out.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    direction: string;
    transfers?: ProjectTransfersData;
}>();

const emit = defineEmits<{
    close: [];
}>();

const READING = translate("projects.frontend.transfer.transfer_dialog.reading");
const CLOSE = translate("projects.frontend.transfer.transfer_dialog.close");
const COPY = translate("projects.frontend.transfer.transfer_dialog.copy");
const COPIED = translate("projects.frontend.transfer.transfer_dialog.copied");

// ----------[ Computed ]----------

const transfer = computed(() =>
    props.transfers?.transfers.find((candidate) => candidate.direction === props.direction),
);
</script>

<template>
    <ReadingDialog
        :title="transfer?.title ?? READING"
        only="transfers"
        :waiting-text="READING"
        :close-label="CLOSE"
        @close="emit('close')"
    >
        <template v-if="transfer">
            <div class="space-y-4 px-5 py-4" data-transfer>
                <p class="text-body text-text-3" v-text="transfer.line" />
                <TerminalCommand :command="transfer.command" :copy-label="COPY" :copied-label="COPIED" />
                <TransferFileList :choices="transfer.choices" :unsupported="transfer.unsupported" />
            </div>
        </template>
    </ReadingDialog>
</template>
