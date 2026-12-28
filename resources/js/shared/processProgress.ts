import { http } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, shallowRef, watch, type ComputedRef } from "vue";
import { progress as progressRoute } from "@generated/routes/processes";
import type { ProcessMemoryData, ProcessProgressData, ProcessProgressListData } from "@/generated/types/core";
import { AUTOMATIC, CAUSE_HEADER } from "@shared/automaticRequests";

/**
 * How long the page rests between two readings of how far its running processes are.
 */
export const READ_AGAIN_MILLISECONDS = 2000;

/** How many places on the page show each running process, and how many of them what it prints. */
const places = new Map<string, number>();
const openPlaces = new Map<string, number>();

/** What was read last of each. */
const progressById = shallowRef<Record<string, ProcessProgressData>>({});
const memoryById = shallowRef<Record<string, ProcessMemoryData>>({});
const linesById = shallowRef<Record<string, string>>({});

let timer: number | undefined;

/**
 * How far the running process is: what the page came with, and then what is read again while it stands on the page, as
 * no event brings what a process prints. All places share one request, and a page nobody looks at asks for nothing.
 */
export function useProcessProgress(
    processId: () => string | null,
    given: () => ProcessProgressData | null,
): ComputedRef<ProcessProgressData | null> {
    useFollowed(processId, places);

    return computed(() => progressById.value[processId() ?? ""] ?? given());
}

/**
 * The memory the running process holds, read again in the same way.
 */
export function useProcessMemory(
    processId: () => string | null,
    given: () => ProcessMemoryData | null,
): ComputedRef<ProcessMemoryData | null> {
    useFollowed(processId, places);

    return computed(() => memoryById.value[processId() ?? ""] ?? given());
}

/**
 * The last lines of a running process whose output is open, read again in the same way.
 */
export function useProcessLines(processId: () => string | null, given: () => string | null): ComputedRef<string | null> {
    useFollowed(processId, places);
    useFollowed(processId, openPlaces);

    return computed(() => linesById.value[processId() ?? ""] ?? given());
}

function useFollowed(processId: () => string | null, counted: Map<string, number>): void {
    let followedId: string | null = null;

    function follow(id: string | null): void {
        if (followedId !== null) leave(followedId, counted);
        if (id !== null) enter(id, counted);

        followedId = id;
    }

    watch(processId, follow, { immediate: true });
    onBeforeUnmount(() => follow(null));
}

function enter(id: string, counted: Map<string, number>): void {
    counted.set(id, (counted.get(id) ?? 0) + 1);

    readLater();
}

function leave(id: string, counted: Map<string, number>): void {
    const left = (counted.get(id) ?? 1) - 1;

    if (left > 0) {
        counted.set(id, left);

        return;
    }

    counted.delete(id);

    progressById.value = onlyShown(progressById.value, places);
    memoryById.value = onlyShown(memoryById.value, places);
    linesById.value = onlyShown(linesById.value, openPlaces);
}

function readLater(): void {
    if (timer === undefined && places.size > 0) timer = window.setTimeout(readAgain, READ_AGAIN_MILLISECONDS);
}

async function readAgain(): Promise<void> {
    if (!document.hidden) await read([...places.keys()]).catch(() => undefined);

    timer = undefined;

    readLater();
}

async function read(processes: string[]): Promise<void> {
    if (processes.length === 0) return;

    const response = await http.getClient().request({
        method: "get",
        url: progressRoute({ query: { processes, open: [...openPlaces.keys()] } }).url,
        headers: { Accept: "application/json", [CAUSE_HEADER]: AUTOMATIC },
    });

    const { progress, memory, lines } = JSON.parse(response.data) as ProcessProgressListData;

    progressById.value = onlyShown({ ...progressById.value, ...progress }, places);
    memoryById.value = onlyShown({ ...memoryById.value, ...memory }, places);
    linesById.value = onlyShown({ ...linesById.value, ...lines }, openPlaces);
}

function onlyShown<T>(byId: Record<string, T>, counted: Map<string, number>): Record<string, T> {
    return Object.fromEntries(Object.entries(byId).filter(([id]) => counted.has(id)));
}
