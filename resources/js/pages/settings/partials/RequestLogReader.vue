<script setup lang="ts">
import SearchField from "@components/form/SearchField.vue";
import { InfiniteScroll, router } from "@inertiajs/vue3";
import { requestEntry, requestLog as requestLogRoute } from "@generated/routes/settings";
import TableSkeleton from "./TableSkeleton.vue";
import Button from "@components/button/Button.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import Select from "@components/form/Select.vue";
import type { OlderRequestsData } from "@generated/types/core";
import type { RequestLogEntryData, RequestLogPageData, RequestLogPageInput, RequestLogListItemData } from "@generated/types/settings";
import { computed, onMounted, reactive, ref, useTemplateRef, watch } from "vue";
import RequestLogDetail from "./RequestLogDetail.vue";
import { count, milliseconds, timeOfDayToTheSecond } from "@shared/format";
import { actorLabel, statusTone } from "./requestLog";
import ReaderHeader from "./ReaderHeader.vue";
import { usePanelVisit } from "@shared/usePanelVisit";

/**
 * The request log newest first, under one bar of filters. New requests refresh the list. newer rows
 * wait behind an n new requests button while a row is open or the list is scrolled, so what you read never moves, and
 * Pause holds the view still. A row opens its request beside the table.
 */
const STATUS_CLASSES = [
    { value: "all", label: "All" },
    { value: "2", label: "2xx" },
    { value: "3", label: "3xx" },
    { value: "4", label: "4xx" },
    { value: "5", label: "5xx" },
];
const METHODS = ["GET", "POST", "PUT", "PATCH", "DELETE"].map((method) => ({ value: method, label: method }));
const ACTORS = [
    { value: "user", label: "Users" },
    { value: "agent", label: "Agents" },
];

const props = defineProps<{
    requestLog: RequestLogPageData | null;
    olderRequests?: OlderRequestsData | null;
    openedRequest?: RequestLogEntryData | null;
    openedRequestId?: string | null;
    filters?: RequestLogPageInput | null;
}>();

/** The filters the server read from the address, so a reload or Back shows the same log. */
function filtersOf(input: RequestLogPageInput | null | undefined) {
    return {
        statusClass: input?.statusClass === null || input?.statusClass === undefined ? "all" : String(input.statusClass),
        method: input?.method ?? null,
        search: input?.search ?? "",
        actorType: input?.actorType ?? null,
        isSlowOnly: input?.isSlowOnly ?? false,
    };
}

const filters = reactive(filtersOf(props.filters));
const page = ref<RequestLogPageData | null>(null);
const waiting = ref<RequestLogPageData | null>(null);
const isUnreadable = ref(false);
const isPaused = ref(false);
const opened = ref<RequestLogEntryData | null>(null);
const selectedId = ref<string | null>(null);
// The opened request is the page's own selected prop, read at the entry's address with the list's filters kept.
const detail = usePanelVisit(["openedRequest", "openedRequestId"], (options) =>
    router.visit(requestEntry({ entry: selectedId.value ?? "" }).url, {
        ...options,
        preserveUrl: false,
        data: filterQuery(),
        preserveState: true,
        preserveScroll: true,
    }),
);
const body = useTemplateRef<HTMLElement>("body");

const items = computed(() => {
    const newest = page.value?.items ?? [];
    const ids = new Set(newest.map((item) => item.id));

    return [...newest, ...(props.olderRequests?.items ?? []).filter((item) => !ids.has(item.id))];
});
const hasOlder = computed(() => (props.olderRequests?.items.length ?? 0) > 0);
const isFiltered = computed(
    () => filters.statusClass !== "all" || filters.method !== null || filters.search !== "" || filters.actorType !== null || filters.isSlowOnly,
);
const newCount = computed(() => {
    if (waiting.value === null || page.value === null) return 0;
    const newest = page.value.items[0]?.id ?? "";

    return waiting.value.items.filter((item: RequestLogListItemData) => item.id > newest).length;
});

function input(beforeId: string | null): RequestLogPageInput {
    return {
        statusClass: filters.statusClass === "all" ? null : Number(filters.statusClass),
        method: filters.method,
        search: filters.search === "" ? null : filters.search,
        actorType: filters.actorType,
        isSlowOnly: filters.isSlowOnly,
        beforeId,
    };
}

/** The filters travel in the address, so the log Inertia keeps current is the filtered one. */
function filterQuery(): Record<string, string | number | null> {
    const { beforeId: _, isSlowOnly, ...shown } = input(null);

    return { ...shown, isSlowOnly: isSlowOnly ? 1 : 0 };
}

/** The first older page starts at the cursor the newest page installed; later pages continue from the older page. */
function firstOlder(): void {
    const beforeId = page.value?.nextBeforeId;

    if (beforeId === null || beforeId === undefined) return;

    router.reload({
        only: ["olderRequests"],
        data: { ...filterQuery(), beforeId },
        preserveUrl: true,
        preserveErrors: true,
    });
}

function readAnew(): void {
    page.value = null;
    waiting.value = null;
    isUnreadable.value = false;
    router.reload({
        only: ["requestLog", "olderRequests"],
        reset: ["olderRequests"],
        data: filterQuery(),
        preserveErrors: true,
        onNetworkError: () => (isUnreadable.value = true),
        onHttpException: () => (isUnreadable.value = true),
    });
}

// A newer first page waits behind the button while a row is open or the list is scrolled down.
function takeNewer(reply: RequestLogPageData): void {
    const isReading = opened.value !== null || (body.value !== null && body.value.scrollTop > 0)
        || Boolean(props.olderRequests?.items.length);

    if (isReading && reply.items[0]?.id !== page.value?.items[0]?.id) {
        waiting.value = reply;

        return;
    }

    page.value = reply;
}

function takeLatest(): void {
    if (isPaused.value || props.requestLog === null) return;
    if (page.value === null) page.value = props.requestLog;
    else takeNewer(props.requestLog);
}

function showNew(): void {
    page.value = waiting.value;
    waiting.value = null;
    router.reload({ only: ["olderRequests"], reset: ["olderRequests"], preserveErrors: true });
    body.value?.scrollTo({ top: 0 });
}

function readEntry(id: string): void {
    selectedId.value = id;
    opened.value = null;
    detail.open();
}

function closeEntry(): void {
    detail.close();
    selectedId.value = null;
    opened.value = null;
    router.visit(requestLogRoute().url, {
        only: ["openedRequest", "openedRequestId"],
        data: filterQuery(),
        preserveState: true,
        preserveScroll: true,
        preserveErrors: true,
    });
}

onMounted(() => {
    if (props.openedRequestId && props.openedRequest === undefined) readEntry(props.openedRequestId);
});

function clearFilters(): void {
    Object.assign(filters, { statusClass: "all", method: null, search: "", actorType: null, isSlowOnly: false });
}

watch(filters, readAnew, { deep: true });
watch(() => props.requestLog, takeLatest, { immediate: true });
watch(isPaused, takeLatest);
watch(() => [props.openedRequest, props.openedRequestId] as const, ([entry, id]) => {
    opened.value = entry && (id === undefined || entry.item.id === id) ? entry : null;
}, { immediate: true });
</script>

<template>
    <section class="flex h-full min-h-0 flex-col" data-setting-reader="request-log">
        <ReaderHeader title="Request log" description="Newest first. Secrets are hidden and large request bodies are shortened before saving."
            class="px-4 pt-4 pb-2">
            <template #actions>
                <Button variant="bordered" size="sm" :pressed="isPaused" @click="isPaused = !isPaused">
                    {{ isPaused ? "Go live" : "Pause" }}
                </Button>
            </template>
        </ReaderHeader>
        <div class="flex shrink-0 flex-wrap items-center gap-2 border-b border-line px-4 pb-2">
            <SegmentedControl v-model="filters.statusClass" label="Status" :items="STATUS_CLASSES" />
            <Select v-model="filters.method" :options="METHODS" placeholder="Method" aria-label="Method" />
            <SearchField v-model="filters.search" inset label="Path or route" class="min-w-40 flex-1" />
            <Select v-model="filters.actorType" :options="ACTORS" placeholder="Actor" aria-label="Actor" />
            <Button variant="bordered" size="sm" :pressed="filters.isSlowOnly" @click="filters.isSlowOnly = !filters.isSlowOnly">
                Slow only
            </Button>
            <template v-if="isFiltered">
                <Button variant="word" size="sm" @click="clearFilters">Clear filters</Button>
            </template>
            <template v-if="page">
                <span class="text-badge text-text-3">Showing {{ count(page.matching) }} of {{ count(page.total) }}</span>
            </template>
        </div>
        <div class="flex min-h-0 flex-1">
            <div ref="body" :class="['relative min-h-0 flex-1 overflow-auto', opened ? 'hidden md:block' : '']" data-request-rows>
                <template v-if="newCount > 0">
                    <Button
                        variant="bordered"
                        size="sm"
                        class="sticky top-2 left-1/2 z-10 -translate-x-1/2 shadow"
                        data-new-requests
                        @click="showNew"
                    >
                        {{ newCount }} new {{ newCount === 1 ? "request" : "requests" }}
                    </Button>
                </template>
                <template v-if="isUnreadable">
                    <EmptyState role="alert" density="panel" title="The log could not be read" text="The journal did not answer. Requests are still recorded.">
                        <Button variant="bordered" size="sm" @click="readAnew">Try again</Button>
                    </EmptyState>
                </template>
                <template v-else-if="page === null">
                    <TableSkeleton
                        :count="8"
                        label="Reading the request log"
                        columns="4rem 3.5rem minmax(0, 1fr) 3rem 4rem 4rem"
                        :widths="['90%', '70%', '82%', '60%', '70%', '72%']"
                    />
                </template>
                <template v-else-if="items.length === 0">
                    <div class="p-8">
                        <template v-if="isFiltered">
                            <EmptyState
                                title="No request matches these filters"
                                :text="`No requests match your filters. Clear the filters to see all ${count(page.total)} requests.`"
                            >
                                <Button variant="bordered" size="sm" @click="clearFilters">Clear filters</Button>
                            </EmptyState>
                        </template>
                        <template v-else>
                            <EmptyState
                                title="No requests recorded yet"
                                text="Every request the journal serves shows here as it arrives, newest first."
                            />
                        </template>
                    </div>
                </template>
                <template v-else>
                    <table class="w-full text-xs">
                        <thead class="sticky top-0 bg-bg text-left text-badge text-text-3">
                            <tr>
                                <th class="w-px px-3 py-2 font-medium whitespace-nowrap">Time</th>
                                <th class="w-px px-2 py-2 font-medium whitespace-nowrap">Method</th>
                                <th class="px-2 py-2 font-medium">Path</th>
                                <th class="w-px px-2 py-2 font-medium whitespace-nowrap">Status</th>
                                <th class="w-px px-2 py-2 text-right font-medium whitespace-nowrap">Duration</th>
                                <template v-if="opened === null">
                                    <th class="w-px px-3 py-2 font-medium whitespace-nowrap">Actor</th>
                                </template>
                            </tr>
                        </thead>
                        <tbody>
                            <template v-for="row in items" :key="row.id">
                                <tr
                                    :class="['cursor-pointer border-t border-line hover:bg-hover', opened?.item.id === row.id ? 'bg-sel' : '']"
                                    @click="readEntry(row.id)"
                                >
                                    <td class="px-3 py-2 font-mono whitespace-nowrap text-text-2 tabular-nums">{{ timeOfDayToTheSecond(row.createdAt) }}</td>
                                    <td class="px-2 py-2 font-mono whitespace-nowrap">{{ row.method }}</td>
                                    <td class="max-w-0 truncate px-2 py-2 font-mono">{{ row.path }}</td>
                                    <td :class="['px-2 py-2 font-semibold whitespace-nowrap tabular-nums', statusTone(row.status)]">{{ row.status }}</td>
                                    <td
                                        :class="[
                                            'px-2 py-2 text-right whitespace-nowrap tabular-nums',
                                            row.durationMs > page.slowMs ? 'font-medium text-warn' : 'text-text-2',
                                        ]"
                                    >
                                        {{ milliseconds(row.durationMs) }}
                                    </td>
                                    <template v-if="opened === null">
                                        <td :class="['px-3 py-2 whitespace-nowrap', row.actorType === null ? 'text-text-4' : '']">{{ actorLabel(row) }}</td>
                                    </template>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </template>
                <template v-if="page && !hasOlder">
                    <div class="flex justify-center p-3">
                        <Button variant="bordered" size="sm" :disabled="page.nextBeforeId === null" @click="firstOlder">
                            Older requests
                        </Button>
                    </div>
                </template>
                <InfiniteScroll v-if="hasOlder" data="olderRequests" manual only-next preserve-url>
                    <template #next="{ fetch, hasMore, loading }">
                        <div v-if="hasMore" class="flex justify-center p-3">
                            <Button variant="bordered" size="sm" :disabled="loading" @click="fetch">Older requests</Button>
                        </div>
                    </template>
                </InfiniteScroll>
            </div>
            <template v-if="opened && page">
                <RequestLogDetail :entry="opened" :slow-ms="page.slowMs" @close="closeEntry" />
            </template>
        </div>
    </section>
</template>
