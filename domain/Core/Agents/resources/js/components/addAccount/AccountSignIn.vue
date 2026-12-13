<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { computed, ref, useId, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Field from "@components/form/Field.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import AccountChoice from "./AccountChoice.vue";
import AccountLogin from "./AccountLogin.vue";
import OutcomeNotice from "../feedback/OutcomeNotice.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import type { AddAccountDialogData, AgentsIndexPage } from "@generated/types/agents";

/**
 * Signs in to a new account in three steps: choose the provider and how to sign in, sign in, and see it connected. It
 * follows the sign-in the address names, so each tab has its own.
 */
const props = defineProps<{ dialog: AddAccountDialogData; logins: AgentsIndexPage["accountLogins"] }>();
const emit = defineEmits<{ done: []; step: [step: number, count: number] }>();

// The dialog's steps in order: choose how to sign in, sign in, connected.
const STEPS = ["choose", "login", "connected"] as const;
const running = props.logins.find((candidate) => candidate.status === "starting" || candidate.status === "waiting");
const step = ref<(typeof STEPS)[number]>(running === undefined ? "choose" : "login");
const provider = ref(running?.provider ?? props.dialog.providers[0]?.value ?? "");
const method = ref<string | null>(
    running === undefined
        ? null
        : (props.dialog.providers
              .find((choice) => choice.value === running.provider)
              ?.signIns.find((choice) => choice.isLogin)?.value ?? null),
);
const formId = `add-account-${useId()}`;
const secretForm = useForm({ provider: provider.value, label: "", secret: "" });
const loginForm = useForm({ provider: provider.value });
const isSendingCode = ref(false);
// The sign-in followed here; once a start came back, it is the one the address names.
const followedLoginId = ref<string | null>(running?.id ?? null);
const isStarting = ref(false);

const chosen = computed(() => props.dialog.providers.find((choice) => choice.value === provider.value));
const signIn = computed(() => chosen.value?.signIns.find((choice) => choice.value === method.value));
const login = computed(() => props.logins.find((candidate) => candidate.id === followedLoginId.value));
const connectedLabel = computed(() =>
    signIn.value?.isLogin === true ? (chosen.value?.mark.label ?? "") : secretForm.label,
);

function continueWithChoice(): void {
    if (method.value === null) return;

    secretForm.provider = provider.value;
    loginForm.provider = provider.value;
    step.value = "login";

    // A sign-in asks for no name: the account is named after whoever signs in.
    if (signIn.value?.isLogin === true) startLogin();
}

function connect(): void {
    secretForm.post(props.dialog.url, { preserveScroll: true, onSuccess: () => (step.value = "connected") });
}

function startLogin(): void {
    isStarting.value = true;
    loginForm.post(props.dialog.loginUrl, {
        preserveScroll: true,
        onSuccess: () => (followedLoginId.value = props.logins[0]?.id ?? null),
        onFinish: () => (isStarting.value = false),
    });
}

/** Leaves the sign-in as it is and starts again at the first step. */
function chooseAgain(): void {
    followedLoginId.value = null;
    step.value = "choose";
}

const isConnected = computed(() => login.value?.status === "connected" || step.value === "connected");

watch(
    [step, isConnected],
    () => emit("step", isConnected.value ? STEPS.length : STEPS.indexOf(step.value) + 1, STEPS.length),
    { immediate: true },
);

// Once the sign-in connects, the accounts listed under the dialog read again, so the new account shows.
watch(isConnected, (connected) => {
    if (connected) router.reload({ only: ["results", "accounts"] });
});
</script>

<template>
    <div class="flex flex-col" data-add-account>
        <div class="flex min-h-[420px] flex-1 flex-col gap-4 px-4 py-3.5">
            <template v-if="isConnected">
                <OutcomeNotice tone="success" role="status" :title="dialog.connectedTitle">
                    <b class="font-medium [overflow-wrap:anywhere] text-text">{{ connectedLabel }}</b>
                    ·
                    {{ chosen?.mark.label }}
                </OutcomeNotice>
            </template>
            <template v-else-if="step === 'choose'">
                <AccountChoice
                    v-model:provider="provider"
                    v-model:method="method"
                    :dialog="dialog"
                    @confirm="continueWithChoice"
                />
            </template>
            <template v-else-if="chosen !== undefined && signIn !== undefined">
                <div class="flex items-center gap-2 border-b border-line pb-4 text-small text-text-3">
                    <DriverIcon :mark="chosen.mark" :size="16" class="mr-0.5" />
                    {{ chosen.mark.label }} ·
                    <b class="font-medium text-text">{{ signIn.title }}</b>
                    <span class="ml-auto whitespace-nowrap">{{ signIn.aside }}</span>
                </div>
                <template v-if="signIn.secretLabel !== null">
                    <form :id="formId" class="flex flex-1 flex-col gap-3" @submit.prevent="connect">
                        <Field
                            v-model="secretForm.secret"
                            :label="signIn.secretLabel"
                            :hint="signIn.line"
                            :error="secretForm.errors.secret"
                            secret
                        />
                        <Field
                            v-model="secretForm.label"
                            :label="dialog.nameLabel"
                            :hint="dialog.nameHint"
                            :error="secretForm.errors.label"
                        />
                    </form>
                </template>
                <template v-else>
                    <AccountLogin
                        v-model:is-sending="isSendingCode"
                        :dialog="dialog"
                        :login="login"
                        :form-id="formId"
                    />
                </template>
            </template>
        </div>
        <div class="flex items-center gap-2 border-t border-line px-4 py-3" data-account-buttons>
            <template v-if="isConnected">
                <span class="flex-1" />
                <PrimaryButton @click="emit('done')">{{ dialog.doneLabel }}</PrimaryButton>
            </template>
            <template v-else-if="step === 'choose'">
                <span class="flex-1" />
                <PrimaryButton :disabled="method === null" @click="continueWithChoice">
                    {{ dialog.continueLabel }}
                </PrimaryButton>
            </template>
            <template v-else>
                <IconButton icon="back" :label="dialog.backLabel" @click="chooseAgain" />
                <span class="flex-1" />
                <template v-if="signIn?.isLogin !== true">
                    <PrimaryButton type="submit" :form="formId" :pending="secretForm.processing">
                        {{ dialog.connectLabel }}
                    </PrimaryButton>
                </template>
                <template v-else-if="login?.status === 'failed'">
                    <PrimaryButton data-try-again @click="chooseAgain">{{ dialog.tryAgainLabel }}</PrimaryButton>
                </template>
                <template v-else-if="login?.status === 'waiting' && login.challengeCode === null">
                    <PrimaryButton type="submit" :form="formId" :pending="isSendingCode">
                        {{ dialog.sendCodeLabel }}
                    </PrimaryButton>
                </template>
            </template>
        </div>
    </div>
</template>
