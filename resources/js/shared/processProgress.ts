import { http } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, shallowRef, watch, type ComputedRef, type ShallowRef } from "vue";
import { progress as progressRoute } from "@generated/routes/processes";
import type {
    ProcessAdditionData,
    ProcessMemoryData,
    ProcessProgressData,
    ProcessProgressListData,
    ShownProcessData,
} from "@/generated/types/core";
import { AUTOMATIC, CAUSE_HEADER } from "@shared/automaticRequests";
import { journalEcho } from "@shared/echo";
import { signedInActorId } from "@shared/signedInActor";

/** The broadcast of what a process did. A name of our own starts with a dot, or Echo listens for an event of Laravel. */
const PROCESS_SHOWN = ".ProcessShown";

/** How long the page waits for more places before it asks for their processes together. */
export const TOGETHER_MILLISECONDS = 200;

/** How often the page says that it is still open. What the processes do comes in a broadcast. */
export const FOLLOW_AGAIN_MILLISECONDS = 60_000;

/** How many processes one request takes, and how many of them open: the newest on the page count. */
const MOST_SHOWN = 100;
const MOST_OPEN = 20;

/** The most characters of output kept of one process. */
const CHARACTERS_KEPT = 400_000;

/** How many places on the page show each running process, and how many of them what it prints. */
const places = new Map<string, number>();
const openPlaces = new Map<string, number>();

/** What came last of each. */
const progressById = shallowRef<Record<string, ProcessProgressData>>({});
const memoryById = shallowRef<Record<string, ProcessMemoryData>>({});
const linesById = shallowRef<Record<string, string>>({});

/** Who waits for the end of a process. */
const endListeners = new Set<(processId: string) => void>();

let timer: number | undefined;
let isListening = false;

/**
 * How far the running process is: what the page came with, and then what the server sends while it stands on the page.
 * All places share one request, which says what is open, and a page nobody looks at asks for nothing.
 */
export function useProcessProgress(
    processId: () => string | null,
    given: () => ProcessProgressData | null,
): ComputedRef<ProcessProgressData | null> {
    return followedValue(progressById, processId, given);
}

/**
 * The memory the running process holds, sent in the same way.
 */
export function useProcessMemory(
    processId: () => string | null,
    given: () => ProcessMemoryData | null,
): ComputedRef<ProcessMemoryData | null> {
    return followedValue(memoryById, processId, given);
}

/** What the server last sent of the process, or else what the page came with; followed while it stands on the page. */
function followedValue<Value>(
    sent: ShallowRef<Record<string, Value>>,
    processId: () => string | null,
    given: () => Value | null,
): ComputedRef<Value | null> {
    useFollowed(processId, places);

    return computed(() => sent.value[processId() ?? ""] ?? given());
}

/**
 * What a running process printed whose output is open: what the page came with, and what the server sends behind it.
 */
export function useProcessLines(
    processId: () => string | null,
    given: () => string | null,
): ComputedRef<string | null> {
    useFollowed(processId, places);
    useFollowed(processId, openPlaces);

    return computed(() => {
        const lines = linesById.value[processId() ?? ""];

        return lines === undefined ? given() : joined(given() ?? "", lines);
    });
}

/**
 * What a process printed last, read once; nothing when it printed nothing or the read failed. For one that ended, as
 * nothing is sent about it any more.
 */
export async function readProcessLines(processId: string): Promise<string | null> {
    const read = await request([processId], [processId]).catch(() => null);

    return read?.lines[processId] ?? null;
}

/**
 * Calls the listener once the running process ended, for a place no event reaches.
 */
export function useProcessEnd(processId: () => string | null, listener: () => void): void {
    useFollowed(processId, places);

    function passOn(endedId: string): void {
        if (endedId === processId()) listener();
    }

    endListeners.add(passOn);
    onBeforeUnmount(() => endListeners.delete(passOn));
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
    const isNew = !counted.has(id);

    counted.set(id, (counted.get(id) ?? 0) + 1);

    if (isNew) {
        listen();
        readIn(TOGETHER_MILLISECONDS);
    }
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

/** Listens for what the server sends for as long as the page is open. */
function listen(): void {
    if (isListening) return;

    isListening = true;

    journalEcho().private(`journal.user.${signedInActorId()}`).listen(PROCESS_SHOWN, show);
    document.addEventListener("visibilitychange", readWhenSeen);
}

function readWhenSeen(): void {
    if (!document.hidden) readIn(0);
}

/** Takes in what one process did; nothing for one that no place shows. */
function show({ process }: { process: ShownProcessData }): void {
    const { processId, progress, memory, addition, isOver } = process;

    if (!places.has(processId)) return;

    if (progress) progressById.value = { ...progressById.value, [processId]: progress };
    if (memory) memoryById.value = { ...memoryById.value, [processId]: memory };
    if (addition && openPlaces.has(processId)) add(processId, addition);
    if (isOver) endListeners.forEach((listener) => listener(processId));
}

/** Puts new lines behind those that are there. When they do not fit, the page missed some and reads once more. */
function add(processId: string, { after, text }: ProcessAdditionData): void {
    const lines = linesById.value[processId];

    if (after === null) {
        keepLines(processId, text);
    } else if (lines === undefined || !lines.includes(after)) {
        readIn(0);
    } else {
        keepLines(processId, lines.slice(0, lines.lastIndexOf(after) + after.length) + text);
    }
}

function keepLines(processId: string, lines: string): void {
    linesById.value = { ...linesById.value, [processId]: lines.slice(-CHARACTERS_KEPT) };
}

/** The last lines behind the output they go on from; the last lines alone when lines in between were missed. */
function joined(earlier: string, lines: string): string {
    let shared = Math.min(earlier.length, lines.length);

    while (shared > 0 && !lines.startsWith(earlier.slice(-shared))) shared -= 1;

    return shared === 0 ? lines : earlier.slice(0, -shared) + lines;
}

function readIn(milliseconds: number): void {
    window.clearTimeout(timer);

    timer = window.setTimeout(readAgain, milliseconds);
}

async function readAgain(): Promise<void> {
    if (places.size === 0) return;

    if (!document.hidden) await read().catch(() => undefined);

    readIn(FOLLOW_AGAIN_MILLISECONDS);
}

async function request(processes: string[], open: string[]): Promise<ProcessProgressListData> {
    const response = await http.getClient().request({
        method: "get",
        url: progressRoute({ query: { processes, open } }).url,
        headers: { Accept: "application/json", [CAUSE_HEADER]: AUTOMATIC },
    });

    return JSON.parse(response.data) as ProcessProgressListData;
}

async function read(): Promise<void> {
    const open = [...openPlaces.keys()].slice(-MOST_OPEN);
    const { progress, memory, lines } = await request([...places.keys()].slice(-MOST_SHOWN), open);

    progressById.value = onlyShown({ ...progressById.value, ...progress }, places);
    memoryById.value = onlyShown({ ...memoryById.value, ...memory }, places);

    for (const [id, last] of Object.entries(lines)) {
        if (openPlaces.has(id)) keepLines(id, joined(linesById.value[id] ?? "", last));
    }
}

function onlyShown<T>(byId: Record<string, T>, counted: Map<string, number>): Record<string, T> {
    return Object.fromEntries(Object.entries(byId).filter(([id]) => counted.has(id)));
}
