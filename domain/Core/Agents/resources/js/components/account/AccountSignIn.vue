<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, shallowRef, useId, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import AccountChoice from "./AccountChoice.vue";
import { openSignInTab } from "./signInTab";
import { onlyWayOf } from "./signInWays";
import AccountLoginStep from "./AccountLoginStep.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import OutcomeNotice from "../feedback/OutcomeNotice.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Field from "@components/form/Field.vue";
import { cancel as cancelLoginRoute } from "@generated/routes/accounts/logins";
import type { AddAccountDialogData, AccountsIndexPage } from "@generated/types/agents";

/**
 * Signs in to a new account in three steps: choose the provider and how to sign in, sign in, and see it connected. It
 * follows the sign-in the address names, so each tab has its own.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    dialog: AddAccountDialogData;
    logins: AccountsIndexPage["accountLogins"];
    connectedAccounts: AccountsIndexPage["connectedAccounts"];
}>();

const emit = defineEmits<{
    done: [];
    step: [step: number, count: number];
}>();

const STEPS = ["choose", "login", "connected"] as const;
const RUNNING = props.logins.find((candidate) => candidate.status === "starting" || candidate.status === "waiting");
const FORM_ID = `add-account-${useId()}`;

// ----------[ State ]----------

const step = ref<(typeof STEPS)[number]>(RUNNING === undefined ? "choose" : "login");
const provider = ref(RUNNING?.provider ?? props.dialog.providers[0]?.value ?? "");
const method = ref(firstMethod());
const isSendingCode = ref(false);
const isCodeSent = ref(false);
const followedLoginId = ref<string | null>(RUNNING?.id ?? null);
const isStarting = ref(false);
const signInTab = shallowRef<Window | null>(null);

const secretForm = useForm({
    provider: provider.value,
    secret: "",
});

const loginForm = useForm({
    provider: provider.value,
});

const cancelForm = useForm({});

const nameForm = useForm({
    label: "",
});

// ----------[ Computed ]----------

const chosen = computed(() => props.dialog.providers.find((choice) => choice.value === provider.value));
const signIn = computed(() => chosen.value?.signIns.find((choice) => choice.value === method.value));
const login = computed(() => props.logins.find((candidate) => candidate.id === followedLoginId.value));
const isConnected = computed(() => login.value?.status === "connected" || step.value === "connected");
const shownStep = computed(() => (isConnected.value ? "connected" : step.value));
const connectedAccount = computed(() => props.connectedAccounts[0] ?? null);
const isConnecting = computed(() => isCodeSent.value && login.value?.status === "waiting");

const nextStep = computed(() => {
    if (shownStep.value === "connected") return "finish";
    if (shownStep.value === "choose") return "continue";
    if (signIn.value?.isLogin !== true) return "connect";
    if (login.value?.status === "failed" || login.value?.status === "cancelled") return "tryAgain";

    return login.value?.status === "waiting" && login.value.challengeCode === null ? "sendCode" : "none";
});

// ----------[ Watchers ]----------

watch(
    [step, isConnected],
    () => emit("step", isConnected.value ? STEPS.length : STEPS.indexOf(step.value) + 1, STEPS.length),
    { immediate: true },
);

watch(() => connectedAccount.value?.label, fillName, { immediate: true });

watch(isConnected, (connected) => {
    if (connected) router.reload({ only: ["accounts"] });
});

watch(() => login.value?.challengeUrl, showSignInPage);

watch(() => login.value?.status, closeUnusedSignInTab);

// ----------[ Lifecycle ]----------

onBeforeUnmount(cancelRunningLogin);

// ----------[ Methods ]----------

function firstMethod(): string | null {
    if (RUNNING === undefined) return onlyWayOf(props.dialog, provider.value);

    const ways = props.dialog.providers.find((choice) => choice.value === RUNNING.provider)?.signIns;

    return ways?.find((choice) => choice.isLogin)?.value ?? null;
}

function continueWithChoice(): void {
    if (method.value === null) return;

    secretForm.provider = provider.value;
    loginForm.provider = provider.value;
    step.value = "login";

    if (signIn.value?.isLogin === true) startLogin();
}

function connect(): void {
    secretForm.post(props.dialog.url, { preserveScroll: true, onSuccess: () => (step.value = "connected") });
}

function startLogin(): void {
    signInTab.value = openSignInTab(props.dialog.openingText);
    isStarting.value = true;
    loginForm.post(props.dialog.loginUrl, {
        preserveScroll: true,
        onSuccess: () => (followedLoginId.value = props.logins[0]?.id ?? null),
        onFinish: () => (isStarting.value = false),
    });
}

function showSignInPage(address: string | null | undefined): void {
    if (!address || !signInTab.value) return;

    signInTab.value.location.href = address;
    signInTab.value = null;
}

function closeUnusedSignInTab(status: string | undefined): void {
    if (status !== "failed") return;

    signInTab.value?.close();
    signInTab.value = null;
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

function chooseAgain(): void {
    cancelRunningLogin();
    isCodeSent.value = false;
    followedLoginId.value = null;
    step.value = "choose";
}

function cancelRunningLogin(): void {
    const running = login.value;

    if (running === undefined || (running.status !== "starting" && running.status !== "waiting")) return;

    cancelForm.post(cancelLoginRoute(running.id).url, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <div class="flex flex-col" data-add-account>
        <div class="flex min-h-[420px] flex-1 flex-col">
            <SwitchCase :value="shownStep">
                <template #connected>
                    <div class="flex flex-1 flex-col px-4 py-3.5">
                        <OutcomeNotice tone="success" role="status" :title="dialog.connectedTitle">
                            <b class="font-medium [overflow-wrap:anywhere] text-text">{{ chosen?.mark.label }}</b>
                        </OutcomeNotice>
                        <template v-if="connectedAccount">
                            <form class="mt-4" data-account-name @submit.prevent="finish">
                                <Field
                                    v-model="nameForm.label"
                                    :label="dialog.nameLabel"
                                    :error="nameForm.errors.label"
                                />
                            </form>
                        </template>
                    </div>
                </template>
                <template #choose>
                    <div class="flex flex-1 flex-col gap-4 px-4 py-3.5">
                        <AccountChoice
                            v-model:provider="provider"
                            v-model:method="method"
                            :dialog="dialog"
                            @confirm="continueWithChoice"
                        />
                    </div>
                </template>
                <template #login>
                    <template v-if="chosen && signIn">
                        <AccountLoginStep
                            v-model:secret="secretForm.secret"
                            v-model:is-sending="isSendingCode"
                            v-model:is-code-sent="isCodeSent"
                            :dialog="dialog"
                            :provider="chosen"
                            :sign-in="signIn"
                            :login="login"
                            :errors="secretForm.errors"
                            :form-id="FORM_ID"
                            @connect="connect"
                        />
                    </template>
                </template>
            </SwitchCase>
        </div>
        <template v-if="!isConnecting">
            <div class="flex items-center gap-2 border-t border-line px-4 py-3" data-account-buttons>
                <template v-if="shownStep === 'login'">
                    <IconButton icon="back" :label="dialog.backLabel" @click="chooseAgain" />
                </template>
                <span class="flex-1" />
                <SwitchCase :value="nextStep">
                    <template #finish>
                        <PrimaryButton :pending="nameForm.processing" @click="finish">
                            {{ dialog.doneLabel }}
                        </PrimaryButton>
                    </template>
                    <template #continue>
                        <PrimaryButton :disabled="method === null" @click="continueWithChoice">
                            {{ dialog.continueLabel }}
                        </PrimaryButton>
                    </template>
                    <template #connect>
                        <PrimaryButton type="submit" :form="FORM_ID" :pending="secretForm.processing">
                            {{ dialog.connectLabel }}
                        </PrimaryButton>
                    </template>
                    <template #tryAgain>
                        <PrimaryButton data-try-again @click="chooseAgain">{{ dialog.tryAgainLabel }}</PrimaryButton>
                    </template>
                    <template #sendCode>
                        <PrimaryButton type="submit" :form="FORM_ID" :pending="isSendingCode">
                            {{ dialog.sendCodeLabel }}
                        </PrimaryButton>
                    </template>
                </SwitchCase>
            </div>
        </template>
    </div>
</template>
