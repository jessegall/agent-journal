<script setup lang="ts">
import { computed, ref } from "vue";
import type { FormData } from "@/generated/types/core";
import { useGuidedCreation } from "@components/creation/guidedCreation";
import { useKeyedForm } from "@/framework/keyedPost";
import { newRequestId } from "@shared/requestId";
import { useProjectChoice } from "@/composables/useProjectChoice";
import { useToasts } from "@/composables/useToasts";
import Button from "@components/button/Button.vue";
import Dialog from "@components/dialog/Dialog.vue";
import DraftedBanner from "@components/feedback/DraftedBanner.vue";
import Field from "@components/form/Field.vue";
import Select from "@components/form/Select.vue";

/**
 * The dialog of a new record's fields, opened by the page's New action, that sends them once under its request key.
 * Under All projects it also asks which project the record belongs to. When an agent drafts the record, the agent asks
 * a few questions and the dialog opens with what it drafted. creationDialogAction makes the page's New action for it.
 */
const props = defineProps<{ form: FormData }>();

const { ask: request } = useGuidedCreation();
const choice = useProjectChoice(() => props.form.allowsGlobal);
const { project, isAsked: isProjectRequested, options: projectOptions } = choice;
const toasts = useToasts();
const isOpen = ref(false);
const values = ref<Record<string, string>>({});
const { form: creation, send: post, retry, uncertain, checkingReceipt } = useKeyedForm();
const draftedBy = ref<string | null>(null);
const requestNotice = ref("");

function open(): void {
    isOpen.value = true;
}

function close(): void {
    isOpen.value = false;
    values.value = {};
    creation.clearErrors();
    requestNotice.value = "";
    draftedBy.value = null;
    uncertain.value = undefined;
}

function startGuided(): void {
    if (props.form.draftNoun === null) return;
    isOpen.value = false;
    request({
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
    if (creation.processing || checkingReceipt.value || uncertain.value !== undefined) return;

    requestNotice.value = "";
    const requestId = newRequestId();
    const body = props.form.usesProject === false ? values.value : choice.withProject(values.value);
    post(props.form.url, body, requestId, {
        onAccepted: () => {
            toasts.show({ key: requestId, type: "success", title: props.form.confirmation, href: null, projectId: null });
            close();
        },
        onUncertain: () => (requestNotice.value = "The journal did not answer."),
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
                    <Field :label="field.label" :error="creation.errors[field.name]" :data-creation-field="field.name">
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
                        :error="creation.errors[field.name]"
                        :data-creation-field="field.name"
                    />
                </template>
            </template>
            <template v-if="form.usesProject !== false && isProjectRequested">
                <Select v-model="project" :options="projectOptions" placeholder="Choose a project" />
            </template>
            <p v-if="uncertain && requestNotice" role="status" class="text-small">{{ requestNotice }}</p>
            <template v-if="creation.errors.command || creation.errors.project">
                <p role="alert" class="text-small text-danger">{{ creation.errors.command ?? creation.errors.project }}</p>
            </template>
        </form>
        <template #footer>
            <template v-if="form.draftNoun">
                <Button variant="ghost" @click="startGuided">{{ form.guidedWay }} instead</Button>
            </template>
            <Button variant="ghost" @click="close">Cancel</Button>
            <Button v-if="uncertain" variant="bordered" :pending="checkingReceipt" @click="retry">Check request</Button>
            <Button variant="primary" :pending="creation.processing" :disabled="!!uncertain" data-creation-send @click="send">{{ form.sendLabel }}</Button>
        </template>
    </Dialog>
</template>
