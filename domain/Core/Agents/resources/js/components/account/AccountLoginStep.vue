<script setup lang="ts">
import Field from "@components/form/Field.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import AccountLogin from "./AccountLogin.vue";
import type { AddAccountDialogData, AgentsIndexPage } from "@generated/types/agents";

/**
 * Signing in the chosen way: the secret to fill in, or the sign-in at the provider.
 */

// ----------[ Types ]----------

type Provider = AddAccountDialogData["providers"][number];

// ----------[ Setup ]----------

defineProps<{
    dialog: AddAccountDialogData;
    provider: Provider;
    signIn: Provider["signIns"][number];
    login: AgentsIndexPage["accountLogins"][number] | undefined;
    errors: { secret?: string; label?: string };
    formId: string;
}>();

const emit = defineEmits<{
    connect: [];
}>();

const secret = defineModel<string>("secret", { required: true });
const label = defineModel<string>("label", { required: true });
const isSending = defineModel<boolean>("isSending", { required: true });
</script>

<template>
    <div class="flex items-center gap-2 border-b border-line pb-4 text-small text-text-3">
        <DriverIcon :mark="provider.mark" :size="16" class="mr-0.5" />
        {{ provider.mark.label }} ·
        <b class="font-medium text-text">{{ signIn.title }}</b>
        <span class="ml-auto whitespace-nowrap">{{ signIn.aside }}</span>
    </div>
    <template v-if="signIn.secretLabel">
        <form :id="formId" class="flex flex-1 flex-col gap-3" @submit.prevent="emit('connect')">
            <Field v-model="secret" :label="signIn.secretLabel" :hint="signIn.line" :error="errors.secret" secret />
            <Field v-model="label" :label="dialog.nameLabel" :hint="dialog.nameHint" :error="errors.label" />
        </form>
    </template>
    <template v-else>
        <AccountLogin v-model:is-sending="isSending" :dialog="dialog" :login="login" :form-id="formId" />
    </template>
</template>
