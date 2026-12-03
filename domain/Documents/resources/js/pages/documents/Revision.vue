<script setup lang="ts">
import Reader from "@components/reader/Reader.vue";
import RichText from "@components/Text/RichText.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import { dateTime } from "@shared/format";
import type { RevisionPage } from "@generated/types/documents";

/**
 * One saved revision of a document: which document and revision, when it was saved, whether a later one replaced it
 * with a way to the current text, and its text.
 */
defineProps<{
    revision: NonNullable<RevisionPage["revision"]>;
    bodyHtml: NonNullable<RevisionPage["bodyHtml"]>;
    reader: RevisionPage["reader"];
    savedLabel: RevisionPage["savedLabel"];
    historicalLabel: RevisionPage["historicalLabel"];
    emptyLabel: RevisionPage["emptyLabel"];
    title: string;
}>();

</script>

<template>
    <div class="h-full overflow-y-auto" scroll-region>
        <Reader :page="reader" data-revision>
            <template #meta>
                <span class="font-mono">{{ title }}</span>
                <span
                    >{{ savedLabel }} <time :datetime="revision.closedAt">{{ dateTime(revision.closedAt) }}</time></span
                >
                <template v-if="revision.isHistorical"><StateBadge :label="historicalLabel" tone="warn" /></template>
            </template>
            <div class="mt-4">
                <template v-if="revision.body.trim() === ''"
                    ><p class="text-text-3">{{ emptyLabel }}</p></template
                >
                <template v-else><RichText :html="bodyHtml" /></template>
            </div>
        </Reader>
    </div>
</template>
