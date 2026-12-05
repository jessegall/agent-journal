<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import Button from "@components/button/Button.vue";
import Reader from "@components/reader/Reader.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { pageComponent } from "@layouts/pageComponents";
import { provideHostProp } from "@shared/hostProp";
import { provideRecordQuery } from "@shared/useRecordQuery";
import { openDocument } from "@generated/routes/documents";
import type { PageComponentData } from "@shared/CoreTypes";
import type { DocumentPageTargetData } from "@generated/types/documents";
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
const props = defineProps<{ target: DocumentPageTargetData; tab: string; tabComponent: PageComponentData }>();
const record = computed(() => props.target.document);
const editing = computed(() => props.target.editing);
const holder = computed(() => editing.value.holder ?? "someone else");
const chosen = ref(props.tab);
const tabView = computed(() => pageComponent(props.tabComponent));

// A form or a comment drawn on a tab reloads the document and the tab it changed.
provideRecordQuery(["target", "text", "history", "links", "details"]);
provideHostProp("text");

watch(
    () => props.tab,
    (tab) => (chosen.value = tab),
);

watch(chosen, (key) => {
    const tab = props.target.tabs.find((candidate) => candidate.key === key);

    if (key !== props.tab && tab !== undefined) router.visit(tab.href, { preserveScroll: true });
});

function edit(): void {
    router.post(openDocument.url(record.value.number), {}, { preserveScroll: true });
}
</script>

<template>
    <Reader :page="target.page" data-document-record>
        <template #meta>Doc {{ record.number }} · revision {{ record.revision }}</template>
        <template #actions>
            <template v-if="editing.status === 'free'">
                <Button size="small" variant="bordered" data-edit-document @click="edit">Edit</Button>
            </template>
            <RecordMenu :menu="target.actions" />
        </template>
        <div class="mt-3 flex flex-col gap-3">
            <template v-if="target.feedback.recipients.length > 0"><DocumentFeedback v-bind="target.feedback" /></template>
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
        <Tabs v-model="chosen" :tabs="target.tabs" label="Document">
            <template #[tab]>
                <component :is="tabView" v-bind="{ ...$attrs, target }" />
            </template>
        </Tabs>
    </Reader>
</template>
