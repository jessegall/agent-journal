<script setup lang="ts">
import CopyButton from "@components/button/CopyButton.vue";
import { useForm } from "@inertiajs/vue3";
import OutcomeText from "@components/feedback/OutcomeText.vue";
import NumberedStep from "@components/list/NumberedStep.vue";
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
const isCodeSent = defineModel<boolean>("isCodeSent", { required: true });

// ----------[ State ]----------

const codeForm = useForm({
    code: "",
});

// ----------[ Methods ]----------

function sendPastedCode(loginId: string, event: ClipboardEvent): void {
    const code = event.clipboardData?.getData("text").trim();

    if (!code) return;

    event.preventDefault();
    codeForm.code = code;
    sendCode(loginId);
}

function sendCode(loginId: string): void {
    codeForm.post(loginCodeRoute(loginId).url, {
        preserveScroll: true,
        onStart: () => (isSending.value = true),
        onSuccess: () => (isCodeSent.value = true),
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
    <template v-else-if="isCodeSent && login.status === 'waiting'">
        <CenteredState class="text-center" role="status" data-connecting>
            <Spinner size="lg" class="text-brand" />
            <OutcomeText>{{ dialog.connectingText }}</OutcomeText>
        </CenteredState>
    </template>
    <template v-else-if="login.status === 'failed'">
        <OutcomeNotice tone="danger" role="alert" :title="dialog.failedTitle">
            {{ login.failure }}
        </OutcomeNotice>
    </template>
    <template v-else>
        <ol class="m-0 flex flex-1 list-none flex-col gap-5 p-0" data-account-login>
            <NumberedStep :number="1" :title="dialog.signInStepTitle" :line="dialog.signInStepLine">
                <template v-if="login.challengeUrl">
                    <SecondaryButton :href="login.challengeUrl" class="self-start" data-open-sign-in>
                        {{ dialog.openLinkLabel }}
                    </SecondaryButton>
                </template>
            </NumberedStep>
            <template v-if="login.challengeCode">
                <NumberedStep :number="2" :title="dialog.deviceCodeText">
                    <div class="flex items-center gap-2">
                        <p class="font-mono text-title tracking-[0.2em] text-text" data-device-code>
                            {{ login.challengeCode }}
                        </p>
                        <CopyButton :text="login.challengeCode" data-copy-device-code />
                    </div>
                    <div class="flex items-center gap-2 text-small text-text-3">
                        <Spinner />
                        {{ dialog.waitingText }}
                    </div>
                </NumberedStep>
            </template>
            <template v-else>
                <NumberedStep :number="2" :title="dialog.codeStepTitle" :line="dialog.codeHint">
                    <form :id="formId" @submit.prevent="sendCode(login.id)">
                        <Field
                            v-model="codeForm.code"
                            :label="dialog.codeLabel"
                            :placeholder="dialog.codeLabel"
                            :error="codeForm.errors.code"
                            size="lg"
                            is-label-hidden
                            @paste="sendPastedCode(login.id, $event)"
                        />
                    </form>
                </NumberedStep>
            </template>
        </ol>
    </template>
</template>
