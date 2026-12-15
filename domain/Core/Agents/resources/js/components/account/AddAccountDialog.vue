<script setup lang="ts">
import { ref } from "vue";
import Dialog from "@components/dialog/Dialog.vue";
import DialogHeader from "@components/dialog/DialogHeader.vue";
import StepBars from "@components/feedback/StepBars.vue";
import AccountSignIn from "./AccountSignIn.vue";
import type { AddAccountDialogData, AccountsIndexPage } from "@generated/types/agents";

/**
 * Signing in to a new account in a dialog. Mount it when it opens, so it starts at the first step.
 */

// ----------[ Setup ]----------

defineProps<{
    addAccount: AddAccountDialogData;
    accountLogins: AccountsIndexPage["accountLogins"];
}>();

defineOptions({
    inheritAttrs: false,
});

const emit = defineEmits<{
    close: [];
}>();

// ----------[ State ]----------

const progress = ref({ step: 1, count: 3 });
</script>

<template>
    <Dialog :open="true" :title="addAccount.title" @close="emit('close')">
        <template #header>
            <DialogHeader :title="addAccount.title" @close="emit('close')">
                <template #trailing>
                    <StepBars :count="progress.count" :step="progress.step" />
                </template>
            </DialogHeader>
        </template>
        <AccountSignIn
            :dialog="addAccount"
            :logins="accountLogins"
            @step="(step, count) => (progress = { step, count })"
            @done="emit('close')"
        />
    </Dialog>
</template>
