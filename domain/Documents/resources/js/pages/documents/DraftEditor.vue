<script setup lang="ts">
import Input from "@components/form/Input.vue";
import Textarea from "@components/form/Textarea.vue";
import { router, useForm } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import type { DraftEditorSectionData } from "@generated/types/documents";
import { saveDraft, closeDraft } from "@generated/routes/documents";
import { useRecordProps } from "@shared/useRecordQuery";
import { useKeyedForm } from "@shared/keyedPost";
import { newRequestId } from "@shared/requestId";
import Button from "@components/button/Button.vue";
import FormErrors from "@components/form/FormErrors.vue";
import CopyButton from "@components/button/CopyButton.vue";

/**
 * The editor of the viewer's own draft, mounted across the document's tabs. A refused save keeps the unsent text and
 * offers to reload or copy it, never merging; a newer version shows as a conflict, and leaving with unsent text asks
 * first only when the editor would close.
 */
const props = defineProps<DraftEditorSectionData>();

const form = useForm({
    token: props.draft.token,
    version: props.draft.version,
    title: props.draft.title,
    abstract: props.draft.abstract,
    body: props.draft.body,
});

const saving = useKeyedForm();
const closing = useKeyedForm();
const writes = [saving, closing];
const unconfirmed = computed(() => writes.find((write) => write.uncertain.value !== undefined));
const isBusy = computed(() => writes.some((write) => write.form.processing || write.checkingReceipt.value));
const isConflicted = ref(false);
const takesNextDraft = ref(false);
const recordProps = useRecordProps();

watch(
    () => props.draft,
    (draft) => {
        // A draft that arrives while this editor's own save is sending is that save's result, never a conflict.
        if (draft.token !== form.token || !form.isDirty || saving.form.processing || takesNextDraft.value) {
            form.defaults({
                token: draft.token,
                version: draft.version,
                title: draft.title,
                abstract: draft.abstract,
                body: draft.body,
            });
            form.reset();
            isConflicted.value = false;
            takesNextDraft.value = false;

            return;
        }

        isConflicted.value = draft.version !== form.version;
    },
);

function save(): void {
    if (isBusy.value || unconfirmed.value) return;

    saving.send(saveDraft({ document: props.number }), form.data(), newRequestId(), {
        onAccepted: () => form.defaults(),
        onUncertain: () => undefined,
    }, recordProps);
}

function close(): void {
    if (isBusy.value || unconfirmed.value) return;

    closing.send(closeDraft({ document: props.number }), { token: form.token, version: form.version }, newRequestId(), {
        onUncertain: () => undefined,
    });
}

function refresh(): void {
    takesNextDraft.value = true;
    router.reload({ only: recordProps });
}

function disposesEditor(visit: { method: string; url: URL; only: string[] }): boolean {
    if (visit.method !== "get") {
        return false;
    }

    if (visit.only.length > 0 && !visit.only.some((key) => recordProps.includes(key))) {
        return false;
    }

    return visit.url.pathname !== window.location.pathname;
}

function warnBeforeUnload(event: BeforeUnloadEvent): void {
    if (form.isDirty) {
        event.preventDefault();
    }
}

let stopListening: () => void = () => {};

onMounted(() => {
    window.addEventListener("beforeunload", warnBeforeUnload);
    stopListening = router.on("before", (event) => {
        if (!form.isDirty || !disposesEditor(event.detail.visit)) {
            return true;
        }

        return window.confirm("Your draft has unsaved text. Leave and discard it?");
    });
});

onBeforeUnmount(() => {
    window.removeEventListener("beforeunload", warnBeforeUnload);
    stopListening();
});
</script>

<template>
    <form class="flex flex-col gap-2" @submit.prevent="save">
        <p class="text-text-3">
            Your draft, version {{ draft.version }}, from revision {{ draft.baseRevisionNumber }}.
        </p>
        <template v-if="isConflicted">
            <p role="alert" class="text-warn">
                A newer version of this draft was saved elsewhere. Your text here is kept: copy it, then refresh to see
                the newer one.
            </p>
        </template>
        <Input v-model="form.title" aria-label="Title" placeholder="Title" />
        <Input v-model="form.abstract" aria-label="Abstract" placeholder="One line saying what it is" />
        <Textarea v-model="form.body" class="font-mono" aria-label="Text" :rows="16" />
        <div class="flex gap-2">
            <Button
                type="submit"
                variant="primary"
                :pending="saving.form.processing"
                :disabled="isBusy || isConflicted || !!unconfirmed"
                >Save</Button
            >
            <Button :pending="closing.form.processing" :disabled="isBusy || form.isDirty || !!unconfirmed" @click="close">Close</Button>
            <Button v-if="unconfirmed" :pending="unconfirmed.checkingReceipt.value" @click="unconfirmed.retry">Check draft change</Button>
        </div>
        <template v-if="saving.form.hasErrors || closing.form.hasErrors || isConflicted">
            <div class="flex gap-2">
                <Button @click="refresh">Refresh</Button>
                <CopyButton :text="form.body" label="Copy my text" caption="Copy my text" />
            </div>
        </template>
        <FormErrors :errors="saving.form.errors" />
        <FormErrors :errors="closing.form.errors" />
    </form>
</template>
