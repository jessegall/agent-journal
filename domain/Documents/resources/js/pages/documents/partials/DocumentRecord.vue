<script setup lang="ts">
import { computed } from "vue";
import { router } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import Notice from "./Notice.vue";
import Reader from "@components/reader/Reader.vue";
import RecordMenu from "./RecordMenu.vue";
import TextLink from "@components/Text/TextLink.vue";
import { dateTime } from "@shared/format";
import RecordComments from "@domain/comments/exports/RecordComments";
import {
    document as documentRoute,
    documentTab,
    openDocument,
    revision as revisionRoute,
    settleDocument,
} from "@generated/routes/documents";
import type { DocumentRecordView } from "@generated/types/documents";
import DocumentComments from "../DocumentComments.vue";
import DocumentFeedback from "../DocumentFeedback.vue";
import DraftEditor from "../DraftEditor.vue";
import RecoverForm from "../RecoverForm.vue";
import RecordDetails from "./RecordDetails.vue";
import RecordTabs from "./RecordTabs.vue";

/**
 * A document on its own page: its number and revision, title, abstract and actions, Ask for feedback, its draft when
 * someone edits it, and its Text, History, Links and Details tabs, each read when it is chosen.
 */
const props = defineProps<{ view: DocumentRecordView }>();
// The parts of the view the page reads most: the document, who edits it, and its text.
const record = computed(() => props.view.document);
const editing = computed(() => props.view.editing);
const text = computed(() => props.view.text);
const label = computed(() => `doc ${record.value.number}`);
const holder = computed(() => editing.value.holder ?? "someone else");
const editingWord = computed(
    () => ({ free: "free", held_by_viewer: "held by you", held: `held by ${holder.value}` })[editing.value.status],
);

function edit(): void {
    router.post(openDocument.url(record.value.number), {}, { preserveScroll: true });
}

const TABS = [
    { key: "text", label: "Text" },
    { key: "history", label: "History" },
    { key: "links", label: "Links" },
    { key: "details", label: "Details" },
];

// The address of each tab: Text is the document's own, the others follow it.
const tabAddresses = computed(() => {
    const document = record.value.number;

    return {
        text: documentRoute.url({ document }),
        history: documentTab.url({ document, tab: "history" }),
        links: documentTab.url({ document, tab: "links" }),
        details: documentTab.url({ document, tab: "details" }),
    };
});
</script>

<template>
    <Reader :page="view.reader" data-document-record>
        <template #meta>Doc {{ record.number }} · revision {{ record.revision }}</template>
        <template #actions>
            <template v-if="editing.status === 'free'">
                <Button size="small" variant="bordered" data-edit-document @click="edit">Edit</Button>
            </template>
            <RecordMenu :menu="view.actions" />
        </template>
        <div class="mt-3 flex flex-col gap-3">
            <template v-if="view.feedback.recipients.length > 0"><DocumentFeedback v-bind="view.feedback" /></template>
            <template v-if="editing.status === 'held_by_viewer' && editing.draft">
                <DraftEditor :number="record.number" :draft="editing.draft" />
            </template>
            <template v-else-if="editing.status === 'held' && editing.held">
                <RecoverForm :number="record.number" :holder="holder" :held="editing.held" />
            </template>
            <template v-else-if="editing.status === 'held'">
                <Notice>{{ holder }} is editing this document.</Notice>
            </template>
        </div>
        <RecordTabs :tab="view.tab" :tabs="TABS" label="Document" :source="label" :links="view.links" :addresses="tabAddresses">
            <template #text>
                <template v-if="text">
                    <div class="flex flex-col gap-3">
                        <template v-if="text.isPublic">
                            <Notice>This document is shared publicly: a comment you leave here will be public.</Notice>
                        </template>
                        <DocumentComments v-bind="text.lines" />
                        <RecordComments v-bind="text.comments" />
                    </div>
                </template>
            </template>
            <template #history>
                <template v-if="view.history">
                    <ul class="flex flex-col gap-1" aria-label="Revisions" data-document-history>
                        <template v-for="revision in view.history" :key="revision.number">
                            <li class="flex items-baseline gap-2">
                                <TextLink
                                    :href="revisionRoute.url({ document: record.number, revision: revision.number })"
                                    >revision {{ revision.number }}</TextLink
                                >
                                <span>{{ revision.title }}</span>
                                <time class="text-small text-text-3" :datetime="revision.closedAt">{{
                                    dateTime(revision.closedAt)
                                }}</time>
                            </li>
                        </template>
                    </ul>
                </template>
            </template>
            <template #details>
                <template v-if="view.details">
                    <RecordDetails
                        :label="label"
                        :editing="editingWord"
                        :attention="record.attention"
                        :settlements="view.details.settlements"
                        :settle-url="settleDocument.url(record.number)"
                        :revision="Number(record.revision)"
                    />
                </template>
            </template>
        </RecordTabs>
    </Reader>
</template>
