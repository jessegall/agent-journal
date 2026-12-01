<script setup lang="ts">
import { Link, router, setLayoutProps } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import Button from "@library/Button";
import CreationDialog from "@library/CreationDialog";
import EmptyState from "@library/EmptyState";
import ListReaderLayout from "@library/ListReaderLayout";
import ListRow from "@library/ListRow";
import PageHeader from "@library/PageHeader";
import StateBadge from "@library/StateBadge";
import { useListQuery } from "@library/useListQuery";
import { provideRecordQuery } from "@library/useRecordQuery";
import {
    createDocument,
    createReport,
    document as documentRoute,
    library,
    report as reportRoute,
} from "@generated/routes/documents";
import type { DocumentsPage, LibraryList, LibraryRow, PublicationCard } from "@generated/types/documents";
import DocumentActions from "./partials/DocumentActions.vue";
import DocumentRecord from "./partials/DocumentRecord.vue";
import ReportRecord from "./partials/ReportRecord.vue";

/**
 * The library lists documents and reports, with the selected record beside the list, or a document or report opened on
 * its own page with all its tabs.
 */
const props = defineProps<{
    filters: DocumentsPage["filters"];
    type: DocumentsPage["type"];
    documents: DocumentsPage["documents"];
    reports: DocumentsPage["reports"];
    canDraft: DocumentsPage["canDraft"];
    shown: DocumentsPage["shown"];
    record: DocumentsPage["record"];
}>();
const { visit } = useListQuery();
provideRecordQuery(["record"]);

setLayoutProps({ title: "Documents" });

const FIELDS = [
    { name: "title", label: "Title" },
    { name: "abstract", label: "One line about it" },
    { name: "body", label: "Text", multiline: true },
] as const;

type Shown = { row: LibraryRow; kind: "doc" | "report" };

function rowsOf(list: LibraryList | null | undefined, kind: Shown["kind"]): Shown[] {
    return (list?.rows ?? []).map((row) => ({ row, kind }));
}

// A read that went on from a cursor adds its rows to the ones shown; any other read shows its own.
const rows = ref<Shown[]>([...rowsOf(props.documents, "doc"), ...rowsOf(props.reports, "report")]);
watch(
    () => [props.documents, props.reports] as const,
    ([documents, reports]) => {
        const read = [...rowsOf(documents, "doc"), ...rowsOf(reports, "report")];
        rows.value = props.filters.after === null ? read : [...rows.value, ...read];
    },
);

const next = () => props.documents?.next ?? props.reports?.next ?? null;

function showMore(): void {
    const cursor = next();
    if (cursor === null) return;
    router.reload({ data: { after: cursor }, only: ["documents", "reports", "filters"] });
}

function summaryOf(card: PublicationCard): string {
    return card.excerpt !== undefined && card.foundIn !== undefined
        ? `${card.foundIn}: ${card.excerpt}`
        : card.abstract;
}

function libraryQuery() {
    return {
        type: props.type,
        attention: props.filters.attention,
        query: props.filters.query,
        page: props.filters.page,
        revisions: Number(props.filters.revisions),
    };
}

function readUrl(item: Shown): string {
    return library.url({
        query: {
            ...libraryQuery(),
            [item.kind === "doc" ? "document" : "report"]: item.row.card.number,
        },
    });
}
</script>

<template>
    <ListReaderLayout
        :narrow-shows="shown || record ? 'reader' : 'list'"
        :back="{ href: library.url({ query: libraryQuery() }), label: 'Documents' }"
    >
        <template #top>
            <PageHeader title="Documents" :count="(documents?.total ?? 0) + (reports?.total ?? 0)">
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
        </template>
        <template #list>
            <template v-if="rows.length === 0 && (filters.query ?? '') !== ''">
                <EmptyState :title="`Nothing matches &quot;${filters.query}&quot;.`">
                    <Button size="small" @click="visit({ query: null, after: null })">Clear search</Button>
                </EmptyState>
            </template>
            <template v-else-if="rows.length === 0">
                <EmptyState
                    title="No documents yet"
                    text="Designs, plans and notes that you and the agents write are kept here."
                    icon="docs"
                />
            </template>
            <template v-else>
                <ul role="list" data-library>
                    <template v-for="item in rows" :key="item.row.card.id">
                        <li class="flex items-center">
                            <Link
                                :href="readUrl(item)"
                                class="block flex-1"
                                :only="['shown']"
                                preserve-scroll
                                preserve-state
                            >
                                <ListRow
                                    variant="two"
                                    opens
                                    :selected="shown?.id === item.row.card.id"
                                    :data-library-row="`${item.kind}-${item.row.card.number}`"
                                >
                                    <template #title
                                        >{{ item.kind }} {{ item.row.card.number }} ·
                                        {{ item.row.card.title }}</template
                                    >
                                    <template #subline>{{ summaryOf(item.row.card) }}</template>
                                    <template #trail>
                                        <template v-if="item.row.project"
                                            ><StateBadge :label="item.row.project" tone="quiet" outlined
                                        /></template>
                                    </template>
                                </ListRow>
                            </Link>
                            <template v-if="item.kind === 'doc'"
                                ><DocumentActions :number="item.row.card.number"
                            /></template>
                        </li>
                    </template>
                </ul>
                <template v-if="type !== 'all' && next() !== null">
                    <div class="px-4 py-3">
                        <Button size="small" data-show-more @click="showMore">Show more</Button>
                    </div>
                </template>
            </template>
        </template>
        <template #reader>
            <template v-if="record && 'document' in record"
                ><DocumentRecord :key="record.document.number" :view="record"
            /></template>
            <template v-else-if="record && 'report' in record"
                ><ReportRecord :key="record.report.number" :view="record"
            /></template>
            <article v-else-if="shown" class="flex flex-col gap-3 p-4" data-library-reader>
                <PageHeader :title="shown.title">
                    <template #actions>
                        <Button
                            :href="
                                'revision' in shown ? documentRoute.url(shown.number) : reportRoute.url(shown.number)
                            "
                            size="small"
                            >Open full record</Button
                        >
                    </template>
                </PageHeader>
                <p>{{ shown.abstract }}</p>
                <div class="whitespace-pre-wrap [overflow-wrap:anywhere]">{{ shown.body }}</div>
            </article>
            <EmptyState v-else title="Nothing selected" />
        </template>
    </ListReaderLayout>
</template>
