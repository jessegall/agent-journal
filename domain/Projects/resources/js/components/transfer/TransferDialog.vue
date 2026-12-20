<script setup lang="ts">
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import TerminalCommand from "@components/display/TerminalCommand.vue";
import type { TransferViewData } from "@generated/types/projects";
import { translate } from "@shared/translate";
import TransferFileList from "./TransferFileList.vue";

/**
 * The newest transfer of one direction between the linked machine and the journal: the command to run on the machine,
 * and each file it would move with the action that chooses it or leaves it out.
 */

// ----------[ Setup ]----------

defineProps<{
    content?: TransferViewData;
}>();

const emit = defineEmits<{
    close: [];
}>();

const CLOSE = translate("projects.frontend.transfer.transfer_dialog.close");
const COPY = translate("projects.frontend.transfer.transfer_dialog.copy");
const COPIED = translate("projects.frontend.transfer.transfer_dialog.copied");
</script>

<template>
    <OpenedDialog :title="content?.title" :close-label="CLOSE" body-height="tall">
        <template v-if="content">
            <div class="space-y-4 px-4 pt-3.5 pb-4" data-transfer>
                <p class="text-body text-text-3" v-text="content.line" />
                <TerminalCommand :command="content.command" :copy-label="COPY" :copied-label="COPIED" />
                <TransferFileList :choices="content.choices" :unsupported="content.unsupported" />
            </div>
        </template>
    </OpenedDialog>
</template>
