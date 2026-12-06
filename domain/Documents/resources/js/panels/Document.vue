<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import IconButton from "@components/button/IconButton.vue";
import RichText from "@components/Text/RichText.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import SidePanelHeader from "@components/reader/SidePanelHeader.vue";
import { dateTime } from "@shared/format";
import type { DocumentPanelData } from "@generated/types/documents";
import { usePanelRecord } from "../composables/usePanelRecord";
import { useSidePanels } from "@shared/sidePanels";
import { document as documentRoute, panel } from "@generated/routes/documents";
import CopyButton from "@components/button/CopyButton.vue";

/**
 * A document in a side panel or beside the chat: its title, number and revision, Copy link, its Documents page and
 * Close, and its text; a link to another document in it opens that one in a panel above.
 */
const props = defineProps<{ recordKey: string }>();
const emit = defineEmits<{ close: [] }>();

const DOCUMENT_ADDRESS = /^\/documents\/docs\/(\d+)$/;
const DOCUMENT_TYPE = "documents.document";

const { open } = useSidePanels();

const { shown, failed } = usePanelRecord<DocumentPanelData>((recordKey) => panel({ recordKey }).url, () => props.recordKey);

function addressOf(number: string): string {
    return new URL(documentRoute.url(number), window.location.origin).toString();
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
            icon="document"
            :title="shown?.title ?? 'Document'"
            :subline="shown ? `Doc ${shown.number} · revision ${shown.revision} · ${dateTime(shown.createdAt)}` : undefined"
            @close="emit('close')"
        >
            <template #actions>
                <template v-if="shown">
                    <CopyButton
                        :text="addressOf(shown.number)"
                        :label="`Copy a link to doc ${shown.number}`"
                        caption="Copy link"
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
        <div class="min-h-0 flex-1 overflow-y-auto px-4 py-3" @click="openLinkedDocument">
            <template v-if="shown">
                <RichText :html="shown.bodyHtml" />
            </template>
            <template v-else-if="failed">
                <p class="text-text-2">This document could not be read.</p>
            </template>
            <template v-else>
                <SkeletonLines bare height="item" :count="9" label="Reading the document" />
            </template>
        </div>
    </div>
</template>
