<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Dialog from "@components/dialog/Dialog.vue";

/**
 * Asks before the agent's session ends; only while the agent works it says that ending stops it. Cancel is focused
 * first, and a refused end stays in the dialog with its reason.
 */
defineProps<{ agentName: string; isWorking: boolean; isPending: boolean; refusal: string | null }>();

const emit = defineEmits<{ confirm: []; close: [] }>();
</script>

<template>
    <Dialog
        :open="true"
        :title="`End ${agentName}'s session?`"
        size="sm"
        :flush="!isWorking && !refusal"
        initial-focus="[data-cancel-end]"
        @close="!isPending && emit('close')"
    >
        <template v-if="isWorking">
            <p class="text-body text-text">{{ agentName }} is working; this stops it.</p>
        </template>
        <template v-if="refusal">
            <p class="text-small text-danger" role="alert">{{ refusal }}</p>
        </template>
        <template #footer>
            <Button variant="ghost" :disabled="isPending" data-cancel-end @click="emit('close')">Cancel</Button>
            <Button variant="danger" :pending="isPending" data-confirm-end @click="emit('confirm')">{{
                isPending ? "Ending…" : "End session"
            }}</Button>
        </template>
    </Dialog>
</template>
