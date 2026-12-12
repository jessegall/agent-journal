<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { computed, ref, useId, watch } from "vue";
import Button from "@components/button/Button.vue";
import IconButton from "@components/button/IconButton.vue";
import OutcomeMark from "@components/feedback/OutcomeMark.vue";
import OutcomeText from "@components/feedback/OutcomeText.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Field from "@components/form/Field.vue";
import OptionCards from "@components/form/OptionCards.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import CenteredState from "@components/layout/CenteredState.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { code as loginCodeRoute } from "@generated/routes/accounts/logins";
import type { AddAccountDialogData, AgentsIndexPage } from "@generated/types/agents";

type AccountLogin = AgentsIndexPage["accountLogins"][number];

/**
 * Signs in to a new account in three steps: choose the provider and how to sign in, sign in, and see it connected. It
 * follows the sign-in the address names, so each tab has its own.
 */
const props = defineProps<{ dialog: AddAccountDialogData; logins: AccountLogin[] }>();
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
const codeForm = useForm({ code: "" });
// The sign-in followed here; once a start came back, it is the one the address names.
const followedLoginId = ref<string | null>(running?.id ?? null);
const isStarting = ref(false);

const chosen = computed(() => props.dialog.providers.find((choice) => choice.value === provider.value));
const signIn = computed(() => chosen.value?.signIns.find((choice) => choice.value === method.value));
const providerItems = computed(() =>
    props.dialog.providers.map((choice) => ({ value: choice.value, label: choice.mark.label })),
);
const methodCards = computed(() =>
    (chosen.value?.signIns ?? []).map((choice) => ({
        value: choice.value,
        title: choice.title,
        aside: choice.aside,
        description: choice.line,
    })),
);
const login = computed(() => props.logins.find((candidate) => candidate.id === followedLoginId.value));
const connectedLabel = computed(() =>
    signIn.value?.isLogin === true ? (chosen.value?.mark.label ?? "") : secretForm.label,
);

function markOf(value: string) {
    return props.dialog.providers.find((choice) => choice.value === value)?.mark ?? null;
}

function chooseProvider(value: string): void {
    provider.value = value;
    method.value = null;
}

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
    codeForm.reset();
    step.value = "choose";
}

function sendCode(loginId: string): void {
    codeForm.post(loginCodeRoute(loginId).url, { preserveScroll: true, onSuccess: () => codeForm.reset() });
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
                <CenteredState role="status">
                    <OutcomeMark tone="success" data-mark="done">✓</OutcomeMark>
                    <h4 class="mt-1 font-semibold text-card text-text">{{ dialog.connectedTitle }}</h4>
                    <OutcomeText>
                        <b class="font-medium [overflow-wrap:anywhere] text-text">{{ connectedLabel }}</b> ·
                        {{ chosen?.mark.label }}
                    </OutcomeText>
                </CenteredState>
            </template>
            <template v-else>
                <SwitchCase :value="step">
                    <template #choose>
                        <SegmentedControl
                            :label="dialog.providerLabel"
                            :items="providerItems"
                            :model-value="provider"
                            @update:model-value="chooseProvider"
                        >
                            <template #icon="{ value }">
                                <DriverIcon :mark="markOf(value)" :size="14" />
                            </template>
                        </SegmentedControl>
                        <OptionCards
                            v-model="method"
                            :label="dialog.methodLabel"
                            :options="methodCards"
                            @confirm="continueWithChoice"
                        >
                            <template #icon>
                                <DriverIcon :mark="chosen?.mark ?? null" :size="18" />
                            </template>
                        </OptionCards>
                        <template v-if="method === null">
                            <div class="flex-1" />
                            <p class="text-meta leading-normal text-text-3">{{ dialog.chooseHint }}</p>
                        </template>
                    </template>
                    <template #login>
                        <template v-if="chosen !== undefined && signIn !== undefined">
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
                            <template v-else-if="login === undefined || login.status === 'starting'">
                                <CenteredState role="status">
                                    <Spinner size="lg" class="text-brand" />
                                    <OutcomeText>{{ dialog.startingText }}</OutcomeText>
                                </CenteredState>
                            </template>
                            <template v-else-if="login.status === 'failed'">
                                <CenteredState role="alert">
                                    <OutcomeMark tone="danger">!</OutcomeMark>
                                    <h4 class="mt-1 font-semibold text-card text-text">{{ dialog.failedTitle }}</h4>
                                    <OutcomeText>{{ login.failure }}</OutcomeText>
                                </CenteredState>
                            </template>
                            <template v-else>
                                <div class="flex flex-1 flex-col gap-3" data-account-login>
                                    <template v-if="login.challengeUrl !== null">
                                        <Button
                                            variant="bordered"
                                            :href="login.challengeUrl"
                                            class="self-start"
                                            data-open-sign-in
                                            >{{ dialog.openLinkLabel }}</Button
                                        >
                                    </template>
                                    <template v-if="login.challengeCode !== null">
                                        <p class="text-field text-text-2">{{ dialog.deviceCodeText }}</p>
                                        <p class="font-mono text-title tracking-[0.2em] text-text" data-device-code>
                                            {{ login.challengeCode }}
                                        </p>
                                        <OutcomeText>{{ dialog.waitingText }}</OutcomeText>
                                    </template>
                                    <template v-else>
                                        <form
                                            :id="formId"
                                            class="flex flex-col gap-3"
                                            @submit.prevent="sendCode(login.id)"
                                        >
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
                    </template>
                </SwitchCase>
            </template>
        </div>
        <div class="flex items-center gap-2 border-t border-line px-4 py-3" data-account-buttons>
            <template v-if="isConnected">
                <span class="flex-1" />
                <Button variant="primary" @click="emit('done')">{{ dialog.doneLabel }}</Button>
            </template>
            <template v-else-if="step === 'choose'">
                <span class="flex-1" />
                <Button :disabled="method === null" variant="primary" @click="continueWithChoice">{{
                    dialog.continueLabel
                }}</Button>
            </template>
            <template v-else>
                <IconButton icon="back" :label="dialog.backLabel" @click="chooseAgain" />
                <span class="flex-1" />
                <template v-if="signIn?.isLogin !== true">
                    <Button type="submit" :form="formId" variant="primary" :pending="secretForm.processing">{{
                        dialog.connectLabel
                    }}</Button>
                </template>
                <template v-else-if="login?.status === 'failed'">
                    <Button variant="primary" data-try-again @click="chooseAgain">{{ dialog.tryAgainLabel }}</Button>
                </template>
                <template v-else-if="login?.status === 'waiting' && login.challengeCode === null">
                    <Button type="submit" :form="formId" variant="primary" :pending="codeForm.processing">{{
                        dialog.sendCodeLabel
                    }}</Button>
                </template>
            </template>
        </div>
    </div>
</template>
