<script setup lang="ts">
import { computed } from "vue";
import WaitingState from "@components/feedback/WaitingState.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { AddAccountDialog, AddAccountDialogData } from "@generated/types/agents";
import { translate } from "@shared/translate";
import OutcomeNotice from "../feedback/OutcomeNotice.vue";
import AccountLoginSteps from "./AccountLoginSteps.vue";

/**
 * A sign-in at the provider: starting, failed, or waiting with its link and the code to give or to enter.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    dialog: AddAccountDialogData;
    login: AddAccountDialog["logins"][number] | undefined;
    didNotStart?: boolean;
    formId: string;
}>();

const NOT_STARTED = translate("agents.frontend.account_login.not_started");

const isSending = defineModel<boolean>("isSending", { required: true });
const isCodeSent = defineModel<boolean>("isCodeSent", { required: true });

// ----------[ Computed ]----------

const stage = computed(() => {
    if (props.didNotStart) return "failed";
    if (!props.login || props.login.status === "starting") return "starting";
    if (props.login.status === "failed" || props.login.status === "cancelled") return "failed";

    return isCodeSent.value && props.login.status === "waiting" ? "connecting" : "signingIn";
});
</script>

<template>
    <SwitchCase :value="stage">
        <template #starting>
            <WaitingState :text="dialog.startingText" />
        </template>
        <template #connecting>
            <WaitingState :text="dialog.connectingText" data-connecting />
        </template>
        <template #failed>
            <OutcomeNotice tone="danger" role="alert" :title="dialog.failedTitle">
                {{ didNotStart ? NOT_STARTED : login?.failure }}
            </OutcomeNotice>
        </template>
        <template #signingIn>
            <template v-if="login">
                <AccountLoginSteps
                    :dialog="dialog"
                    :login="login"
                    :form-id="formId"
                    @sending="isSending = $event"
                    @sent="isCodeSent = true"
                />
            </template>
        </template>
    </SwitchCase>
</template>
