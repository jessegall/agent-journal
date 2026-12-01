<script setup lang="ts">
import { computed, ref } from "vue";
import Notice from "@library/Notice";
import Reader from "@library/Reader";
import RecordMenu from "@library/RecordMenu";
import Tabs from "@library/Tabs";
import TextLink from "@library/TextLink";
import { dateTime } from "@library/format";
import { useRecordQuery } from "@library/useRecordQuery";
import RecordComments from "@domain/comments/exports/RecordComments";
import { revision as revisionRoute, settleDocument } from "@generated/routes/documents";
import type { DocumentRecordView } from "@generated/types/documents";
import DocumentComments from "../DocumentComments.vue";
import DocumentFeedback from "../DocumentFeedback.vue";
import DraftEditor from "../DraftEditor.vue";
import RecordLinks from "../RecordLinks.vue";
import RecoverForm from "../RecoverForm.vue";
import RecordDetails from "./RecordDetails.vue";

/**
 * A document on its own page: its number and revision, title, abstract and actions, Ask for feedback, its draft when
 * someone edits it, and its Text, History, Links and Details tabs, each read when it is chosen.
 */
const props = defineProps<{ view: DocumentRecordView }>();
const tab = ref(props.view.tab);
const ask = useRecordQuery();
const label = computed(() => `doc ${props.view.document.number}`);
const holder = computed(() => props.view.editing.holder ?? "someone else");
const editingWord = computed(
    () => ({ free: "free", held_by_viewer: "held by you", held: `held by ${holder.value}` })[props.view.editing.status],
);

const TABS = [
    { key: "text", label: "Text" },
    { key: "history", label: "History" },
    { key: "links", label: "Links" },
    { key: "details", label: "Details" },
];

function choose(chosen: string): void {
    tab.value = chosen;
    ask({ tab: chosen });
}
</script>

<template>
    <Reader :title="view.document.title" :abstract="view.document.abstract" data-document-record>
        <template #meta>Doc {{ view.document.number }} · revision {{ view.document.revision }}</template>
        <template #actions><RecordMenu :menu="view.actions" /></template>
        <div class="mt-3 flex flex-col gap-3">
            <template v-if="view.feedback.recipients.length > 0"><DocumentFeedback v-bind="view.feedback" /></template>
            <template v-if="view.editing.status === 'held_by_viewer' && view.editing.draft">
                <DraftEditor :number="view.document.number" :draft="view.editing.draft" />
            </template>
            <template v-else-if="view.editing.status === 'held' && view.editing.held">
                <RecoverForm :number="view.document.number" :holder="holder" :held="view.editing.held" />
            </template>
            <template v-else-if="view.editing.status === 'held'">
                <Notice>{{ holder }} is editing this document.</Notice>
            </template>
        </div>
        <Tabs :model-value="tab" :tabs="TABS" label="Document" @update:model-value="choose">
            <template #text>
                <template v-if="view.text">
                    <div class="flex flex-col gap-3">
                        <template v-if="view.text.isPublic">
                            <Notice>This document is shared publicly: a comment you leave here will be public.</Notice>
                        </template>
                        <DocumentComments v-bind="view.text.lines" />
                        <RecordComments v-bind="view.text.comments" />
                    </div>
                </template>
            </template>
            <template #history>
                <template v-if="view.history">
                    <ul class="flex flex-col gap-1" aria-label="Revisions" data-document-history>
                        <template v-for="revision in view.history" :key="revision.number">
                            <li class="flex items-baseline gap-2">
                                <TextLink
                                    :href="
                                        revisionRoute.url({ document: view.document.number, revision: revision.number })
                                    "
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
            <template #links>
                <template v-if="view.links"><RecordLinks :source="label" :links="view.links" /></template>
            </template>
            <template #details>
                <template v-if="view.details">
                    <RecordDetails
                        :label="label"
                        :editing="editingWord"
                        :attention="view.document.attention"
                        :settlements="view.details.settlements"
                        :settle-url="settleDocument.url(view.document.number)"
                        :revision="Number(view.document.revision)"
                    />
                </template>
            </template>
        </Tabs>
    </Reader>
</template>
