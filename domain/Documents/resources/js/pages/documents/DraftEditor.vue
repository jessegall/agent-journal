<script setup lang="ts">
import Input from "@components/form/Input.vue";
import Textarea from "@components/form/Textarea.vue";
import { router, useForm } from "@inertiajs/vue3";
import { onBeforeUnmount, onMounted, ref, watch } from "vue";
import type { DraftEditorPartData } from "@generated/types/documents";
import { useRecordProps } from "@shared/useRecordQuery";
import Button from "@components/button/Button.vue";
import FormErrors from "@components/form/FormErrors.vue";
import { formSendingHooks } from "@shared/usePageChanges";
import { useCopy } from "@shared/clipboard";

const { copy: copyText } = useCopy();

/**
 * The editor of the viewer's own draft, mounted across the document's tabs. A refused save keeps the unsent text and
 * offers to reload or copy it, never merging; a newer version shows as a conflict, and leaving with unsent text asks
 * first only when the editor would close.
 */
const props = defineProps<DraftEditorPartData>();

const form = useForm({
    token: props.draft.token,
    version: props.draft.version,
    title: props.draft.title,
    abstract: props.draft.abstract,
    body: props.draft.body,
});

const isConflicted = ref(false);
const takesNextDraft = ref(false);
const recordProps = useRecordProps();
const base = `/documents/docs/${props.number}`;

watch(
    () => props.draft,
    (draft) => {
        // A draft that arrives while this editor's own save is sending is that save's result, never a conflict.
        if (draft.token !== form.token || !form.isDirty || form.processing || takesNextDraft.value) {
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
    form.post(`${base}/save`, {
        preserveScroll: true,
        onSuccess: () => form.defaults(),
        ...formSendingHooks(),
    });
}

function close(): void {
    router.post(
        `${base}/close`,
        { token: form.token, version: form.version },
        // A refused close, such as Markdown that cannot be published, shows beside the text it is about.
        { preserveScroll: true, onError: (errors) => form.setError(errors), ...formSendingHooks() },
    );
}

function refresh(): void {
    takesNextDraft.value = true;
    router.reload({ only: recordProps });
}

function copy(): void {
    void copyText(form.body);
}

function disposesThisEditor(visit: { method: string; url: URL; only: string[] }): boolean {
    if (visit.method !== "get") {
        return false;
    }

    if (visit.only.length > 0 && !visit.only.some((prop) => recordProps.includes(prop))) {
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
        if (!form.isDirty || !disposesThisEditor(event.detail.visit)) {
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
                :pending="form.processing"
                :disabled="form.processing || isConflicted"
                >Save</Button
            >
            <Button :disabled="form.processing || form.isDirty" @click="close">Close</Button>
        </div>
        <template v-if="form.hasErrors || isConflicted">
            <div class="flex gap-2">
                <Button @click="refresh">Refresh</Button>
                <Button @click="copy">Copy my text</Button>
            </div>
        </template>
        <FormErrors :errors="form.errors" />
    </form>
</template>
