<script setup lang="ts">
import Dialog from "@components/dialog/Dialog.vue";
import ChatShellSegments from "../list/ChatShellSegments.vue";
import { dateTime } from "@shared/format";
import type { ChatEntryData } from "@generated/types/chat";

/**
 * A chat mark opened: what happened as its title, when it happened, each of its details under its label, and how long
 * each segment of a shell call ran.
 */

// ----------[ Setup ]----------

defineProps<{
    mark: ChatEntryData;
    whenLabel: string;
    segmentsLabel: string;
}>();

const emit = defineEmits<{
    close: [];
}>();
</script>

<template>
    <Dialog :open="true" :title="mark.text" size="sm" @close="emit('close')">
        <dl class="flex flex-col gap-3 px-4 py-3.5 text-body" data-chat-mark-dialog>
            <div class="flex flex-col gap-0.5">
                <dt class="text-small text-text-3">{{ whenLabel }}</dt>
                <dd class="text-text">{{ dateTime(mark.at) }}</dd>
            </div>
            <template v-for="detail in mark.details" :key="detail.label">
                <div class="flex flex-col gap-0.5" data-chat-mark-detail>
                    <dt class="text-small text-text-3">{{ detail.label }}</dt>
                    <dd class="wrap-anywhere whitespace-pre-wrap text-text" v-text="detail.value" />
                </div>
            </template>
            <template v-if="mark.segments.length > 0">
                <div class="flex flex-col gap-1">
                    <dt class="text-small text-text-3">{{ segmentsLabel }}</dt>
                    <dd><ChatShellSegments :segments="mark.segments" /></dd>
                </div>
            </template>
        </dl>
    </Dialog>
</template>
