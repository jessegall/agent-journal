<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import Button from "@components/button/Button.vue";
import Dialog from "@components/dialog/Dialog.vue";
import ChoiceField from "@components/form/ChoiceField.vue";
import EntryField from "@components/form/EntryField.vue";
import Field from "@components/form/Field.vue";
import Select from "@components/form/Select.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { CreationFieldData, CreationFormData, DialogDraftData } from "@/generated/types/core";
import { store as storeDraft } from "@generated/routes/drafts";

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

type FieldValue = string | string[] | Record<string, string>[];

function startValueOf(field: CreationFieldData): FieldValue {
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

// The sentence to draft from, and the draft that stood before it was sent, whose answer is not this dialog's.
const sentence = ref("");
const isDrafting = ref(false);
const draftBefore = ref<string | null>(props.draft?.id ?? null);
const refusal = ref<string | null>(null);

function requestDraft(): void {
    const fields = props.form.fields.map((field) => ({ name: field.name, label: field.label }));
    draftBefore.value = props.draft?.id ?? null;
    isDrafting.value = true;
    refusal.value = null;
    router.post(
        storeDraft.url(),
        { dialog: props.form.dialog, sentence: sentence.value, fields },
        { preserveState: true, preserveScroll: true, only: ["dialogDraft"] },
    );
}

/** Fills the fields from a new answer of the agent for this dialog, or shows its refusal. */
watch(
    () => props.draft,
    (draft) => {
        const isNewReply =
            draft !== null &&
            draft.dialog === props.form.dialog &&
            draft.id !== draftBefore.value &&
            draft.status !== "waiting";

        if (!isDrafting.value || !isNewReply) return;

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
        <template v-if="isDrafted || form.fields.length > 0">
            <div class="px-4 py-3.5">
                <template v-if="isDrafted">
                    <form class="mb-3 flex items-end gap-2" data-creation-draft @submit.prevent="requestDraft">
                        <Field
                            v-model="sentence"
                            class="flex-1"
                            label="Describe it in a sentence"
                            placeholder="An agent fills the fields for you"
                            data-creation-sentence
                            @submit="requestDraft"
                        />
                        <Button
                            variant="bordered"
                            :pending="isDrafting"
                            :disabled="sentence.trim() === ''"
                            data-creation-draft-send
                            @click="requestDraft"
                            >{{ isDrafting ? "Drafting…" : "Draft" }}</Button
                        >
                    </form>
                    <template v-if="refusal">
                        <p class="mb-3 text-small text-danger" role="alert" data-creation-draft-refusal>
                            {{ refusal }}
                        </p>
                    </template>
                </template>
                <form class="flex flex-col gap-3" data-creation-form @submit.prevent="send">
                    <template v-for="field in form.fields" :key="field.name">
                        <SwitchCase :value="field.type">
                            <template #choice>
                                <Field
                                    v-slot="{ id, describedBy }"
                                    :label="field.label"
                                    :hint="field.hint"
                                    :error="errorOf(field.name)"
                                    :data-creation-field="field.name"
                                >
                                    <Select
                                        :id="id"
                                        v-model="values[field.name] as string"
                                        :options="optionsOf(field)"
                                        :invalid="errorOf(field.name) !== undefined"
                                        :aria-label="field.label"
                                        :aria-describedby="describedBy"
                                    />
                                </Field>
                            </template>
                            <template #choices>
                                <ChoiceField
                                    v-model="values[field.name] as string[]"
                                    :label="field.label"
                                    :options="field.options"
                                    :placeholder="field.placeholder ?? undefined"
                                    :hint="field.hint"
                                    :error="errorOf(field.name)"
                                    :data-creation-field="field.name"
                                />
                            </template>
                            <template #entries>
                                <EntryField
                                    v-model="values[field.name] as Record<string, string>[]"
                                    :label="field.label"
                                    :columns="field.columns"
                                    :add-label="field.addLabel"
                                    :placeholder="field.placeholder ?? undefined"
                                    :hint="field.hint"
                                    :error="errorOf(field.name)"
                                    :data-creation-field="field.name"
                                />
                            </template>
                            <template #default>
                                <Field
                                    v-model="values[field.name] as string"
                                    :label="field.label"
                                    :multiline="field.type === 'multiline'"
                                    :hint="field.hint"
                                    :error="errorOf(field.name)"
                                    :placeholder="field.placeholder ?? undefined"
                                    :data-creation-field="field.name"
                                    @submit="send"
                                />
                            </template>
                        </SwitchCase>
                    </template>
                </form>
            </div>
        </template>
        <template #footer>
            <Button variant="ghost" @click="emit('close')">{{ form.cancel }}</Button>
            <Button variant="primary" :pending="values.processing" data-creation-send @click="send">{{
                form.submit
            }}</Button>
        </template>
    </Dialog>
</template>
