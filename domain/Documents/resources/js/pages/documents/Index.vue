<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import ListPageLayout from "@library/ListPageLayout";
import type { ListPageItem, ListPageSearch, PageActionSet } from "@library/listPageConfig";
import { creationDialogAction, type CreationDialogHandle } from "@library/guidedCreation";
import { computed, ref, watch } from "vue";
import CreationDialog from "@library/CreationDialog";
import { useListQuery } from "@library/useListQuery";
import { provideHostProp } from "@library/hostProp";
import { provideRecordQuery } from "@library/useRecordQuery";
import {
    createDocument,
    createReport,
    document as documentRoute,
    library,
    report as reportRoute,
} from "@generated/routes/documents";
import type { DocumentsPage, LibraryList, LibraryRow } from "@generated/types/documents";
import DocumentRecord from "./partials/DocumentRecord.vue";
import ReportRecord from "./partials/ReportRecord.vue";

/**
 * The library lists documents and reports; a record opens beside the list at its own address, with all its tabs.
 */
const props = defineProps<{
    filters: DocumentsPage["filters"];
    type: DocumentsPage["type"];
    documents: DocumentsPage["documents"];
    reports: DocumentsPage["reports"];
    canDraft: DocumentsPage["canDraft"];
    record: DocumentsPage["record"];
}>();
const { visit } = useListQuery();
provideRecordQuery(["record"]);
// The record is what a form or a comment drawn in it changes or reads: it reloads after one sends.
provideHostProp("record");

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
const documentDialog = ref<CreationDialogHandle | null>(null);
const reportDialog = ref<CreationDialogHandle | null>(null);
const actions: PageActionSet = {
    primary: creationDialogAction(
        "New document",
        documentDialog,
        props.canDraft ? { plain: "Write it yourself", guided: "Write it with an agent" } : undefined,
    ),
    secondary: [creationDialogAction("New report", reportDialog)],
};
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

/**
 * The list's query with only what differs from the list the server shows by default, so an address names only the
 * filters and page the user chose.
 */
function libraryQuery() {
    return {
        type: props.type === "all" ? undefined : props.type,
        attention: props.filters.attention === "active" ? undefined : props.filters.attention,
        query: props.filters.query || undefined,
        page: props.filters.page > 1 ? props.filters.page : undefined,
        revisions: props.filters.revisions ? 1 : undefined,
    };
}

/**
 * A record's own address, keeping the list's chosen filters and page beside it.
 */
function readUrl(item: Shown): string {
    const route = item.kind === "doc" ? documentRoute : reportRoute;

    return route.url(item.row.card.number, { query: libraryQuery() });
}

/** A row's key in the list: its kind and number, as the record open beside it is named. */
function keyOf(item: Shown): string {
    return `${item.kind}-${item.row.card.number}`;
}

const selectedKey = computed(() => {
    const open = rows.value.find(isOpen);

    return open === undefined ? null : keyOf(open);
});

const matching = computed<ListPageSearch>(() => ({
    label: "Search documents",
    words: props.filters.query ?? "",
    run: (words) => visit({ query: words, after: null }),
}));

// The line a search found the record by, or its project, or Global for one of no project.
function summaryOf(item: Shown): string {
    const card = item.row.card;

    return card.excerpt !== undefined && card.foundIn !== undefined
        ? `${card.foundIn}: ${card.excerpt}`
        : item.row.project ?? "Global";
}

function rowOf(item: Shown): ListPageItem {
    return {
        key: keyOf(item),
        label: `${item.kind} ${item.row.card.number} · ${item.row.card.title}`,
        subline: summaryOf(item),
        href: readUrl(item),
        icon: item.kind === "doc" ? "docs" : "file",
    };
}

/**
 * Whether the row is the record open beside the list.
 */
function isOpen(item: Shown): boolean {
    const open = props.record;

    if (!open) {
        return false;
    }

    return item.kind === "doc"
        ? "document" in open && open.document.number === item.row.card.number
        : "report" in open && open.report.number === item.row.card.number;
}
</script>

<template>
    <ListPageLayout
        title="Documents"
        :items="rows"
        :row-of="rowOf"
        :selected-key="selectedKey"
        :list-href="library.url({ query: libraryQuery() })"
        :is-reader-shown="Boolean(record)"
        :actions="actions"
        :matching="matching"
        :total="(documents?.total ?? 0) + (reports?.total ?? 0)"
        :more="type !== 'all' && next() !== null ? { label: 'Show more', run: showMore } : null"
        :empty="{ icon: 'docs', title: 'No documents yet', text: 'Designs, plans and notes that you and the agents write are kept here.' }"
        :start="{
            icon: 'docs',
            title: 'Documents',
            text: 'Documents hold what lasts, reports what was checked. Choose one to read it.',
        }"
        data-library
    >
        <template v-if="record && 'document' in record" #reader>
            <DocumentRecord :key="record.document.number" :view="record" />
        </template>
        <template v-else-if="record && 'report' in record" #reader>
            <ReportRecord :key="record.report.number" :view="record" />
        </template>
    </ListPageLayout>
    <CreationDialog
        ref="documentDialog"
        title="New document"
        send-label="Create document"
        confirmation="Document filed"
        :url="createDocument.url()"
        :fields="FIELDS"
        :noun="canDraft ? 'document' : undefined"
        allows-global
    />
    <CreationDialog
        ref="reportDialog"
        title="New report"
        send-label="Create report"
        confirmation="Report filed"
        :url="createReport.url()"
        :fields="FIELDS"
    />
</template>
