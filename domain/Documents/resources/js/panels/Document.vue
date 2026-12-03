<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import RichText from "@components/Text/RichText.vue";
import SidePanelHeader from "@components/reader/SidePanelHeader.vue";
import { dateTime } from "@shared/format";
import { documentsDocumentPanel, load } from "@shared/loaders";
import { useSidePanels } from "@shared/sidePanels";
import { document as documentRoute } from "@generated/routes/documents";
import type { DocumentPanelData } from "@generated/types/documents";
import { useCopy } from "@shared/clipboard";

const { copy: copyText } = useCopy();

/**
 * A document in a side panel or beside the chat: its title, number and revision, Copy link, its Documents page and
 * Close, and its text; a link to another document in it opens that one in a panel above.
 */
const props = defineProps<{ recordKey: string }>();
const emit = defineEmits<{ close: [] }>();

const DOCUMENT_ADDRESS = /^\/documents\/docs\/(\d+)$/;
const DOCUMENT_TYPE = "documents.document";

const shown = ref<DocumentPanelData | null>(null);
const failed = ref(false);
const copied = ref("");
const { open } = useSidePanels();

function read(recordKey: string): void {
    shown.value = null;
    failed.value = false;
    load(documentsDocumentPanel, { recordKey }).then(
        (answer) => {
            if (answer.status === "ok") shown.value = answer.value;
            else failed.value = true;
        },
        () => (failed.value = true),
    );
}

watch(() => props.recordKey, read, { immediate: true });

function copyLink(number: string): void {
    const address = new URL(documentRoute.url(number), window.location.origin).toString();
    void copyText(address).then((result) => {
        copied.value = result === "copied" ? `Copied the link to doc ${number}` : `The link to doc ${number} is ${address}`;
    });
}

/**
 * A link to another document opens it in a panel above this one; any other link goes where it points.
 */
function openLinkedDocument(event: MouseEvent): void {
    const link = event.target instanceof Element ? event.target.closest("a") : null;
    const found = link === null ? null : new URL(link.href, window.location.origin);
    const number = found?.origin === window.location.origin ? DOCUMENT_ADDRESS.exec(found.pathname)?.[1] : undefined;

    if (number === undefined || event.metaKey || event.ctrlKey) return;

    event.preventDefault();
    open(DOCUMENT_TYPE, number, `Doc ${number}`);
}
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col" :data-document-panel="recordKey">
        <SidePanelHeader
            icon="docs"
            :title="shown?.title ?? 'Document'"
            :subline="shown ? `Doc ${shown.number} · revision ${shown.revision} · ${dateTime(shown.createdAt)}` : undefined"
            @close="emit('close')"
        >
            <template #actions>
                <template v-if="shown">
                    <IconButton
                        icon="copy"
                        size="sm"
                        :label="`Copy a link to doc ${shown.number}`"
                        @click="copyLink(shown.number)"
                    />
                    <Link
                        :href="documentRoute(shown.number)"
                        class="rounded-field px-1.5 py-1 text-small text-text-2 hover:bg-hover"
                        :aria-label="`Open doc ${shown.number} on the Documents page`"
                        >Documents</Link
                    >
                </template>
            </template>
        </SidePanelHeader>
        <template v-if="copied !== ''">
            <p class="border-b border-border px-3 py-1.5 text-small text-text-3" role="status">{{ copied }}</p>
        </template>
        <div class="min-h-0 flex-1 overflow-y-auto px-4 py-3" @click="openLinkedDocument">
            <template v-if="shown">
                <RichText :html="shown.bodyHtml" />
            </template>
            <template v-else-if="failed">
                <p class="text-text-2">This document could not be read.</p>
            </template>
            <template v-else>
                <p class="text-text-3">Reading the document…</p>
            </template>
        </div>
    </div>
</template>
