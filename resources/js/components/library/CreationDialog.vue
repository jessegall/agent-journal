<script setup lang="ts">
import { computed, ref } from "vue";
import type { CreationFormData } from "@/generated/types/core";
import { useGuidedCreation } from "@/components/creation/guidedCreation";
import { keyedPost } from "@/framework/keyedPost";
import { newRequestId } from "@/library/requestId";
import { useProjectChoice } from "@/composables/useProjectChoice";
import { useToasts } from "@/composables/useToasts";
import Button from "./Button.vue";
import Dialog from "./Dialog.vue";
import DraftedBanner from "./DraftedBanner.vue";
import Field from "./Field.vue";
import Select from "./Select.vue";

/**
 * The dialog of a new record's fields, opened by the page's New action, that sends them once under its request key.
 * Under All projects it also asks which project the record belongs to. When an agent drafts the record, the agent asks
 * a few questions and the dialog opens with what it drafted. creationDialogAction makes the page's New action for it.
 */
const props = defineProps<{ form: CreationFormData }>();

const { ask } = useGuidedCreation();
const choice = useProjectChoice(() => props.form.allowsGlobal);
const { project, isAsked: isProjectAsked, options: projectOptions } = choice;
const toasts = useToasts();
const isOpen = ref(false);
const values = ref<Record<string, string>>({});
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
    if (props.form.draftNoun === null) return;
    isOpen.value = false;
    ask({
        noun: props.form.draftNoun,
        onDraft: (draft) => {
            values.value = { ...draft.fields };
            draftedBy.value = draft.agent;
            isOpen.value = true;
        },
    });
}

defineExpose({ open, startGuided });

function send(): void {
    isSending.value = true;
    errors.value = {};
    const body = choice.withProject(values.value);
    keyedPost(props.form.url, body, requestId, {
        onAccepted: () => {
            toasts.show({ key: requestId, type: "success", title: props.form.confirmation, href: null });
            close();
        },
        onRefused: (reason, field) => (errors.value = { [field ?? "command"]: reason ?? "It was not saved." }),
        onUncertain: () => (errors.value = { command: "The journal did not answer; send it again." }),
        onFinish: () => (isSending.value = false),
    });
}
</script>

<template>
    <Dialog :open="isOpen" :title="form.title" @close="close">
        <form class="flex flex-col gap-3" data-creation-form @submit.prevent="send">
            <template v-if="draftedBy !== null">
                <DraftedBanner :agent="draftedBy" />
            </template>
            <template v-for="field in form.fields" :key="field.name">
                <template v-if="field.options.length > 0">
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
                        :multiline="field.isMultiline"
                        :error="errors[field.name]"
                        :data-creation-field="field.name"
                    />
                </template>
            </template>
            <template v-if="isProjectAsked">
                <Select v-model="project" :options="projectOptions" placeholder="Choose a project" />
            </template>
            <template v-if="errors.command || errors.project">
                <p role="alert" class="text-small text-danger">{{ errors.command ?? errors.project }}</p>
            </template>
        </form>
        <template #footer>
            <template v-if="form.draftNoun">
                <Button variant="ghost" @click="startGuided">{{ form.guidedWay }} instead</Button>
            </template>
            <Button variant="ghost" @click="close">Cancel</Button>
            <Button variant="primary" :pending="isSending" data-creation-send @click="send">{{ form.sendLabel }}</Button>
        </template>
    </Dialog>
</template>
