<script setup lang="ts">
import Button from "@library/Button";
import EmptyState from "@library/EmptyState";
import Input from "@library/Input";
import SegmentedControl from "@library/SegmentedControl";
import Select from "@library/Select";
import { load, LoaderCancelled, settingsRequestLog, settingsRequestLogEntry } from "@library/loaders";
import type { RequestLogEntryData, RequestLogPageData, RequestLogPageInput, RequestLogRowData } from "@generated/types/settings";
import { computed, onBeforeUnmount, reactive, ref, useTemplateRef, watch } from "vue";
import RequestLogDetail from "./RequestLogDetail.vue";
import { count, milliseconds, timeOfDayToTheSecond } from "@library/format";
import { actorLabel, statusTone } from "./requestLog";

/**
 * The request log newest first, under one bar of filters. While live it is read again every few seconds; newer rows
 * wait behind an n new requests button while a row is open or the list is scrolled, so what you read never moves, and
 * Pause holds the view still. A row opens its request beside the table.
 */
// A loader answer is no page prop, so usePoll cannot reread it; the log has no live event of its own.
const REREAD_MILLISECONDS = 3_000;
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

const filters = reactive({ statusClass: "all", method: null as string | null, search: "", actorType: null as string | null, isSlowOnly: false });
const page = ref<RequestLogPageData | null>(null);
const waiting = ref<RequestLogPageData | null>(null);
const older = ref<RequestLogRowData[]>([]);
const isUnreadable = ref(false);
const isPaused = ref(false);
const opened = ref<RequestLogEntryData | null>(null);
const body = useTemplateRef<HTMLElement>("body");

const rows = computed(() => [...(page.value?.rows ?? []), ...older.value]);
const isFiltered = computed(
    () => filters.statusClass !== "all" || filters.method !== null || filters.search !== "" || filters.actorType !== null || filters.isSlowOnly,
);
const newCount = computed(() => {
    if (waiting.value === null || page.value === null) return 0;
    const newest = page.value.rows[0]?.id ?? "";

    return waiting.value.rows.filter((row: RequestLogRowData) => row.id > newest).length;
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

function read(beforeId: string | null, reached: (answer: RequestLogPageData) => void): void {
    load(settingsRequestLog, input(beforeId)).then(
        (answer) => {
            if (answer.status === "ok") reached(answer.value);
            else isUnreadable.value = true;
        },
        (error: Error) => {
            if (!(error instanceof LoaderCancelled)) isUnreadable.value = true;
        },
    );
}

function readAnew(): void {
    page.value = null;
    waiting.value = null;
    older.value = [];
    isUnreadable.value = false;
    read(null, (answer) => (page.value = answer));
}

// A newer first page waits behind the button while a row is open or the list is scrolled down.
function takeNewer(answer: RequestLogPageData): void {
    const isReading = opened.value !== null || (body.value !== null && body.value.scrollTop > 0);

    if (isReading && answer.rows[0]?.id !== page.value?.rows[0]?.id) {
        waiting.value = answer;

        return;
    }

    page.value = answer;
}

function readAgain(): void {
    if (document.hidden || isPaused.value || page.value === null || isUnreadable.value) return;

    read(null, takeNewer);
}

function showNew(): void {
    page.value = waiting.value;
    waiting.value = null;
    older.value = [];
    body.value?.scrollTo({ top: 0 });
}

function readOlder(): void {
    const beforeId = older.value.at(-1)?.id ?? page.value?.nextBeforeId ?? null;

    if (beforeId !== null) read(beforeId, (answer) => (older.value = [...older.value, ...answer.rows]));
}

function open(row: RequestLogRowData): void {
    load(settingsRequestLogEntry, { id: row.id }).then((answer) => {
        if (answer.status === "ok") opened.value = answer.value;
    });
}

function clearFilters(): void {
    Object.assign(filters, { statusClass: "all", method: null, search: "", actorType: null, isSlowOnly: false });
}

watch(filters, readAnew, { deep: true, immediate: true });
const timer = window.setInterval(readAgain, REREAD_MILLISECONDS);
onBeforeUnmount(() => window.clearInterval(timer));
</script>

<template>
    <section class="flex h-full min-h-0 flex-col" data-setting-reader="request-log">
        <header class="flex shrink-0 items-start gap-3 px-4 pt-4 pb-2">
            <div class="flex-1">
                <h2 class="text-[15px] font-semibold">Request log</h2>
                <p class="text-xs text-text-2">Newest first. Secrets are masked and big bodies cut before they are kept.</p>
            </div>
            <Button variant="bordered" size="sm" :pressed="isPaused" @click="isPaused = !isPaused">
                {{ isPaused ? "Go live" : "Pause" }}
            </Button>
        </header>
        <div class="flex shrink-0 flex-wrap items-center gap-2 border-b border-line px-4 pb-2">
            <SegmentedControl v-model="filters.statusClass" label="Status" :items="STATUS_CLASSES" />
            <Select v-model="filters.method" :options="METHODS" placeholder="Method" aria-label="Method" />
            <Input v-model="filters.search" type="search" placeholder="Path or route" aria-label="Path or route" class="min-w-40 flex-1" />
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
                    <div role="alert" class="p-8">
                        <EmptyState title="The log could not be read" text="The journal did not answer. Requests are still recorded." />
                        <div class="mt-2 flex justify-center"><Button variant="bordered" size="sm" @click="readAnew">Try again</Button></div>
                    </div>
                </template>
                <template v-else-if="page === null">
                    <div class="space-y-2 p-4" aria-busy="true">
                        <template v-for="line in 8" :key="line">
                            <div class="h-6 animate-pulse rounded bg-hover motion-reduce:animate-none" />
                        </template>
                    </div>
                </template>
                <template v-else-if="rows.length === 0">
                    <div class="p-8">
                        <template v-if="isFiltered">
                            <EmptyState
                                title="No request matches these filters"
                                :text="`The log holds ${count(page.total)} requests; none of them fit.`"
                            />
                            <div class="mt-2 flex justify-center">
                                <Button variant="bordered" size="sm" @click="clearFilters">Clear filters</Button>
                            </div>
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
                            <template v-for="row in rows" :key="row.id">
                                <tr
                                    :class="['cursor-pointer border-t border-line hover:bg-hover', opened?.row.id === row.id ? 'bg-sel' : '']"
                                    @click="open(row)"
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
                <template v-if="page?.nextBeforeId">
                    <div class="flex justify-center p-3"><Button variant="bordered" size="sm" @click="readOlder">Older requests</Button></div>
                </template>
            </div>
            <template v-if="opened && page">
                <RequestLogDetail :entry="opened" :slow-ms="page.slowMs" @close="opened = null" />
            </template>
        </div>
    </section>
</template>
