<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Field from "@components/form/Field.vue";
import KeyField from "@components/form/KeyField.vue";
import type { SignInFieldData, SignInFormData } from "@generated/types/core";
import { translate } from "@shared/translate";

/**
 * The form someone signs in to a service with. A field the service only needs at times comes as a step of its own, once
 * the service asks for it. A key someone made at the service can be pasted in place of it all, when the service takes one.
 * What is typed is never kept by the browser. The page around it may have something asked before it is sent.
 */

// ----------[ Types ]----------

interface SavedKey {
    name: string;
    token: string;
}

// ----------[ Setup ]----------

const props = defineProps<{
    form: SignInFormData;
    cancelable?: boolean;
    needsConfirmation?: (answers: Record<string, string>) => boolean;
}>();

const emit = defineEmits<{
    cancel: [];
    done: [];
    confirm: [answers: Record<string, string>, submit: () => void];
}>();

// ----------[ State ]----------

const savedKeys = ref<Record<string, SavedKey | null>>({});
const laterField = ref<SignInFieldData | null>(null);
const isPasting = ref(false);

const typed = useForm({
    answers: {} as Record<string, string>,
}).dontRemember("answers");

// ----------[ Computed ]----------

const askedFields = computed(() => props.form.fields.filter((field) => field.laterStep === null));
const firstFields = computed(() => (isPasting.value ? props.form.pastedKeyFields : askedFields.value));
const canPaste = computed(() => props.form.pastedKeyFields.length > 0 && !isPasting.value && !laterField.value);
const shownFields = computed(() => (laterField.value ? [laterField.value] : firstFields.value));
const errors = computed(() => typed.errors as Record<string, string | undefined>);
const isFilled = computed(() => shownFields.value.every((field) => typed.answers[field.name] || savedKeyOf(field)));
const submitLabel = computed(() => laterField.value?.laterStep?.submit ?? translate("core.frontend.sign_in.submit"));

const openAnswers = computed(() =>
    firstFields.value
        .filter((field) => field.type === "text")
        .map((field) => typed.answers[field.name])
        .join(" · "),
);

const notKept = computed(() =>
    shownFields.value
        .filter((field) => field.type === "password")
        .map((field) => translate("core.frontend.sign_in.not_kept", { field: field.label }))
        .join(" · "),
);

// ----------[ Methods ]----------

function savedKeyOf(field: SignInFieldData): SavedKey | null {
    return savedKeys.value[field.name] ?? null;
}

function send(): void {
    if (typed.processing || !isFilled.value) return;

    const answers = typedIn(firstFields.value);

    if (props.needsConfirmation?.(answers)) return emit("confirm", answers, submit);

    submit();
}

function submit(): void {
    const sentField = laterField.value;
    const fields = sentField ? [...firstFields.value, sentField] : firstFields.value;

    typed
        .transform(() => ({
            answers: typedIn(fields),
            keys: Object.fromEntries(fields.flatMap(tokenOf)),
        }))
        .post(props.form.storeHref, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: finish,
            onError: (refused) => showStepOf(refused, sentField),
        });
}

function typedIn(fields: SignInFieldData[]): Record<string, string> {
    return Object.fromEntries(fields.map((field) => [field.name, typed.answers[field.name] ?? ""]));
}

function tokenOf(field: SignInFieldData): [string, string][] {
    const saved = savedKeyOf(field);

    return saved ? [[field.name, saved.token]] : [];
}

function showStepOf(refused: Record<string, string>, sentField: SignInFieldData | null): void {
    const needed = props.form.fields.find((field) => field.laterStep !== null && field.name in refused) ?? null;

    if (needed && needed !== sentField) typed.clearErrors();

    laterField.value = needed;
}

function paste(): void {
    typed.clearErrors();
    isPasting.value = true;
}

function goBack(): void {
    typed.clearErrors();
    laterField.value = null;
    isPasting.value = false;
}

function finish(): void {
    typed.reset("answers");
    savedKeys.value = {};
    laterField.value = null;
    isPasting.value = false;

    emit("done");
}
</script>

<template>
    <form class="flex flex-col gap-4" data-sign-in-form @submit.prevent="send">
        <template v-if="laterField?.laterStep">
            <p class="text-field text-text-2" data-sign-in-step>
                <b class="font-medium text-text">{{ laterField.laterStep.title }}</b>
                · {{ openAnswers }}
            </p>
        </template>
        <div class="grid items-start gap-x-4 gap-y-3.5 @2xl/page:grid-cols-[repeat(3,minmax(0,280px))]">
            <template v-for="field in shownFields" :key="field.name">
                <template v-if="field.type === 'key'">
                    <KeyField
                        v-model="typed.answers[field.name]"
                        v-model:saved="savedKeys[field.name]"
                        :label="field.label"
                        :hint="errors[field.name] ? undefined : (field.note ?? undefined)"
                        :error="errors[field.name]"
                        :picker="form.keyPicker"
                        :data-sign-in-field="field.name"
                        @submit="send"
                    />
                </template>
                <template v-else>
                    <Field
                        v-model="typed.answers[field.name]"
                        :label="field.label"
                        :hint="errors[field.name] ? undefined : field.note"
                        :error="errors[field.name]"
                        :secret="field.type === 'password'"
                        :data-sign-in-field="field.name"
                        @submit="send"
                    />
                </template>
            </template>
        </div>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-2 text-small text-text-3">
            <PrimaryButton type="submit" :pending="typed.processing" :disabled="!isFilled" data-sign-in-submit>
                {{ submitLabel }}
            </PrimaryButton>
            <template v-if="laterField || isPasting">
                <GhostButton data-sign-in-back @click="goBack">{{ translate("core.frontend.words.back") }}</GhostButton>
            </template>
            <template v-else-if="cancelable">
                <GhostButton data-sign-in-cancel @click="emit('cancel')">
                    {{ translate("core.frontend.words.cancel") }}
                </GhostButton>
            </template>
            <span>{{ notKept }}</span>
            <template v-if="canPaste">
                <GhostButton class="ml-auto" data-sign-in-paste @click="paste">
                    {{ translate("core.frontend.sign_in.paste") }}
                </GhostButton>
            </template>
        </div>
    </form>
</template>
