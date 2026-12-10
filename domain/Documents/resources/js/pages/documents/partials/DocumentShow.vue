<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed } from "vue";
import Button from "@components/button/Button.vue";
import Reader from "@components/reader/Reader.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { pageComponent } from "@layouts/pageComponents";
import { provideHostKey } from "@shared/hostKey";
import { provideRecordQuery } from "@shared/useRecordQuery";
import { openDocument } from "@generated/routes/documents";
import type { PageComponentData } from "@shared/CoreTypes";
import type { DocumentFeedbackSectionData, DraftState, RecordHeaderData } from "@generated/types/documents";
import DocumentFeedback from "../DocumentFeedback.vue";
import DraftEditor from "../DraftEditor.vue";
import RecoverForm from "../RecoverForm.vue";
import Notice from "./Notice.vue";
import RecordMenu from "./RecordMenu.vue";

/**
 * A document beside the library: its number and revision, title, abstract and actions, Ask for feedback, its draft when
 * someone edits it, and its tabs. Each tab is a page of its own at its own address, and the page names the component
 * that fills the space below the tabs.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{
    record: RecordHeaderData;
    editing: DraftState;
    feedbackChoices?: DocumentFeedbackSectionData;
    tab: string;
    tabComponent: PageComponentData;
}>();
const holder = computed(() => props.editing.holder ?? "someone else");
const tabView = computed(() => pageComponent(props.tabComponent));

// A form or a comment drawn on a tab reloads the header and the parts of the tab it changed; the text is among them
// because a closed draft is a new revision.
provideRecordQuery([
    "record",
    "editing",
    "documentText",
    "commentContext",
    "comments",
    "history",
    "links",
    "details",
]);
provideHostKey("commentContext");

function edit(): void {
    router.post(openDocument.url(props.record.number), {}, { preserveScroll: true });
}
</script>

<template>
    <Reader :page="record.page" data-document-record>
        <template #meta>Doc {{ record.number }} · revision {{ record.revision }}</template>
        <template #actions>
            <template v-if="editing.status === 'free'">
                <Button size="small" variant="bordered" data-edit-document @click="edit">Edit</Button>
            </template>
            <template v-if="record.actions !== undefined"><RecordMenu :menu="record.actions" /></template>
        </template>
        <div class="mt-3 flex flex-col gap-3">
            <DocumentFeedback :choices="feedbackChoices" />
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
        <Tabs :model-value="tab" :tabs="record.tabs" label="Document">
            <template #[tab]>
                <component :is="tabView" v-bind="{ ...$attrs, record, editing, feedbackChoices }" />
            </template>
        </Tabs>
    </Reader>
</template>
