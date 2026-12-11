<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import Button from "@components/button/Button.vue";
import AlertDialog from "@components/dialog/AlertDialog.vue";
import Icon from "@components/icon/Icon.vue";
import type { ChatStopData } from "@generated/types/chat";

/**
 * Stops the chat's agent while it works, once asked whether to: the agent ends its turn at its next step.
 */
const props = defineProps<{ stop: ChatStopData }>();

const isAsking = ref(false);

function confirmStop(): void {
    isAsking.value = false;
    router.post(props.stop.url, {}, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <Button variant="bordered" size="small" data-chat-stop @click="isAsking = true">{{ stop.label }}</Button>
    <AlertDialog :open="isAsking" :title="stop.title" :description="stop.text" @close="isAsking = false">
        <template #mark><Icon name="stop" :size="16" /></template>
        <template #footer>
            <Button variant="ghost" data-chat-stop-cancel @click="isAsking = false">{{ stop.cancelLabel }}</Button>
            <Button variant="danger-solid" data-chat-stop-confirm @click="confirmStop">{{ stop.confirmLabel }}</Button>
        </template>
    </AlertDialog>
</template>
