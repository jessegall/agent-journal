<script setup lang="ts">
import { computed, ref } from "vue";
import SignInForm from "@components/form/SignInForm.vue";
import type { TunnelServiceData } from "@generated/types/journallinks";
import AddressQuestion from "./AddressQuestion.vue";

/**
 * Signs in to the service of a tunnel. It is confirmed first when that gives the journal another address, which chats do not know.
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
const held = ref<(() => void) | null>(null);

// ----------[ Computed ]----------

const isHeld = computed(() => held.value !== null);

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
        <SignInForm
            :form="service.form"
            :needs-confirmation="needsConfirmation"
            :cancelable="cancelable"
            @confirm="hold"
            @cancel="emit('close')"
            @done="emit('close')"
        />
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
