<script setup lang="ts">
import TextLink from "@components/Text/TextLink.vue";
import { dateTime } from "@shared/format";
import { revision as revisionRoute } from "@generated/routes/documents";
import type { DocumentHistoryPage, DocumentPageTargetData } from "@generated/types/documents";

/**
 * A document's History tab: its closed revisions, each opening that revision's page.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ target: DocumentPageTargetData; history: DocumentHistoryPage["history"] }>();
</script>

<template>
    <ul class="flex flex-col gap-1" aria-label="Revisions" data-document-history>
        <template v-for="revision in history" :key="revision.number">
            <li class="flex items-baseline gap-2">
                <TextLink :href="revisionRoute.url({ document: target.document.number, revision: revision.number })"
                    >revision {{ revision.number }}</TextLink
                >
                <span>{{ revision.title }}</span>
                <time class="text-small text-text-3" :datetime="revision.closedAt">{{ dateTime(revision.closedAt) }}</time>
            </li>
        </template>
    </ul>
</template>
