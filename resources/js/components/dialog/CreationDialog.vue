<script setup lang="ts">
import { FIELD_DISABLED, type CreationValue } from "@components/dialog/creationValues";
import CreationField from "@components/dialog/CreationField.vue";
import { useForm } from "@inertiajs/vue3";
import { computed, provide, ref, watch } from "vue";
import Dialog from "@components/dialog/Dialog.vue";
import Field from "@components/form/Field.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import DraftConflictNote from "@components/dialog/DraftConflictNote.vue";
import DraftingOffNote from "@components/dialog/DraftingOffNote.vue";
import type { CreationFieldData, CreationFormData, DialogDraftData } from "@/generated/types/core";
import { translate } from "@shared/translate";

/**
 * The dialog of a new record: the fields its form names, with the form's own texts, posted to the form's address. It
 * closes when the post is accepted; a refusal shows under the field it names. Each field starts with the value the form
 * gives it; mount the dialog anew each time it opens. A drafted dialog also takes a sentence an agent fills the fields
 * from.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        open: boolean;
        form: CreationFormData;
        isDrafted?: boolean;
        draft?: DialogDraftData | null;
    }>(),
    {
        isDrafted: false,
        draft: null,
    },
);

const emit = defineEmits<{
    close: [];
}>();

const FIELD_NAMES = props.form.fields.map((field) => field.name);
const LABELS = Object.fromEntries(props.form.fields.map((field) => [field.name, field.label]));

// ----------[ State ]----------

const sentence = ref("");
const isDrafting = ref(false);
const refusal = ref<string | null>(null);
const conflicts = ref<Record<string, string>>({});
let requestedDraftId: string | null = null;
let submittedValues: Record<string, unknown> = {};
const values = useForm(Object.fromEntries(props.form.fields.map((field) => [field.name, startValueOf(field)])));

// ----------[ Computed ]----------

const isDraftOffered = computed(() => props.isDrafted && props.form.draftUrl !== null);

const conflictLabels = computed(() =>
    Object.keys(conflicts.value)
        .map((name) => LABELS[name])
        .join(", "),
);

const hasConflicts = computed(() => Object.keys(conflicts.value).length > 0);
const isDraftingOff = computed(() => Boolean(props.form.draftingOff));

// ----------[ Watchers ]----------

watch(() => props.draft, receive);

// ----------[ Lifecycle ]----------

provide(FIELD_DISABLED, isDisabled);

for (const field of props.form.fields.filter((candidate) => candidate.parentName !== null)) {
    if (field.type === "toggle") {
        watch(
            () => isDisabled(field),
            (isOff) => {
                if (isOff) values[field.name] = "0";
            },
            { immediate: true, flush: "sync" },
        );
        continue;
    }

    watch(
        () => optionsOf(field).map((option) => option.value),
        (offered) => {
            if (!offered.includes(values[field.name] as string)) values[field.name] = offered[0] ?? "";
        },
    );
}

// ----------[ Methods ]----------

function startValueOf(field: CreationFieldData): CreationValue {
    if (field.type === "choices") return [...field.chosen];
    if (field.type === "files") return [];

    return field.type === "entries" ? field.entries.map((entry) => ({ ...entry })) : (field.value ?? "");
}

function optionsOf(field: CreationFieldData): CreationFieldData["options"] {
    const parentName = field.parentName;

    if (parentName === null) return field.options;

    return field.options.filter((option) => option.parentValue === values[parentName]);
}

function isDisabled(field: CreationFieldData): boolean {
    return field.type === "toggle" && field.parentName !== null && values[field.parentName] !== "1";
}

function errorOf(name: string): string | undefined {
    const key = Object.keys(values.errors).find(
        (path) => path.split(".").find((segment) => FIELD_NAMES.includes(segment)) === name,
    );

    return key === undefined ? undefined : values.errors[key];
}

function send(): void {
    values.transform((sent) => ({ ...sent, labels: LABELS }));
    values.post(props.form.url, { preserveScroll: true, onSuccess: () => emit("close") });
}

function requestDraft(): void {
    if (props.form.draftUrl === null || isDrafting.value) return;

    const fields = props.form.fields.map((field) => ({ name: field.name, label: field.label }));
    submittedValues = Object.fromEntries(FIELD_NAMES.map(snapshotOf));
    requestedDraftId = null;
    conflicts.value = {};
    isDrafting.value = true;
    refusal.value = null;
    useForm({ dialog: props.form.dialog, sentence: sentence.value, fields }).post(props.form.draftUrl, {
        preserveState: true,
        preserveScroll: true,
        only: ["dialogDraft"],
        onSuccess: requested,
        onError: stopDrafting,
        onHttpException: stopDraftingWithoutModal,
        onNetworkError: stopDraftingWithoutModal,
        onCancel: stopDrafting,
    });
}

function snapshotOf(name: string): [string, unknown] {
    return [name, JSON.parse(JSON.stringify(values[name]))];
}

function requested(page: { props: Record<string, unknown> }): void {
    const created = page.props.dialogDraft as DialogDraftData | null | undefined;

    requestedDraftId = created?.id ?? null;
    receive(created ?? null);
}

function receive(draft: DialogDraftData | null | undefined): void {
    const isReply =
        draft?.id === requestedDraftId && draft?.dialog === props.form.dialog && draft?.status !== "waiting";

    if (!isDrafting.value || !draft || !isReply) return;

    isDrafting.value = false;
    refusal.value = draft.refusal;

    for (const [name, value] of Object.entries(draft.values)) {
        if (name in values) fillDraftValue(name, value);
    }
}

function fillDraftValue(name: string, value: string): void {
    if (values[name] === submittedValues[name]) values[name] = value;
    else conflicts.value = { ...conflicts.value, [name]: value };
}

function useDraft(): void {
    for (const [name, value] of Object.entries(conflicts.value)) values[name] = value;

    conflicts.value = {};
}

function stopDrafting(): void {
    isDrafting.value = false;
}

function stopDraftingWithoutModal(): false {
    isDrafting.value = false;

    return false;
}
</script>

<template>
    <Dialog :open="open" :title="form.title" @close="emit('close')">
        <template v-if="isDraftOffered || form.fields.length > 0">
            <div class="px-4 py-3.5">
                <template v-if="isDraftOffered">
                    <form class="mb-3 flex items-end gap-2" data-creation-draft @submit.prevent="requestDraft">
                        <Field
                            v-model="sentence"
                            :disabled="isDraftingOff"
                            class="flex-1"
                            :label="translate('core.frontend.dialog.creation.describe_it_in_a')"
                            :placeholder="translate('core.frontend.dialog.creation.an_agent_fills_the')"
                            data-creation-sentence
                            @submit="requestDraft"
                        />
                        <SecondaryButton
                            :pending="isDrafting"
                            :disabled="isDraftingOff || isDrafting || sentence.trim() === ''"
                            data-creation-draft-send
                            @click="requestDraft"
                        >
                            {{ isDrafting ? "Drafting…" : "Draft" }}
                        </SecondaryButton>
                    </form>
                    <template v-if="form.draftingOff">
                        <DraftingOffNote :drafting-off="form.draftingOff" />
                    </template>
                    <template v-if="hasConflicts">
                        <DraftConflictNote :fields="conflictLabels" @use="useDraft" />
                    </template>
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
