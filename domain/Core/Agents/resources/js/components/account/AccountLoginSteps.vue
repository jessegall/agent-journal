<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Field from "@components/form/Field.vue";
import NumberedStep from "@components/list/NumberedStep.vue";
import DeviceCodeSteps from "./DeviceCodeSteps.vue";
import { translate } from "@shared/translate";
import { code as loginCodeRoute } from "@generated/routes/accounts/logins";
import type { AddAccountDialog, AddAccountDialogData } from "@generated/types/agents";

/**
 * The steps of a sign-in that waits for the user: the code to enter on the provider's page, or the
 * link to that page and the code it gives.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    dialog: AddAccountDialogData;
    login: AddAccountDialog["logins"][number];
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
        <template v-if="login.challengeCode">
            <DeviceCodeSteps :dialog="dialog" :code="login.challengeCode" :address="login.challengeUrl" />
        </template>
        <template v-else>
            <NumberedStep :number="1" :title="dialog.signInStepTitle" :line="dialog.signInStepLine">
                <template v-if="login.challengeUrl">
                    <SecondaryButton :href="login.challengeUrl" class="self-start" data-open-sign-in>
                        {{ translate("agents.frontend.account_login.open_again") }}
                    </SecondaryButton>
                </template>
            </NumberedStep>
            <NumberedStep :number="2" :title="dialog.codeStepTitle" :line="dialog.codeHint">
                <form :id="formId" @submit.prevent="sendCode">
                    <Field
                        v-model="codeForm.code"
                        :label="dialog.codeLabel"
                        :placeholder="dialog.codeLabel"
                        :error="codeForm.errors.code"
                        size="lg"
                        is-label-hidden
                    />
                </form>
            </NumberedStep>
        </template>
    </ol>
</template>
