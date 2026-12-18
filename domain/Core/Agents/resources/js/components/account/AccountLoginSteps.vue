<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import CopyButton from "@components/button/CopyButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Field from "@components/form/Field.vue";
import NumberedStep from "@components/list/NumberedStep.vue";
import { code as loginCodeRoute } from "@generated/routes/accounts/logins";
import type { AddAccountDialogData, AccountsIndexPage } from "@generated/types/agents";

/**
 * The steps of a sign-in that waits for the user: the link to the provider, then the code to give there or to enter here.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    dialog: AddAccountDialogData;
    login: AccountsIndexPage["accountLogins"][number];
    formId: string;
}>();

const emit = defineEmits<{
    sending: [isSending: boolean];
    sent: [];
}>();

// ----------[ State ]----------

const codeForm = useForm({
    code: "",
});

// ----------[ Methods ]----------

function sendPastedCode(event: ClipboardEvent): void {
    const code = event.clipboardData?.getData("text").trim();

    if (!code) return;

    event.preventDefault();
    codeForm.code = code;
    sendCode();
}

function sendCode(): void {
    codeForm.post(loginCodeRoute(props.login.id).url, {
        preserveScroll: true,
        onStart: () => emit("sending", true),
        onSuccess: () => emit("sent"),
        onFinish: () => emit("sending", false),
    });
}
</script>

<template>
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
                <form :id="formId" @submit.prevent="sendCode">
                    <Field
                        v-model="codeForm.code"
                        :label="dialog.codeLabel"
                        :placeholder="dialog.codeLabel"
                        :error="codeForm.errors.code"
                        size="lg"
                        is-label-hidden
                        @paste="sendPastedCode"
                    />
                </form>
            </NumberedStep>
        </template>
    </ol>
</template>
