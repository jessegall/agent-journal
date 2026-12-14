<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, onMounted } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import OneTimeCommand from "@components/display/OneTimeCommand.vue";
import LoadingText from "@components/feedback/LoadingText.vue";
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
const SHOW = translate("projects.frontend.transfer.transfer_dialog.show");
const COPY = translate("projects.frontend.transfer.transfer_dialog.copy");
const COPIED = translate("projects.frontend.transfer.transfer_dialog.copied");

// ----------[ Computed ]----------

const transfer = computed(() => props.transfers?.transfers.find((candidate) => candidate.direction === props.direction));
const title = computed(() => transfer.value?.title ?? READING);

// ----------[ Lifecycle ]----------

onMounted(() => router.reload({ only: ["transfers"], preserveErrors: true }));
</script>

<template>
    <Dialog open :title="title" @close="emit('close')">
        <div class="space-y-4 px-5 py-4" data-transfer>
            <template v-if="transfer">
                <p class="text-body text-text-3" v-text="transfer.line" />
                <OneTimeCommand :command="transfer.command" :show-label="SHOW" :copy-label="COPY" :copied-label="COPIED" />
                <TransferFileList :choices="transfer.choices" :unsupported="transfer.unsupported" />
            </template>
            <template v-else><LoadingText :text="READING" /></template>
        </div>
        <template #footer>
            <GhostButton @click="emit('close')">{{ CLOSE }}</GhostButton>
        </template>
    </Dialog>
</template>
