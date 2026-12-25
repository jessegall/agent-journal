<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref, useId, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import AccountChoice from "./AccountChoice.vue";
import { openSignInTab } from "./signInTab";
import AccountLogin from "./AccountLogin.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import AccountConnected from "./AccountConnected.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import { useStepFooter } from "@shared/stepFooter";
import { reloadProps } from "@shared/partialReloads";
import { translate } from "@shared/translate";
import { sign_in as signInPageRoute } from "@generated/routes/accounts";
import { cancel as cancelLoginRoute } from "@generated/routes/accounts/logins";
import type { AddAccountDialog, AddAccountDialogData } from "@generated/types/agents";

/**
 * Signs in to a new account in three steps: choose the provider and how to sign in, sign in, and see it connected. It
 * follows the sign-in the address names, so each tab has its own. Signing in to an account again starts at once.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    dialog: AddAccountDialogData;
    logins: AddAccountDialog["logins"];
    connectedAccounts: AddAccountDialog["connectedAccounts"];
}>();

const emit = defineEmits<{
    done: [];
    step: [step: number, count: number];
}>();

const STEPS = ["choose", "login", "connected"] as const;
const RUNNING = props.logins.find((candidate) => candidate.status === "starting" || candidate.status === "waiting");
const FORM_ID = `add-account-${useId()}`;

// ----------[ State ]----------

const step = ref<(typeof STEPS)[number]>(firstStep());
const provider = ref<string | null>(RUNNING?.provider ?? props.dialog.providers[0]?.value ?? null);
const isSendingCode = ref(false);
const isCodeSent = ref(false);
const followedLoginId = ref<string | null>(RUNNING?.id ?? null);
const isStarting = ref(false);
const didNotStart = ref(false);
let signInTab: Window | null = null;

const loginForm = useForm({
    provider: provider.value,
});

const cancelForm = useForm({});

const nameForm = useForm({
    label: "",
});

// ----------[ Composables ]----------

const { isInDialog } = useStepFooter();

// ----------[ Computed ]----------

const chosen = computed(() => props.dialog.providers.find((choice) => choice.value === provider.value));
const login = computed(() => props.logins.find((candidate) => candidate.id === followedLoginId.value));
const isConnected = computed(() => login.value?.status === "connected" || step.value === "connected");
const shownStep = computed(() => (isConnected.value ? "connected" : step.value));
const connectedAccount = computed(() => props.connectedAccounts[0] ?? null);
/** Whether the last try to start a sign-in never reached the journal, or was refused by it. */
const isUnstarted = computed(() => didNotStart.value && !isStarting.value);
const isConnecting = computed(() => isCodeSent.value && login.value?.status === "waiting");

const nextStep = computed(() => {
    if (shownStep.value === "connected") return "finish";
    if (shownStep.value === "choose") return "continue";
    if (isUnstarted.value || login.value?.status === "failed" || login.value?.status === "cancelled") return "tryAgain";

    return login.value?.status === "waiting" && login.value.challengeCode === null ? "sendCode" : "none";
});

// ----------[ Watchers ]----------

watch(
    [step, isConnected],
    () => emit("step", isConnected.value ? STEPS.length : STEPS.indexOf(step.value) + 1, STEPS.length),
    { immediate: true },
);

watch(() => props.logins[0]?.id, followLogin);
watch(() => connectedAccount.value?.label, fillName, { immediate: true });

watch(isConnected, (connected) => {
    if (!connected) return;

    reloadProps({ only: ["accounts"] });

    if (props.dialog.isRenewal) emit("done");
});

// ----------[ Lifecycle ]----------

onMounted(() => {
    if (props.dialog.isRenewal && RUNNING === undefined) startLogin();
});

onBeforeUnmount(cancelRunningLogin);

// ----------[ Methods ]----------

function firstStep(): (typeof STEPS)[number] {
    return props.dialog.isRenewal || RUNNING !== undefined ? "login" : "choose";
}

function continueWithChoice(): void {
    if (!provider.value) return;

    loginForm.provider = provider.value;
    step.value = "login";
    startLogin();
}

function startLogin(): void {
    const tab = chosen.value?.opensSignInPage ? openSignInTab(props.dialog.openingText) : null;

    isStarting.value = true;
    didNotStart.value = true;
    loginForm.post(props.dialog.loginUrl, {
        preserveScroll: true,
        onStart: () => followNextLogin(tab),
        onSuccess: () => (didNotStart.value = false),
        // The dialog says itself that nothing was started, so no notice comes over its buttons.
        onNetworkError: () => (didNotStart.value = true),
        onFinish: () => (isStarting.value = false),
    });
}

function followNextLogin(tab: Window | null): void {
    signInTab = tab;
    followedLoginId.value = null;
}

function followLogin(id: string | undefined): void {
    if (!id || followedLoginId.value === id || step.value !== "login") return;

    followedLoginId.value = id;
    signInTab?.location.replace(signInPageRoute({ query: { login: id } }).url);
    signInTab = null;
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

function tryAgain(): void {
    if (isUnstarted.value) startLogin();
    else chooseAgain();
}

function chooseAgain(): void {
    cancelRunningLogin();
    didNotStart.value = false;
    isCodeSent.value = false;
    followedLoginId.value = null;
    step.value = props.dialog.isRenewal ? "login" : "choose";

    if (props.dialog.isRenewal) startLogin();
}

function cancelRunningLogin(): void {
    const running = login.value;

    if (running === undefined || (running.status !== "starting" && running.status !== "waiting")) return;

    cancelForm.post(cancelLoginRoute(running.id).url, { preserveState: true, preserveScroll: true });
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
                    <AccountChoice v-model:provider="provider" :dialog="dialog" @confirm="continueWithChoice" />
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
                    <PrimaryButton :disabled="!provider" @click="continueWithChoice">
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
