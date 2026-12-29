<script setup lang="ts">
import type { CreationValue } from "@components/dialog/creationValues";
import CreationField from "@components/dialog/CreationField.vue";
import { useForm } from "@inertiajs/vue3";
import { computed, ref, useId, watch } from "vue";
import Dialog from "@components/dialog/Dialog.vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import DraftConflictNote from "@components/dialog/DraftConflictNote.vue";
import DraftBar from "@components/dialog/DraftBar.vue";
import type { CreationFieldData, CreationFormData, DialogDraftData } from "@/generated/types/core";
import { translate } from "@shared/translate";

/**
 * The dialog of a new record: the form's fields, posted to its address. It closes when the post is accepted and shows a
 * refusal under its field. Mount it again each time it opens; a drafted dialog also takes a sentence for an agent to fill
 * the fields from. A choice whose options the server searches asks to be read again, with what was typed or with a
 * drafted value that it was not given.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        open: boolean;
        form: CreationFormData;
        isDrafted?: boolean;
        draft?: DialogDraftData | null;
        appears?: boolean;
    }>(),
    {
        appears: true,
        isDrafted: false,
        draft: null,
    },
);

const emit = defineEmits<{
    close: [];
    read: [asked: Record<string, string>];
}>();

const FIELD_NAMES = props.form.fields.map((field) => field.name);
const DRAFTED = translate("core.frontend.dialog.creation.drafted");
const LABELS = Object.fromEntries(props.form.fields.map((field) => [field.name, field.label]));

// ----------[ State ]----------

const sentence = ref("");
const isDraftTaken = ref(false);
const isDrafting = ref(false);
const refusal = ref<string | null>(null);
const conflicts = ref<Record<string, string>>({});
let requestedDraftId: string | null = null;
let submittedValues: Record<string, unknown> = {};
const values = useForm(Object.fromEntries(props.form.fields.map((field) => [field.name, startValueOf(field)])));

// ----------[ Composables ]----------

const FORM_ID = useId();

// ----------[ Computed ]----------

const isDraftOffered = computed(() => props.isDrafted && props.form.draftUrl !== null);

const conflictLabels = computed(() =>
    Object.keys(conflicts.value)
        .map((name) => LABELS[name])
        .join(", "),
);

const hasConflicts = computed(() => Object.keys(conflicts.value).length > 0);

// ----------[ Watchers ]----------

watch(() => props.draft, receive);

// ----------[ Lifecycle ]----------

for (const field of props.form.fields.filter((candidate) => candidate.parentName !== null)) {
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

    return field.value ?? "";
}

function optionsOf(field: CreationFieldData): CreationFieldData["options"] {
    const parentName = field.parentName;

    if (parentName === null) return field.options;

    return field.options.filter((option) => option.parentValue === values[parentName]);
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
    if (props.form.draftUrl === null || isDrafting.value || sentence.value.trim() === "") return;

    const fields = props.form.fields.map((field) => ({ name: field.name, label: field.label }));
    submittedValues = Object.fromEntries(FIELD_NAMES.map(snapshotOf));
    requestedDraftId = null;
    conflicts.value = {};
    isDrafting.value = true;
    isDraftTaken.value = false;
    refusal.value = null;
    useForm({ dialog: props.form.dialog.key, sentence: sentence.value, fields }).post(props.form.draftUrl, {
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
        draft?.id === requestedDraftId && draft?.dialog.key === props.form.dialog.key && draft?.status !== "waiting";

    if (!isDrafting.value || !draft || !isReply) return;

    isDrafting.value = false;
    refusal.value = draft.refusal;
    isDraftTaken.value = draft.refusal === null;

    for (const [name, value] of Object.entries(draft.values)) {
        if (name in values) fillDraftValue(name, value);
    }
}

function fillDraftValue(name: string, value: string): void {
    if (values[name] === submittedValues[name]) take(name, value);
    else conflicts.value = { ...conflicts.value, [name]: value };
}

function take(name: string, value: string): void {
    values[name] = value;

    const field = props.form.fields.find((candidate) => candidate.name === name);

    if (field?.searchesServer && !field.options.some((option) => option.value === value)) {
        emit("read", { chosen: value });
    }
}

function useDraft(): void {
    for (const [name, value] of Object.entries(conflicts.value)) take(name, value);

    conflicts.value = {};
}

function stopDraft(): void {
    requestedDraftId = null;
    stopDrafting();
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
    <Dialog v-bind="{ open, appears, title: form.title }" @close="emit('close')">
        <template v-if="form.description" #description>{{ form.description }}</template>
        <template v-if="isDraftOffered">
            <DraftBar
                v-model="sentence"
                :is-drafting="isDrafting"
                :refusal="refusal"
                @draft="requestDraft"
                @stop="stopDraft"
            />
        </template>
        <form
            v-show="form.fields.length > 0"
            :id="FORM_ID"
            class="flex flex-col gap-4 px-4 pt-3.5 pb-4"
            data-creation-form
            @submit.prevent="send"
        >
            <template v-for="field in form.fields" :key="field.name">
                <CreationField
                    v-model="values[field.name]!"
                    :field="field"
                    :options="optionsOf(field)"
                    :is-label-hidden="form.fields.length === 1"
                    :is-drafting="isDrafting"
                    :error="errorOf(field.name)"
                    @submit="send"
                    @search="emit('read', { words: $event })"
                />
            </template>
        </form>
        <template v-if="hasConflicts || isDraftTaken" #secondary>
            <template v-if="hasConflicts">
                <DraftConflictNote :fields="conflictLabels" @use="useDraft" />
            </template>
            <template v-else>
                <p class="m-0 text-small text-text-3" role="status" data-creation-drafted>{{ DRAFTED }}</p>
            </template>
        </template>
        <template #footer>
            <GhostButton @click="emit('close')">{{ form.cancel }}</GhostButton>
            <PrimaryButton type="submit" :form="FORM_ID" :pending="values.processing" data-creation-send>
                {{ form.submit }}
            </PrimaryButton>
        </template>
    </Dialog>
</template>
