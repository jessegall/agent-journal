<script setup lang="ts">
import { computed, ref } from "vue";
import { useGuidedCreation } from "@/components/creation/guidedCreation";
import { keyedPost } from "@/framework/keyedPost";
import { newRequestId } from "@/library/requestId";
import { useProject } from "@/composables/useProject";
import { useToasts } from "@/composables/useToasts";
import Button from "./Button.vue";
import Dialog from "./Dialog.vue";
import DraftedBanner from "./DraftedBanner.vue";
import Field from "./Field.vue";
import Select from "./Select.vue";
import CreationChoices from "./CreationChoices.vue";

/**
 * A list's New button that opens a dialog of the record's fields and sends them once under its request key. Under All
 * projects it also asks which project the record belongs to. When an agent can draft the record, its menu offers that
 * too: the agent asks a few questions and the dialog opens with what it drafted.
 */
const props = withDefaults(
    defineProps<{
        label: string;
        title: string;
        sendLabel: string;
        confirmation: string;
        url: string;
        fields: readonly {
            name: string;
            label: string;
            multiline?: boolean;
            options?: readonly { value: string; label: string }[];
        }[];
        noun?: string;
        plainWay?: string;
        guidedWay?: string;
        // A record that may belong to no project offers Global after the projects.
        allowsGlobal?: boolean;
    }>(),
    { noun: undefined, plainWay: "Write it yourself", guidedWay: "Write it with an agent", allowsGlobal: false },
);

const { ask } = useGuidedCreation();
const { projects, selected } = useProject();
// The projects to choose from, with Global after them for a record that may belong to no project.
const projectOptions = computed(() => {
    const options = projects.value.map((each) => ({ value: each.id, label: each.label }));

    if (props.allowsGlobal) {
        options.push({ value: "global", label: "Global" });
    }

    return options;
});
const toasts = useToasts();
const isOpen = ref(false);
const values = ref<Record<string, string>>({});
const project = ref<string | null>(null);
const errors = ref<Record<string, string>>({});
const draftedBy = ref<string | null>(null);
const isSending = ref(false);
let requestId = newRequestId();

function open(): void {
    isOpen.value = true;
}

function close(): void {
    isOpen.value = false;
    values.value = {};
    errors.value = {};
    draftedBy.value = null;
    requestId = newRequestId();
}

function startGuided(): void {
    if (props.noun === undefined) return;
    isOpen.value = false;
    ask({
        noun: props.noun,
        onDraft: (draft) => {
            values.value = { ...draft.fields };
            draftedBy.value = draft.agent;
            isOpen.value = true;
        },
    });
}

function send(): void {
    isSending.value = true;
    errors.value = {};
    const body =
        selected.value === null && project.value !== null ? { ...values.value, project: project.value } : values.value;
    keyedPost(props.url, body, requestId, {
        onAccepted: () => {
            toasts.show({ key: requestId, type: "success", title: props.confirmation, href: "" });
            close();
        },
        onRefused: (reason, field) => (errors.value = { [field ?? "command"]: reason ?? "It was not saved." }),
        onUncertain: () => (errors.value = { command: "The journal did not answer; send it again." }),
        onFinish: () => (isSending.value = false),
    });
}
</script>

<template>
    <template v-if="noun">
        <CreationChoices
            :label="label"
            :menu-label="title"
            :noun="noun"
            :plain-way="plainWay"
            :guided-way="guidedWay"
            @plain="open"
            @guided="startGuided"
        />
    </template>
    <template v-else>
        <Button variant="bordered" size="small" data-creation-open @click="open">{{ label }}</Button>
    </template>
    <Dialog :open="isOpen" :title="title" @close="close">
        <form class="flex flex-col gap-3" data-creation-form @submit.prevent="send">
            <template v-if="draftedBy !== null">
                <DraftedBanner :agent="draftedBy" />
            </template>
            <template v-for="field in fields" :key="field.name">
                <template v-if="field.options">
                    <Field :label="field.label" :error="errors[field.name]" :data-creation-field="field.name">
                        <Select
                            :model-value="values[field.name] ?? null"
                            :options="field.options"
                            :placeholder="`Choose a ${field.label.toLowerCase()}`"
                            @update:model-value="(chosen: string | null) => (values[field.name] = chosen ?? '')"
                        />
                    </Field>
                </template>
                <template v-else>
                    <Field
                        v-model="values[field.name]"
                        :label="field.label"
                        :multiline="field.multiline"
                        :error="errors[field.name]"
                        :data-creation-field="field.name"
                    />
                </template>
            </template>
            <template v-if="selected === null && projects.length > 0">
                <Select v-model="project" :options="projectOptions" placeholder="Choose a project" />
            </template>
            <template v-if="errors.command || errors.project">
                <p role="alert" class="text-small text-danger">{{ errors.command ?? errors.project }}</p>
            </template>
        </form>
        <template #footer>
            <template v-if="noun">
                <Button variant="ghost" @click="startGuided">{{ guidedWay }} instead</Button>
            </template>
            <Button variant="ghost" @click="close">Cancel</Button>
            <Button variant="primary" :pending="isSending" data-creation-send @click="send">{{ sendLabel }}</Button>
        </template>
    </Dialog>
</template>
