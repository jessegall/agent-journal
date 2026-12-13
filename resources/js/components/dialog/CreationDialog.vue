<script setup lang="ts">
import type { CreationValue } from "@components/dialog/creationValues";
import CreationField from "@components/dialog/CreationField.vue";
import { router, useForm } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import Dialog from "@components/dialog/Dialog.vue";
import Field from "@components/form/Field.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import type { CreationFieldData, CreationFormData, DialogDraftData } from "@/generated/types/core";

/**
 * The dialog of a new record: the fields its form names, with the form's own texts, posted to the form's address. It
 * closes when the post is accepted; a refusal shows under the field it names. Each field starts with the value the form
 * gives it; mount the dialog when it opens. A drafted dialog also takes a sentence an agent fills the fields from.
 */
const props = withDefaults(
    defineProps<{ form: CreationFormData; isDrafted?: boolean; draft?: DialogDraftData | null }>(),
    {
        isDrafted: false,
        draft: null,
    },
);
const emit = defineEmits<{ close: [] }>();

const values = useForm(Object.fromEntries(props.form.fields.map((field) => [field.name, startValueOf(field)])));

function startValueOf(field: CreationFieldData): CreationValue {
    if (field.type === "choices") return [...field.chosen];

    return field.type === "entries" ? field.entries.map((entry) => ({ ...entry })) : field.value;
}

/** The options a field of one choice offers now: all of them, or those of what its parent field has chosen. */
function optionsOf(field: CreationFieldData): CreationFieldData["options"] {
    const parentName = field.parentName;

    if (parentName === null) return field.options;

    return field.options.filter((option) => option.parentValue === values[parentName]);
}

// A choice that its parent field no longer offers gives way to the first that it does.
for (const field of props.form.fields.filter((candidate) => candidate.parentName !== null)) {
    watch(
        () => optionsOf(field).map((option) => option.value),
        (offered) => {
            if (!offered.includes(values[field.name] as string)) values[field.name] = offered[0] ?? "";
        },
    );
}

const fieldNames = props.form.fields.map((field) => field.name);

// A refusal names its value by a path, such as requirements.0.command or access.folders. It shows under the first field
// the path names.
function errorOf(name: string): string | undefined {
    const key = Object.keys(values.errors).find(
        (path) => path.split(".").find((segment) => fieldNames.includes(segment)) === name,
    );

    return key === undefined ? undefined : values.errors[key];
}

// Each field's label goes along, so a refusal names the field as the dialog does.
const labels = Object.fromEntries(props.form.fields.map((field) => [field.name, field.label]));

function send(): void {
    values.transform((sent) => ({ ...sent, labels }));
    values.post(props.form.url, { preserveScroll: true, onSuccess: () => emit("close") });
}

// The sentence to draft from. The page's address names the draft it asked for, so any other draft is not this dialog's.
const sentence = ref("");
const isDrafting = ref(false);
const refusal = ref<string | null>(null);
const isDraftOffered = computed(() => props.isDrafted && props.form.draftUrl !== null);

function requestDraft(): void {
    if (props.form.draftUrl === null) return;

    const fields = props.form.fields.map((field) => ({ name: field.name, label: field.label }));
    isDrafting.value = true;
    refusal.value = null;
    router.post(
        props.form.draftUrl,
        { dialog: props.form.dialog, sentence: sentence.value, fields },
        { preserveState: true, preserveScroll: true, only: ["dialogDraft"], onError: stopDrafting },
    );
}

function stopDrafting(): void {
    isDrafting.value = false;
}

/** Fills the fields from a new answer of the agent for this dialog, or shows its refusal. */
watch(
    () => props.draft,
    (draft) => {
        const isReply = draft !== null && draft.dialog === props.form.dialog && draft.status !== "waiting";

        if (!isDrafting.value || !isReply) return;

        isDrafting.value = false;
        refusal.value = draft.refusal;

        for (const [name, value] of Object.entries(draft.values)) {
            if (name in values) values[name] = value;
        }
    },
);
</script>

<template>
    <Dialog :open="true" :title="form.title" @close="emit('close')">
        <template v-if="isDraftOffered || form.fields.length > 0">
            <div class="px-4 py-3.5">
                <template v-if="isDraftOffered">
                    <form class="mb-3 flex items-end gap-2" data-creation-draft @submit.prevent="requestDraft">
                        <Field
                            v-model="sentence"
                            class="flex-1"
                            label="Describe it in a sentence"
                            placeholder="An agent fills the fields for you"
                            data-creation-sentence
                            @submit="requestDraft"
                        />
                        <SecondaryButton
                            :pending="isDrafting"
                            :disabled="sentence.trim() === ''"
                            data-creation-draft-send
                            @click="requestDraft"
                        >
                            {{ isDrafting ? "Drafting…" : "Draft" }}
                        </SecondaryButton>
                    </form>
                    <template v-if="refusal">
                        <p class="mb-3 text-small text-danger" role="alert" data-creation-draft-refusal>
                            {{ refusal }}
                        </p>
                    </template>
                </template>
                <form class="flex flex-col gap-3" data-creation-form @submit.prevent="send">
                    <template v-for="field in form.fields" :key="field.name">
                        <CreationField
                            v-model="values[field.name]!"
                            :field="field"
                            :options="optionsOf(field)"
                            :error="errorOf(field.name)"
                            @submit="send"
                        />
                    </template>
                </form>
            </div>
        </template>
        <template #footer>
            <GhostButton @click="emit('close')">{{ form.cancel }}</GhostButton>
            <PrimaryButton :pending="values.processing" data-creation-send @click="send">
                {{ form.submit }}
            </PrimaryButton>
        </template>
    </Dialog>
</template>
