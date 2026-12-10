<script setup lang="ts">
import { router, useForm, useHttp } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import DeviceLoginForm from "./DeviceLoginForm.vue";
import Button from "@components/button/Button.vue";
import InlineLoading from "@components/feedback/InlineLoading.vue";
import OneTimeCommand from "@components/display/OneTimeCommand.vue";
import ActionCard from "@components/list/ActionCard.vue";
import SecretTokenForm from "@components/form/SecretTokenForm.vue";
import Stack from "@components/layout/Stack.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";

/**
 * The two ways to connect an account of a service: paste a token, or run one line on a machine where the service's
 * command-line tool is signed in. The page listens for the account over its live props and shows it by itself.
 */
const props = defineProps<{
    service: string;
    tokenAddress: string;
    handoverAddress?: string;
    signInAddress?: string;
    signInPollAddress?: string;
    signInCancelAddress?: string;
    localCliAddress?: string;
    tokenHelpAddress?: string;
}>();

type Way = "token" | "cli" | "sign-in" | "local-cli";
type IssuedCommand = { codeLine: string; expiresAt: string };

const way = ref<Way | null>(null);
/** The issued line, kept in this component's memory only: no page prop, history entry or store holds its code. */
const issued = ref<IssuedCommand | null>(null);
const notice = ref<string | null>(null);
const issuing = useHttp({});
const local = useForm({});

const options = computed(() => [
    {
        value: "local-cli" as const,
        title: `Use this machine’s ${props.service} CLI login`,
        description: "Use the login the journal found on this machine.",
        icon: "term" as const,
        isOffered: Boolean(props.localCliAddress),
    },
    {
        value: "sign-in" as const,
        title: `Sign in with ${props.service}`,
        description: `Authorize the journal on ${props.service}.`,
        icon: "github" as const,
        isOffered: Boolean(props.signInAddress && props.signInPollAddress && props.signInCancelAddress),
    },
    {
        value: "token" as const,
        title: "Personal access token",
        description: `Paste a token from ${props.service}.`,
        icon: "lock" as const,
        isOffered: true,
    },
    {
        value: "cli" as const,
        title: `${props.service} CLI on your machine`,
        description: "Connect your own machine’s login to this hosted journal.",
        icon: "term" as const,
        isOffered: Boolean(props.handoverAddress),
    },
].filter((option) => option.isOffered));

async function choose(selected: Way | null): Promise<void> {
    way.value = selected;
    notice.value = null;

    if (selected === "cli") await issueLine();
    if (selected === "local-cli" && props.localCliAddress) {
        local.post(props.localCliAddress, { preserveScroll: true, onError: () => {
            notice.value = "The journal could not connect this machine’s login.";
            goBack();
        } });
    }
}

/** Asks for the line over its own no-store request, never a page visit. */
async function issueLine(): Promise<void> {
    if (!props.handoverAddress) return;

    try {
        await issuing.post(props.handoverAddress, { onSuccess: takeLine });
    } catch {
        notice.value = "The journal could not make the line: try again.";
        way.value = null;
    }
}

function takeLine(line: unknown): void {
    issued.value = line as IssuedCommand;
}

function connected(): void {
    router.reload();
}

function goBack(): void {
    issued.value = null;
    way.value = null;
}
</script>

<template>
    <Stack gap="wide" class="w-full text-left" data-account-connect-choices>
        <template v-if="notice !== null">
            <p role="status" class="text-small text-text-3" data-account-connect-notice>{{ notice }}</p>
        </template>
        <SwitchCase :value="way ?? 'none'">
            <template #token>
                <SecretTokenForm :address="tokenAddress" :label="`${service} token`" :send-label="`Connect ${service}`">
                    <template #hint>
                        <p class="text-small text-text-3">
                            {{ service }} checks the token first. The journal stores it sealed.
                            <template v-if="tokenHelpAddress">
                                <a :href="tokenHelpAddress" class="underline" target="_blank" rel="noopener noreferrer">
                                    Make a token
                                </a>
                            </template>
                        </p>
                    </template>
                    <Button size="small" variant="bare" data-account-connect-back @click="goBack">Other ways to connect</Button>
                </SecretTokenForm>
            </template>
            <template #local-cli>
                <InlineLoading>Connecting this machine’s {{ service }} login…</InlineLoading>
                <Button size="small" variant="bare" @click="goBack">Other ways to connect</Button>
            </template>
            <template #sign-in>
                <template v-if="signInAddress && signInPollAddress && signInCancelAddress">
                    <DeviceLoginForm :service="service" :address="signInAddress" :poll-address="signInPollAddress"
                        :cancel-address="signInCancelAddress"
                        @back="goBack" @connected="connected" />
                </template>
            </template>
            <template #cli>
                <template v-if="issued !== null">
                    <OneTimeCommand :code-line="issued.codeLine" :expires-at="issued.expiresAt">
                        Run this in a terminal on a machine where the {{ service }} CLI is signed in. It names the login
                        and asks once before it connects.
                    </OneTimeCommand>
                </template>
                <template v-else>
                    <InlineLoading>Making the line…</InlineLoading>
                </template>
                <div><Button size="small" variant="bare" data-account-connect-back @click="goBack">Other ways to connect</Button></div>
            </template>
            <template #default>
                <nav class="flex flex-col gap-2.5" :aria-label="`Ways to connect ${service}`">
                    <template v-for="option in options" :key="option.value">
                        <ActionCard
                            :icon="option.icon"
                            :title="option.title"
                            :line="option.description"
                            :data-option="option.value"
                            @click="choose(option.value)"
                        />
                    </template>
                </nav>
            </template>
        </SwitchCase>
    </Stack>
</template>
