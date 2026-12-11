<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, ref, useId } from "vue";
import Button from "@components/button/Button.vue";
import IconButton from "@components/button/IconButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import DialogHeader from "@components/dialog/DialogHeader.vue";
import OutcomeMark from "@components/feedback/OutcomeMark.vue";
import OutcomeText from "@components/feedback/OutcomeText.vue";
import Spinner from "@components/feedback/Spinner.vue";
import StepBars from "@components/feedback/StepBars.vue";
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
 * Adds an account in a dialog of three steps, as the design draws it: choose the provider and how to sign in, sign in
 * (paste the login, or follow the provider's own login run for you), and see it connected. Mount it when it opens, so
 * it starts at the first step.
 */
const props = defineProps<{ dialog: AddAccountDialogData; logins: AccountLogin[] }>();
const emit = defineEmits<{ close: [] }>();

// The dialog's steps in order: choose how to sign in, sign in, connected.
const STEPS = ["choose", "login", "connected"] as const;
const step = ref<(typeof STEPS)[number]>("choose");
const stepNumber = computed(() => STEPS.indexOf(step.value) + 1);
const provider = ref(props.dialog.providers[0]?.value ?? "");
const method = ref<string | null>(null);
const formId = `add-account-${useId()}`;
const secretForm = useForm({ provider: provider.value, label: "", secret: "" });
const loginForm = useForm({ provider: provider.value, label: "" });
const codeForm = useForm({ code: "" });
// The login this dialog started; the page's newest login is it once the start came back.
const startedLoginId = ref<string | null>(null);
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
const login = computed(() => props.logins.find((candidate) => candidate.id === startedLoginId.value));
const connectedLabel = computed(() => (signIn.value?.isLogin === true ? loginForm.label : secretForm.label));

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
}

function connect(): void {
    secretForm.post(props.dialog.url, { preserveScroll: true, onSuccess: () => (step.value = "connected") });
}

function startLogin(): void {
    isStarting.value = true;
    loginForm.post(props.dialog.loginUrl, {
        preserveScroll: true,
        onSuccess: () => (startedLoginId.value = props.logins[0]?.id ?? null),
        onFinish: () => (isStarting.value = false),
    });
}

function sendCode(loginId: string): void {
    codeForm.post(loginCodeRoute(loginId).url, { preserveScroll: true, onSuccess: () => codeForm.reset() });
}

const isConnected = computed(() => login.value?.status === "connected");
</script>

<template>
    <Dialog :open="true" :title="dialog.title" @close="emit('close')">
        <template #header>
            <DialogHeader :title="dialog.title" @close="emit('close')">
                <template #trailing>
                    <StepBars :count="STEPS.length" :step="isConnected ? STEPS.length : stepNumber" />
                </template>
            </DialogHeader>
        </template>
        <div class="flex min-h-[420px] flex-col gap-4" data-add-account>
            <template v-if="isConnected || step === 'connected'">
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
                            <template v-else-if="startedLoginId === null">
                                <form :id="formId" class="flex flex-1 flex-col gap-3" @submit.prevent="startLogin">
                                    <p class="text-field text-text-2">{{ signIn.line }}</p>
                                    <Field
                                        v-model="loginForm.label"
                                        :label="dialog.nameLabel"
                                        :hint="dialog.nameHint"
                                        :error="loginForm.errors.label"
                                    />
                                </form>
                            </template>
                            <template v-else-if="login === undefined || login.status === 'starting'">
                                <CenteredState role="status">
                                    <Spinner large class="text-brand" />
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
        <template #footer>
            <template v-if="isConnected || step === 'connected'">
                <span class="flex-1" />
                <Button variant="primary" @click="emit('close')">{{ dialog.doneLabel }}</Button>
            </template>
            <template v-else-if="step === 'choose'">
                <span class="flex-1" />
                <Button :disabled="method === null" variant="primary" @click="continueWithChoice">{{
                    dialog.continueLabel
                }}</Button>
            </template>
            <template v-else>
                <IconButton
                    icon="back"
                    :label="dialog.backLabel"
                    :disabled="startedLoginId !== null"
                    @click="step = 'choose'"
                />
                <span class="flex-1" />
                <template v-if="signIn?.isLogin !== true">
                    <Button type="submit" :form="formId" variant="primary" :pending="secretForm.processing">{{
                        dialog.connectLabel
                    }}</Button>
                </template>
                <template v-else-if="startedLoginId === null">
                    <Button type="submit" :form="formId" variant="primary" :pending="isStarting">{{
                        dialog.startLoginLabel
                    }}</Button>
                </template>
                <template v-else-if="login?.status === 'waiting' && login.challengeCode === null">
                    <Button type="submit" :form="formId" variant="primary" :pending="codeForm.processing">{{
                        dialog.sendCodeLabel
                    }}</Button>
                </template>
            </template>
        </template>
    </Dialog>
</template>
