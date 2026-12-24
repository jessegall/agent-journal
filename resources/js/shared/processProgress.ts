import { http } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, shallowRef, watch, type ComputedRef } from "vue";
import { progress as progressRoute } from "@generated/routes/processes";
import type { ProcessProgressData, ProcessProgressListData } from "@/generated/types/core";
import { AUTOMATIC, CAUSE_HEADER } from "@shared/automaticRequests";

/**
 * How long the page rests between two readings of how far its running processes are.
 */
export const READ_AGAIN_MILLISECONDS = 2000;

/** How many places on the page show each running process. */
const places = new Map<string, number>();

/** What was read last of each. */
const progressById = shallowRef<Record<string, ProcessProgressData>>({});

let timer: number | undefined;

/**
 * How far the running process is: what the page came with, and then what is read again while it stands on the page, as
 * no event tells what a process prints. All places share one request, and a page nobody looks at asks for nothing.
 */
export function useProcessProgress(
    processId: () => string | null,
    given: () => ProcessProgressData | null,
): ComputedRef<ProcessProgressData | null> {
    let followedId: string | null = null;

    function follow(id: string | null): void {
        if (followedId !== null) leave(followedId);
        if (id !== null) enter(id);

        followedId = id;
    }

    watch(processId, follow, { immediate: true });
    onBeforeUnmount(() => follow(null));

    return computed(() => progressById.value[processId() ?? ""] ?? given());
}

function enter(id: string): void {
    places.set(id, (places.get(id) ?? 0) + 1);

    readLater();
}

function leave(id: string): void {
    const left = (places.get(id) ?? 1) - 1;

    if (left > 0) {
        places.set(id, left);

        return;
    }

    places.delete(id);

    const { [id]: _gone, ...others } = progressById.value;

    progressById.value = others;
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
        url: progressRoute({ query: { processes } }).url,
        headers: { Accept: "application/json", [CAUSE_HEADER]: AUTOMATIC },
    });

    const { progress } = JSON.parse(response.data) as ProcessProgressListData;
    const shown = Object.entries({ ...progressById.value, ...progress }).filter(([id]) => places.has(id));

    progressById.value = Object.fromEntries(shown);
}
