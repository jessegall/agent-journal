<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import Button from "@components/button/Button.vue";
import OutcomeText from "@components/feedback/OutcomeText.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Field from "@components/form/Field.vue";
import TickedList from "@components/list/TickedList.vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import { code as loginCodeRoute } from "@generated/routes/accounts/logins";
import type { AccountsSetupPage, SetupOptionData } from "@generated/types/core";

/**
 * The setup's accounts step: a card starts the sign-in to Claude Code or Codex, the step waits while it runs in a new
 * tab, and the accounts connected show with a tick.
 */
const props = defineProps<Required<AccountsSetupPage>>();

const signInForm = useForm({ provider: "", label: "" });
const codeForm = useForm({ code: "" });
const isAddingAnother = ref(false);
// A cancelled sign-in may still run on the server; the step stops showing it.
const cancelledLoginId = ref<string | null>(null);

const runningLogin = computed(() => props.runningLogins.find((login) => login.id !== cancelledLoginId.value));
const signingLayout = computed(() => (runningLogin.value === undefined ? undefined : props.signingLayouts[0]));
const isConnectedShown = computed(() => props.accounts.length > 0 && !isAddingAnother.value);
const providerNames = computed(() => new Map(props.layout.options.map((option) => [option.choice, option.title])));
const accountNames = computed(() => props.accounts.map((account) => account.label));

watch(
    () => props.accounts.length,
    (count, previous) => {
        if (count > previous) isAddingAnother.value = false;
    },
);

function signIn(option: SetupOptionData): void {
    signInForm.provider = option.choice;
    signInForm.label = option.title;
    signInForm.post(props.signInHref, { preserveScroll: true, preserveState: true });
}

function sendCode(loginId: string): void {
    codeForm.post(loginCodeRoute(loginId).url, { preserveScroll: true, preserveState: true, onSuccess: () => codeForm.reset() });
}

function providerNameOf(index: number): string {
    const account = props.accounts[index];

    return account === undefined ? "" : (providerNames.value.get(String(account.provider)) ?? "");
}
</script>

<template>
    <template v-if="signingLayout !== undefined && runningLogin !== undefined">
        <SetupStepPageLayout :header="header" :layout="signingLayout">
            <template #mark><Spinner large class="text-brand" /></template>
            <div class="flex flex-col items-center gap-3" data-account-signing>
                <template v-if="runningLogin.challengeUrl !== null">
                    <Button variant="bordered" :href="runningLogin.challengeUrl" data-open-sign-in>{{
                        openSignInLabel
                    }}</Button>
                </template>
                <template v-if="runningLogin.challengeCode !== null">
                    <OutcomeText>{{ deviceCodeLine }}</OutcomeText>
                    <p class="font-mono text-title tracking-[0.2em] text-text" data-device-code>{{ runningLogin.challengeCode }}</p>
                </template>
                <template v-else-if="runningLogin.challengeUrl !== null">
                    <form class="flex w-full flex-col gap-3" data-sign-in-code @submit.prevent="sendCode(runningLogin.id)">
                        <Field v-model="codeForm.code" :label="codeLabel" :hint="codeHint" :error="codeForm.errors.code" code />
                        <Button variant="primary" type="submit" :disabled="codeForm.processing" class="self-end">{{
                            sendCodeLabel
                        }}</Button>
                    </form>
                </template>
                <Button variant="ghost" data-cancel-sign-in @click="cancelledLoginId = runningLogin.id">{{ cancelLabel }}</Button>
            </div>
        </SetupStepPageLayout>
    </template>
    <template v-else-if="isConnectedShown">
        <SetupStepPageLayout :header="header" :layout="connectedLayout">
            <TickedList :names="accountNames" data-connected-accounts>
                <template #detail="{ index }">{{ providerNameOf(index) }} · {{ connectedState }}</template>
            </TickedList>
            <template #actions>
                <Button variant="ghost" data-another-account @click="isAddingAnother = true">{{ anotherLabel }}</Button>
                <Button variant="primary" :href="nextHref" data-setup-continue>{{ continueLabel }}</Button>
            </template>
        </SetupStepPageLayout>
    </template>
    <template v-else>
        <SetupStepPageLayout
            :header="header"
            :layout="layout"
            :is-pending="signInForm.processing"
            @back="router.visit(props.backHref)"
            @option="signIn"
        >
            <template #header>
                <Button variant="ghost" size="sm" :href="nextHref" data-setup-skip>{{ skipLabel }}</Button>
            </template>
        </SetupStepPageLayout>
    </template>
</template>
