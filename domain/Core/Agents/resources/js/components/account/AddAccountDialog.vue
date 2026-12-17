<script setup lang="ts">
import { ref } from "vue";
import Dialog from "@components/dialog/Dialog.vue";
import DialogTitle from "@components/dialog/DialogTitle.vue";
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
    connectedAccounts: AccountsIndexPage["connectedAccounts"];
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
            <div class="flex items-center gap-2.5">
                <DialogTitle>{{ addAccount.title }}</DialogTitle>
                <StepBars :count="progress.count" :step="progress.step" />
            </div>
        </template>
        <AccountSignIn
            :dialog="addAccount"
            :logins="accountLogins"
            :connected-accounts="connectedAccounts"
            @step="(step, count) => (progress = { step, count })"
            @done="emit('close')"
        />
    </Dialog>
</template>
