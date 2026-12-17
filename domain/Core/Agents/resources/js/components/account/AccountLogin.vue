<script setup lang="ts">
import CopyButton from "@components/button/CopyButton.vue";
import { useForm } from "@inertiajs/vue3";
import OutcomeText from "@components/feedback/OutcomeText.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Field from "@components/form/Field.vue";
import CenteredState from "@components/layout/CenteredState.vue";
import OutcomeNotice from "../feedback/OutcomeNotice.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { code as loginCodeRoute } from "@generated/routes/accounts/logins";
import type { AddAccountDialogData, AccountsIndexPage } from "@generated/types/agents";

/**
 * A sign-in at the provider: starting, failed, or waiting with its link and the code to give or to enter.
 */

// ----------[ Setup ]----------

defineProps<{
    dialog: AddAccountDialogData;
    login: AccountsIndexPage["accountLogins"][number] | undefined;
    formId: string;
}>();

const isSending = defineModel<boolean>("isSending", { required: true });

// ----------[ State ]----------

const codeForm = useForm({
    code: "",
});

// ----------[ Methods ]----------

function sendCode(loginId: string): void {
    codeForm.post(loginCodeRoute(loginId).url, {
        preserveScroll: true,
        onStart: () => (isSending.value = true),
        onSuccess: () => codeForm.reset(),
        onFinish: () => (isSending.value = false),
    });
}
</script>

<template>
    <template v-if="!login || login.status === 'starting'">
        <CenteredState class="text-center" role="status">
            <Spinner size="lg" class="text-brand" />
            <OutcomeText>{{ dialog.startingText }}</OutcomeText>
        </CenteredState>
    </template>
    <template v-else-if="login.status === 'failed'">
        <OutcomeNotice tone="danger" role="alert" :title="dialog.failedTitle">
            {{ login.failure }}
        </OutcomeNotice>
    </template>
    <template v-else>
        <div class="flex flex-1 flex-col gap-3" data-account-login>
            <template v-if="login.challengeUrl">
                <SecondaryButton :href="login.challengeUrl" class="self-start" data-open-sign-in>
                    {{ dialog.openLinkLabel }}
                </SecondaryButton>
            </template>
            <template v-if="login.challengeCode">
                <p class="text-field text-text-2">{{ dialog.deviceCodeText }}</p>
                <div class="flex items-center gap-2">
                    <p class="font-mono text-title tracking-[0.2em] text-text" data-device-code>
                        {{ login.challengeCode }}
                    </p>
                    <CopyButton :text="login.challengeCode" data-copy-device-code />
                </div>
                <OutcomeText>{{ dialog.waitingText }}</OutcomeText>
            </template>
            <template v-else>
                <form :id="formId" class="flex flex-col gap-3" @submit.prevent="sendCode(login.id)">
                    <Field
                        v-model="codeForm.code"
                        :label="dialog.codeLabel"
                        :hint="dialog.codeHint"
                        :error="codeForm.errors.code"
                    />
                </form>
            </template>
        </div>
    </template>
</template>
