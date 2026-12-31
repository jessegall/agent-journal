<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, ref, useId, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { reloadProps } from "@shared/partialReloads";
import { useStepFooter } from "@shared/stepFooter";
import { translate } from "@shared/translate";
import type { AddAccountDialog, AddAccountDialogData } from "@generated/types/agents";
import { useAccountSignIn } from "./useAccountSignIn";
import AccountCards from "./AccountCards.vue";
import AccountChoice from "./AccountChoice.vue";
import AccountConnected from "./AccountConnected.vue";
import AccountLogin from "./AccountLogin.vue";

/**
 * Signs in to a new account in three steps: choose the provider and how to sign in, sign in, and see it connected. It
 * follows the sign-in the address names, so each tab has its own. Signing in to an account again starts at once.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    dialog: AddAccountDialogData;
    logins: AddAccountDialog["logins"];
    connectedAccounts: AddAccountDialog["connectedAccounts"];
    asCards?: boolean;
}>();

const emit = defineEmits<{
    done: [];
    step: [step: number, count: number];
}>();

const STEPS = ["choose", "login", "connected"] as const;
const FORM_ID = `add-account-${useId()}`;

// ----------[ State ]----------

const isSendingCode = ref(false);

const nameForm = useForm({
    label: "",
});

// ----------[ Composables ]----------

const { isInDialog } = useStepFooter();

const {
    step,
    provider,
    chosen,
    login,
    isCodeSent,
    isConnected,
    isUnstarted,
    isOver,
    startWithChoice,
    tryAgain,
    chooseAgain,
} = useAccountSignIn(props);

// ----------[ Computed ]----------

const shownStep = computed(() => (isConnected.value ? "connected" : step.value));
const connectedAccount = computed(() => props.connectedAccounts[0] ?? null);
const isConnecting = computed(() => isCodeSent.value && login.value?.status === "waiting");

const nextStep = computed(() => {
    if (shownStep.value === "connected") return "finish";
    if (shownStep.value === "choose") return "continue";
    if (isOver.value) return "tryAgain";

    return login.value?.status === "waiting" && login.value.challengeCode === null ? "sendCode" : "none";
});

// ----------[ Watchers ]----------

watch(shownStep, (shown) => emit("step", STEPS.indexOf(shown) + 1, STEPS.length), { immediate: true });
watch(() => connectedAccount.value?.label, fillName, { immediate: true });

watch(isConnected, (connected) => {
    if (!connected) return;

    reloadProps({ only: ["accounts"] });

    if (props.dialog.isRenewal || props.asCards) emit("done");
});

// ----------[ Methods ]----------

function signInWith(value: string): void {
    provider.value = value;
    startWithChoice();
}

function fillName(label: string | undefined): void {
    if (label && !nameForm.label) nameForm.label = label;
}

function finish(): void {
    const account = connectedAccount.value;

    if (!account || nameForm.label === account.label) {
        emit("done");

        return;
    }

    nameForm.post(account.renameUrl, { preserveScroll: true, onSuccess: () => emit("done") });
}
</script>

<template>
    <div class="flex flex-col" :class="{ 'h-full': isInDialog }" data-add-account>
        <div class="flex flex-1 flex-col gap-4 p-4" :class="{ 'min-h-60': !isInDialog }">
            <SwitchCase :value="shownStep">
                <template #connected>
                    <AccountConnected
                        v-model="nameForm.label"
                        :dialog="dialog"
                        :provider="chosen"
                        :is-named="connectedAccount !== null"
                        :error="nameForm.errors.label"
                        @finish="finish"
                    />
                </template>
                <template #choose>
                    <template v-if="asCards">
                        <AccountCards :dialog="dialog" @choose="signInWith" />
                    </template>
                    <template v-else>
                        <AccountChoice v-model:provider="provider" :dialog="dialog" @confirm="startWithChoice" />
                    </template>
                </template>
                <template #login>
                    <AccountLogin
                        v-model:is-sending="isSendingCode"
                        v-model:is-code-sent="isCodeSent"
                        :dialog="dialog"
                        :login="login"
                        :did-not-start="isUnstarted"
                        :form-id="FORM_ID"
                    />
                </template>
            </SwitchCase>
        </div>
        <StepButtons :class="isInDialog ? '' : 'border-t border-line px-4 py-3'" data-account-buttons>
            <template v-if="shownStep === 'login' && !dialog.isRenewal">
                <GhostButton data-account-back @click="chooseAgain">{{ dialog.backLabel }}</GhostButton>
            </template>
            <span class="flex-1" />
            <template v-if="isInDialog && (shownStep === 'choose' || dialog.isRenewal)">
                <GhostButton @click="emit('done')">
                    {{ translate("core.frontend.words.cancel") }}
                </GhostButton>
            </template>
            <SwitchCase :value="isConnecting ? 'none' : nextStep">
                <template #finish>
                    <PrimaryButton :pending="nameForm.processing" @click="finish">{{ dialog.doneLabel }}</PrimaryButton>
                </template>
                <template #continue>
                    <PrimaryButton v-if="!asCards" :disabled="!provider" @click="startWithChoice">
                        {{ dialog.continueLabel }}
                    </PrimaryButton>
                </template>
                <template #tryAgain>
                    <PrimaryButton data-try-again @click="tryAgain">{{ dialog.tryAgainLabel }}</PrimaryButton>
                </template>
                <template #sendCode>
                    <PrimaryButton type="submit" :form="FORM_ID" :pending="isSendingCode">
                        {{ dialog.sendCodeLabel }}
                    </PrimaryButton>
                </template>
            </SwitchCase>
        </StepButtons>
    </div>
</template>
