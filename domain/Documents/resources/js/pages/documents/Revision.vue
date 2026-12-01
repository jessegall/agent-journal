<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import Button from "@library/Button";
import Reader from "@library/Reader";
import RichText from "@library/RichText";
import StateBadge from "@library/StateBadge";
import { dateTime } from "@library/format";
import { document as documentRoute } from "@generated/routes/documents";
import type { RevisionPage } from "@generated/types/documents";

/**
 * One saved revision of a document: which document and revision, when it was saved, whether a later one replaced it
 * with a way to the current text, and its text.
 */
const props = defineProps<{
    revision: NonNullable<RevisionPage["revision"]>;
    bodyHtml: NonNullable<RevisionPage["bodyHtml"]>;
}>();

setLayoutProps({ title: `Doc ${props.revision.documentNumber}, revision ${props.revision.number}` });
</script>

<template>
    <div class="h-full overflow-y-auto" scroll-region>
        <Reader :title="revision.title" :abstract="revision.abstract" data-revision>
            <template #meta>
                <span class="font-mono">doc {{ revision.documentNumber }}, revision {{ revision.number }}</span>
                <span
                    >Saved <time :datetime="revision.closedAt">{{ dateTime(revision.closedAt) }}</time></span
                >
                <template v-if="revision.isHistorical"><StateBadge label="Historical" tone="warn" /></template>
            </template>
            <template v-if="revision.isHistorical" #actions>
                <Button :href="documentRoute.url(revision.documentNumber)" size="small">Current text</Button>
            </template>
            <div class="mt-4">
                <template v-if="revision.body.trim() === ''"
                    ><p class="text-text-3">This revision has no text.</p></template
                >
                <template v-else><RichText :html="bodyHtml" /></template>
            </div>
        </Reader>
    </div>
</template>
