<script setup lang="ts">
import { useHttp } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import Button from "@components/button/Button.vue";
import InlineLoading from "@components/feedback/InlineLoading.vue";
import OneTimeCommand from "@components/display/OneTimeCommand.vue";
import Icon from "@components/icon/Icon.vue";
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
    handoverAddress: string;
    tokenHelpAddress?: string;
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
        title: "Paste a token",
        description: `Paste a token you made on ${props.service}.`,
        icon: "lock" as const,
    },
    {
        value: "cli" as const,
        title: `Use the ${props.service} CLI`,
        description: `Run one line on a machine where the ${props.service} CLI is signed in.`,
        icon: "term" as const,
    },
]);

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
                <div class="grid grid-cols-2 gap-3">
                    <template v-for="option in options" :key="option.value">
                        <button type="button" class="grid content-start gap-2 rounded-field border border-line p-4 text-left hover:bg-hover"
                            :data-option="option.value" @click="choose(option.value)">
                            <Icon :name="option.icon" :size="20" />
                            <strong>{{ option.title }}</strong>
                            <span class="text-small text-text-3">{{ option.description }}</span>
                        </button>
                    </template>
                </div>
            </template>
        </SwitchCase>
    </Stack>
</template>
