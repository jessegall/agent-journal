<script setup lang="ts">
import CopyableText from "@components/display/CopyableText.vue";
import Field from "@components/form/Field.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import AccountLogin from "./AccountLogin.vue";
import type { AddAccountDialogData, AccountsIndexPage } from "@generated/types/agents";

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
    login: AccountsIndexPage["accountLogins"][number] | undefined;
    errors: { secret?: string };
    formId: string;
}>();

const emit = defineEmits<{
    connect: [];
}>();

const secret = defineModel<string>("secret", { required: true });
const isSending = defineModel<boolean>("isSending", { required: true });
const isCodeSent = defineModel<boolean>("isCodeSent", { required: true });
</script>

<template>
    <div class="flex items-center gap-2 border-b border-line px-4 py-3 text-small text-text-3" data-sign-in-head>
        <DriverIcon :mark="provider.mark" :size="16" class="mr-0.5" />
        {{ provider.mark.label }} ·
        <b class="font-medium text-text">{{ signIn.title }}</b>
        <span class="ml-auto whitespace-nowrap">{{ signIn.aside }}</span>
    </div>
    <div class="flex flex-1 flex-col gap-3 px-4 py-3.5">
        <template v-if="signIn.secretLabel">
            <form :id="formId" class="flex flex-1 flex-col gap-3" @submit.prevent="emit('connect')">
                <template v-if="signIn.steps.length">
                    <ol class="list-decimal space-y-1 pl-5 text-field text-text-2" data-sign-in-steps>
                        <template v-for="text in signIn.steps" :key="text">
                            <li>{{ text }}</li>
                        </template>
                    </ol>
                </template>
                <template v-if="signIn.command">
                    <CopyableText :text="signIn.command" />
                </template>
                <Field v-model="secret" :label="signIn.secretLabel" :hint="signIn.line" :error="errors.secret" secret />
            </form>
        </template>
        <template v-else>
            <AccountLogin
                v-model:is-sending="isSending"
                v-model:is-code-sent="isCodeSent"
                :dialog="dialog"
                :login="login"
                :form-id="formId"
            />
        </template>
    </div>
</template>
