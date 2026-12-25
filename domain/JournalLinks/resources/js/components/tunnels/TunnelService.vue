<script setup lang="ts">
import { computed, ref } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import ChoiceMark from "@components/form/ChoiceMark.vue";
import SignInForm from "@components/form/SignInForm.vue";
import type { TunnelServiceData } from "@generated/types/journallinks";
import { translate } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";
import AddressQuestion from "./AddressQuestion.vue";
import AskedActionButton from "./AskedActionButton.vue";

/**
 * A service that can lead an address to this journal: whose sign-in it has, choosing it in place of the one in use, and
 * its form in place.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    service: TunnelServiceData;
    isFormOpen: boolean;
}>();

const emit = defineEmits<{
    open: [];
    close: [];
}>();

// ----------[ State ]----------

const isSwitching = ref(false);
const newAccount = ref("");
const goOn = ref<(() => void) | null>(null);

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ Computed ]----------

const letter = computed(() => props.service.name.charAt(0));
const isAsked = computed(() => isSwitching.value || goOn.value !== null);
const isSignInOffered = computed(() => props.service.canSignIn && !props.isFormOpen);

// ----------[ Methods ]----------

function pick(): void {
    if (props.service.isUsed) return;
    if (!props.service.use) return emit("open");
    if (props.service.question) return void (isSwitching.value = true);

    choose(props.service.use);
}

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
    if (goOn.value) goOn.value();
    else if (props.service.use) choose(props.service.use);

    dismiss();
}

function dismiss(): void {
    isSwitching.value = false;
    goOn.value = null;
}
</script>

<template>
    <div class="border-b border-line" :data-tunnel-service="service.key">
        <div class="flex min-h-17 items-center gap-3 py-2 @2xl/page:min-h-15">
            <button
                type="button"
                role="radio"
                class="group/choice -mr-0.5 -ml-1.5 grid size-7 flex-none place-items-center rounded-full focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus pointer-coarse:-ml-3.5 pointer-coarse:size-11"
                :aria-checked="service.isUsed"
                :aria-label="service.name"
                data-tunnel-pick
                @click="pick"
            >
                <ChoiceMark :is-chosen="service.isUsed" />
            </button>
            <span
                class="grid size-8 flex-none place-items-center rounded-lg bg-chip text-body font-semibold text-text-2"
                aria-hidden="true"
            >
                {{ letter }}
            </span>
            <span class="min-w-0 flex-1 text-body">
                <b class="block font-medium text-text">{{ service.name }}</b>
                <small class="block text-field wrap-anywhere text-text-3">{{ service.line }}</small>
            </span>
            <template v-if="service.isOpen && !service.canSignIn">
                <span class="flex-none text-body font-medium text-text-2">
                    {{ translate("journal-links.frontend.tunnels.in_use") }}
                </span>
            </template>
            <template v-else-if="service.use">
                <AskedActionButton :action="service.use" :question="service.question" data-tunnel-use />
            </template>
            <template v-if="isSignInOffered">
                <SecondaryButton data-tunnel-sign-in @click="emit('open')">
                    {{ translate("journal-links.frontend.tunnels.sign_in") }}
                </SecondaryButton>
            </template>
        </div>
        <template v-if="isFormOpen">
            <div class="flex flex-col gap-3.5 pt-1 pb-5.5 @2xl/page:pl-19">
                <template v-if="service.warning">
                    <p class="text-field text-tone-warn" data-tunnel-warning>{{ service.warning }}</p>
                </template>
                <SignInForm
                    :form="service.form"
                    :asks-first="asksFirst"
                    cancelable
                    @ask="ask"
                    @cancel="emit('close')"
                    @done="emit('close')"
                />
            </div>
        </template>
        <template v-if="service.question">
            <AddressQuestion
                :open="isAsked"
                :question="service.question"
                :name="newAccount"
                @close="dismiss"
                @confirm="confirm"
            />
        </template>
    </div>
</template>
