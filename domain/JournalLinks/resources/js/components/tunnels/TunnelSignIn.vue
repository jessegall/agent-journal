<script setup lang="ts">
import { computed, ref, watch } from "vue";
import SignInForm from "@components/form/SignInForm.vue";
import type { FoundSignInData, TunnelServiceData } from "@generated/types/journallinks";
import { useMediaMatch } from "@shared/useMediaMatch";
import { useNow } from "@shared/useNow";
import { useHostedActions } from "@shared/usePageActions";
import AddressQuestion from "./AddressQuestion.vue";
import FoundSignIn from "./FoundSignIn.vue";
import MachineLine from "./MachineLine.vue";

/**
 * Signs in to the service of a tunnel, with the form or with a sign-in that is already on the machine of the user. It is
 * confirmed first when that gives the journal another address, which chats do not know.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    service: TunnelServiceData;
    cancelable?: boolean;
}>();

const emit = defineEmits<{
    close: [];
}>();

const TOUCH_SCREEN = "(pointer: coarse)";
const MINUTE = 60_000;

// ----------[ State ]----------

const newAccount = ref("");
const held = ref<(() => void) | null>(null);

// ----------[ Composables ]----------

const { choose } = useHostedActions();
const now = useNow();
const hasNoTerminal = useMediaMatch(TOUCH_SCREEN);

// ----------[ Computed ]----------

const isHeld = computed(() => held.value !== null);
const found = computed(() => (hasNoTerminal.value ? [] : props.service.found));

const minutesLeft = computed(() => {
    if (hasNoTerminal.value || !props.service.machineLine) return 0;

    return Math.ceil((Date.parse(props.service.machineLine.expiresAt) - now.value.getTime()) / MINUTE);
});

const waitingLine = computed(() => (minutesLeft.value > 0 ? props.service.machineLine : null));

// ----------[ Watchers ]----------

watch(
    () => props.service.signedInAt,
    () => emit("close"),
);

// ----------[ Methods ]----------

function needsConfirmation(answers: Record<string, string>): boolean {
    if (!props.service.question) return false;

    return !props.service.isUsed || changedValue(answers) !== null;
}

function changedValue(answers: Record<string, string>): string | null {
    const changed = Object.entries(props.service.signedInAs).find(
        ([field, before]) => field in answers && plain(answers[field]) !== before,
    );

    return changed ? plain(answers[changed[0]]) : null;
}

function plain(answer: string): string {
    return answer
        .trim()
        .toLowerCase()
        .replace(/^https:\/\//, "")
        .replace(/\/$/, "");
}

function hold(answers: Record<string, string>, submit: () => void): void {
    newAccount.value = changedValue(answers) ?? "";
    held.value = submit;
}

function takeOver(signIn: FoundSignInData): void {
    const use = (): void => choose(signIn.use);

    if (needsConfirmation(signIn.answers)) return hold(signIn.answers, use);

    use();
}

function confirm(): void {
    held.value?.();
    held.value = null;
}
</script>

<template>
    <div class="flex flex-col gap-3.5">
        <template v-if="service.warning">
            <p class="text-field text-tone-warn" data-tunnel-warning>{{ service.warning }}</p>
        </template>
        <template v-if="waitingLine">
            <MachineLine :line="waitingLine" :minutes="minutesLeft" @cancel="choose(waitingLine.cancel)" />
        </template>
        <template v-else>
            <template v-for="signIn in found" :key="signIn.line">
                <FoundSignIn :found="signIn" @use="takeOver(signIn)" />
            </template>
            <SignInForm
                :form="service.form"
                :needs-confirmation="needsConfirmation"
                :cancelable="cancelable"
                @confirm="hold"
                @cancel="emit('close')"
                @done="emit('close')"
            />
        </template>
        <template v-if="service.question">
            <AddressQuestion
                :open="isHeld"
                :question="service.question"
                :name="newAccount"
                @close="held = null"
                @confirm="confirm"
            />
        </template>
    </div>
</template>
