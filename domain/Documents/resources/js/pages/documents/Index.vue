<script setup lang="ts">
import { Link, router, setLayoutProps } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import Button from '@library/Button';
import CreationDialog from '@library/CreationDialog';
import EmptyState from '@library/EmptyState';
import ListReaderLayout from '@library/ListReaderLayout';
import ListRow from '@library/ListRow';
import ListSearch from '@library/ListSearch';
import PageHeader from '@library/PageHeader';
import StateBadge from '@library/StateBadge';
import { useListQuery } from '@library/useListQuery';
import { createDocument, createReport, document as documentRoute, report as reportRoute } from '@generated/routes/documents';
import type { DocumentsPage, LibraryList, LibraryRow, PublicationCard } from '@generated/types/documents';
import DocumentActions from './partials/DocumentActions.vue';

/**
 * The library: documents and reports by search, a document or report opening on its own page. Show more adds the next
 * rows below the ones shown.
 */
const props = defineProps<{
    filters: DocumentsPage['filters'];
    type: DocumentsPage['type'];
    documents: DocumentsPage['documents'];
    reports: DocumentsPage['reports'];
    canDraft: DocumentsPage['canDraft'];
}>();
const { visit } = useListQuery();

setLayoutProps({ title: 'Documents' });

const FIELDS = [
    { name: 'title', label: 'Title' },
    { name: 'abstract', label: 'One line about it' },
    { name: 'body', label: 'Text', multiline: true },
] as const;

type Shown = { row: LibraryRow; kind: 'doc' | 'report' };

function rowsOf(list: LibraryList | null | undefined, kind: Shown['kind']): Shown[] {
    return (list?.rows ?? []).map((row) => ({ row, kind }));
}

// A read that went on from a cursor adds its rows to the ones shown; any other read shows its own.
const shown = ref<Shown[]>([...rowsOf(props.documents, 'doc'), ...rowsOf(props.reports, 'report')]);
watch(
    () => [props.documents, props.reports] as const,
    ([documents, reports]) => {
        const read = [...rowsOf(documents, 'doc'), ...rowsOf(reports, 'report')];
        shown.value = props.filters.after === null ? read : [...shown.value, ...read];
    },
);

const next = () => props.documents?.next ?? props.reports?.next ?? null;

function showMore(): void {
    const cursor = next();
    if (cursor === null) return;
    router.reload({ data: { after: cursor }, only: ['documents', 'reports', 'filters'] });
}

function summaryOf(card: PublicationCard): string {
    return card.excerpt !== undefined && card.foundIn !== undefined ? `${card.foundIn}: ${card.excerpt}` : card.abstract;
}

function hrefOf(item: Shown): string {
    return item.kind === 'doc' ? documentRoute.url(item.row.card.number) : reportRoute.url(item.row.card.number);
}
</script>

<template>
    <ListReaderLayout narrow-shows="list">
        <template #top>
            <PageHeader title="Documents">
                <template #actions>
                    <CreationDialog
                        label="New document"
                        title="New document"
                        send-label="Create document"
                        confirmation="Document filed"
                        :url="createDocument.url()"
                        :fields="FIELDS"
                        :noun="canDraft ? 'document' : undefined"
                        allows-global
                    />
                    <CreationDialog
                        label="New report"
                        title="New report"
                        send-label="Create report"
                        confirmation="Report filed"
                        :url="createReport.url()"
                        :fields="FIELDS"
                    />
                </template>
            </PageHeader>
            <ListSearch
                label="Search documents"
                :words="filters.query ?? ''"
                @search="(words) => visit({ query: words, after: null, page: null })"
            />
        </template>
        <template #list>
            <template v-if="shown.length === 0 && (filters.query ?? '') !== ''">
                <EmptyState :title="`Nothing matches &quot;${filters.query}&quot;.`">
                    <Button size="small" @click="visit({ query: null, after: null })">Clear search</Button>
                </EmptyState>
            </template>
            <template v-else-if="shown.length === 0">
                <EmptyState title="No documents yet" text="Designs, plans and notes that you and the agents write are kept here." icon="docs" />
            </template>
            <template v-else>
                <ul role="list" data-library>
                    <template v-for="item in shown" :key="item.row.card.id">
                        <li class="flex items-center">
                            <Link :href="hrefOf(item)" class="block flex-1" preserve-scroll>
                                <ListRow variant="two" opens :data-library-row="`${item.kind}-${item.row.card.number}`">
                                    <template #title>{{ item.kind }} {{ item.row.card.number }} · {{ item.row.card.title }}</template>
                                    <template #subline>{{ summaryOf(item.row.card) }}</template>
                                    <template #trail>
                                        <template v-if="item.row.project"><StateBadge :label="item.row.project" tone="quiet" outlined /></template>
                                    </template>
                                </ListRow>
                            </Link>
                            <template v-if="item.kind === 'doc'"><DocumentActions :number="item.row.card.number" /></template>
                        </li>
                    </template>
                </ul>
                <template v-if="type !== 'all' && next() !== null">
                    <div class="px-4 py-3"><Button size="small" data-show-more @click="showMore">Show more</Button></div>
                </template>
            </template>
        </template>
        <template #reader>
            <EmptyState title="Nothing selected" />
        </template>
    </ListReaderLayout>
</template>
