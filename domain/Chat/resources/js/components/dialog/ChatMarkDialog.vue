<script setup lang="ts">
import Dialog from "@components/dialog/Dialog.vue";
import { dateTime } from "@shared/format";
import type { ChatEntryData } from "@generated/types/chat";

/**
 * A chat mark opened: what happened as its title, when it happened, and each of its details under its label.
 */
defineProps<{ mark: ChatEntryData; whenLabel: string }>();
const emit = defineEmits<{ close: [] }>();
</script>

<template>
    <Dialog :open="true" :title="mark.text" size="sm" @close="emit('close')">
        <dl class="flex flex-col gap-3 text-body" data-chat-mark-dialog>
            <div class="flex flex-col gap-0.5">
                <dt class="text-small text-text-3">{{ whenLabel }}</dt>
                <dd class="text-text">{{ dateTime(mark.at) }}</dd>
            </div>
            <template v-for="detail in mark.details" :key="detail.label">
                <div class="flex flex-col gap-0.5" data-chat-mark-detail>
                    <dt class="text-small text-text-3">{{ detail.label }}</dt>
                    <dd class="wrap-anywhere whitespace-pre-wrap text-text">{{ detail.value }}</dd>
                </div>
            </template>
        </dl>
    </Dialog>
</template>
