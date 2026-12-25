<script setup lang="ts">
import { computed, ref } from "vue";
import SignInForm from "@components/form/SignInForm.vue";
import type { TunnelServiceData } from "@generated/types/journallinks";
import AddressQuestion from "./AddressQuestion.vue";

/**
 * Signs in to the service of a tunnel. It first asks when that gives the journal another address chats do not know.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    service: TunnelServiceData;
    cancelable?: boolean;
}>();

const emit = defineEmits<{
    close: [];
}>();

// ----------[ State ]----------

const newAccount = ref("");
const goOn = ref<(() => void) | null>(null);

// ----------[ Computed ]----------

const isAsked = computed(() => goOn.value !== null);

// ----------[ Methods ]----------

function asksFirst(answers: Record<string, string>): boolean {
    if (!props.service.question) return false;

    return !props.service.isUsed || changedAnswer(answers) !== null;
}

function changedAnswer(answers: Record<string, string>): string | null {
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

function ask(answers: Record<string, string>, send: () => void): void {
    newAccount.value = changedAnswer(answers) ?? "";
    goOn.value = send;
}

function confirm(): void {
    goOn.value?.();
    goOn.value = null;
}
</script>

<template>
    <div class="flex flex-col gap-3.5">
        <template v-if="service.warning">
            <p class="text-field text-tone-warn" data-tunnel-warning>{{ service.warning }}</p>
        </template>
        <SignInForm
            :form="service.form"
            :asks-first="asksFirst"
            :cancelable="cancelable"
            @ask="ask"
            @cancel="emit('close')"
            @done="emit('close')"
        />
        <template v-if="service.question">
            <AddressQuestion
                :open="isAsked"
                :question="service.question"
                :name="newAccount"
                @close="goOn = null"
                @confirm="confirm"
            />
        </template>
    </div>
</template>
