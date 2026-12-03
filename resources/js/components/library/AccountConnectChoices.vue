<script setup lang="ts">
import { useHttp, usePoll } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import Button from "./Button.vue";
import InlineLoading from "./InlineLoading.vue";
import OneTimeCommand from "./OneTimeCommand.vue";
import OptionCards from "./OptionCards.vue";
import SecretTokenForm from "./SecretTokenForm.vue";
import Stack from "./Stack.vue";
import SwitchCase from "./SwitchCase.vue";

/**
 * The two ways to connect an account of a service: paste a token, or run one line on a computer where the service's
 * command-line tool is signed in. While the line waits, the props it names are read again until the account shows.
 */
const props = defineProps<{
    service: string;
    tokenAddress: string;
    handoverAddress: string;
    reloadOnly: string[];
}>();

type Way = "token" | "cli";
type IssuedCommand = { codeLine: string; expiresAt: string };

const way = ref<Way | null>(null);
/** The issued line, kept in this component's memory only: no page prop, history entry or store holds its code. */
const issued = ref<IssuedCommand | null>(null);
const notice = ref<string | null>(null);
const issuing = useHttp({});

const options = computed(() => [
    {
        value: "token" as const,
        title: `Connect with a ${props.service} token`,
        description: `Paste a token you made on ${props.service}.`,
        aside: "",
    },
    {
        value: "cli" as const,
        title: `Connect with the ${props.service} CLI`,
        description: `Run one line on a computer where the ${props.service} CLI is signed in.`,
        aside: "Any computer",
    },
]);

const { start: watchAccount, stop: stopWatching } = usePoll(
    3000,
    { only: props.reloadOnly, preserveErrors: true },
    { autoStart: false, background: "pause" },
);

async function choose(chosen: Way | null): Promise<void> {
    way.value = chosen;
    notice.value = null;

    if (chosen === "cli") await issueLine();
}

/** Asks for the line over its own no-store request, never a page visit. */
async function issueLine(): Promise<void> {
    try {
        await issuing.post(props.handoverAddress, { onSuccess: takeLine });
    } catch {
        notice.value = "The journal could not make the line: try again.";
        way.value = null;
    }
}

function takeLine(line: unknown): void {
    issued.value = line as IssuedCommand;
    watchAccount();
}

function goBack(): void {
    stopWatching();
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
                    <Button size="small" variant="bare" data-account-connect-back @click="goBack">Other ways to connect</Button>
                </SecretTokenForm>
            </template>
            <template #cli>
                <template v-if="issued !== null">
                    <OneTimeCommand :code-line="issued.codeLine" :expires-at="issued.expiresAt">
                        Run this in a terminal on a computer where the {{ service }} CLI is signed in. It names the login
                        and asks once before it connects.
                    </OneTimeCommand>
                </template>
                <template v-else>
                    <InlineLoading>Making the line…</InlineLoading>
                </template>
                <div><Button size="small" variant="bare" data-account-connect-back @click="goBack">Other ways to connect</Button></div>
            </template>
            <template #default>
                <OptionCards :model-value="null" :label="`How to connect ${service}`" :options="options"
                    @update:model-value="choose" @confirm="choose" />
            </template>
        </SwitchCase>
    </Stack>
</template>
