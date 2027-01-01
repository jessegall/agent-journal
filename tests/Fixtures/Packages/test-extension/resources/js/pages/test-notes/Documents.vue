<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import DocumentReading from "@domain/documents/exports/DocumentReading.vue";
import PagePanelLayout from "@layouts/PagePanelLayout.vue";
import type { PagePanelData, RecordReaderData } from "@generated/types/core";

/** The newest documents, and the chosen one read beside them at half of the page. */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    results: { title: string; href: string }[];
    emptyTitle: string;
    openLabel: string;
    panel: PagePanelData;
    record?: RecordReaderData;
    documentHref?: string;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <PagePanelLayout :panel="panel" width="50%">
        <div class="flex h-full min-h-0 flex-col">
            <PageHeader :title="title" />
            <div class="min-h-0 flex-1 overflow-y-auto px-6 py-4" scroll-region>
                <ul v-if="results.length > 0" class="flex flex-col gap-1">
                    <li v-for="line in results" :key="line.href">
                        <Link class="block py-1 hover:underline" :href="line.href" preserve-scroll>
                            {{ line.title }}
                        </Link>
                    </li>
                </ul>
                <EmptyState v-else density="panel" :title="emptyTitle" />
            </div>
        </div>
        <template #panel>
            <DocumentReading :record="record">
                <template #actions>
                    <SecondaryButton v-if="documentHref" size="small" :href="documentHref">
                        {{ openLabel }}
                    </SecondaryButton>
                </template>
            </DocumentReading>
        </template>
    </PagePanelLayout>
</template>
