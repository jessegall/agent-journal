import { router } from "@inertiajs/vue3";
import { reloadAutomatically } from "./automaticRequests";
import { belongsToTab } from "./tabProps";

/** The props a reload is reading now. */
const loading = new Map<string, number>();

/** How long the queue gathers the updates that come close together before it reads them, in milliseconds. */
const GATHER_MS = 250;

/** The least time between two gathered reads, in milliseconds. */
const SPACING_MS = 1000;

/** The props live updates made stale, read together at the next gathered read. */
const gathered = new Set<string>();

let gatherTimer: ReturnType<typeof setTimeout> | undefined;

let lastGatheredAt = 0;
let address = "";
let catchingUp = false;

/**
 * Keeps one reload per prop on its way and at most one waiting: a live update for a prop that is still loading only
 * marks it to be read again, and that happens once the reload on its way returns, however many updates came meanwhile.
 * Updates that bring no values are gathered and read together in one reload at most once a second, so props that
 * different updates make stale do not each go out on their own.
 */
export function queueLiveReloads(): void {
    address = window.location.pathname;
    router.on("live", (event) => takesOver(event.detail.props, event.detail.payload) && event.preventDefault());
    router.on("start", (event) => noteLoading(event.detail.visit.only));
    router.on("finish", (event) => readWaitingAfter(event.detail.visit.only));
    router.on("navigate", ({ detail }) => {
        const next = new URL(detail.page.url, window.location.origin).pathname;

        if (next === address) return;

        address = next;
        [...gathered].filter((name) => !belongsToTab(name)).forEach((name) => gathered.delete(name));
        clearTimeout(gatherTimer);
        gatherTimer = undefined;
        lastGatheredAt = 0;
        catchingUp = false;
        scheduleRead();
    });
    document.addEventListener("visibilitychange", () => {
        if (document.hidden) catchingUp = true;
        else readGathered();
    });
}

/**
 * Notes the props a reload is reading now.
 */
export function noteLoading(props: string[]): void {
    props.forEach((prop) => loading.set(prop, (loading.get(prop) ?? 0) + 1));
}

/**
 * Whether the live update may reload now; otherwise its props wait for the reload on its way.
 */
function hasReloadInFlight(props: string[]): boolean {
    return props.some((prop) => loading.has(prop));
}

/**
 * Reads once more the props that went stale while a reload was on its way, once nothing reads them any more.
 */
export function readWaitingAfter(finished: string[]): void {
    finished.forEach((prop) => {
        const count = loading.get(prop) ?? 0;

        if (count > 1) loading.set(prop, count - 1);
        else loading.delete(prop);
    });

    if (gatherTimer === undefined) readGathered();
}

/**
 * Whether the queue reads the update's props itself, gathered with the others; an update that brings the values of
 * its props is left to Inertia, unless a reload of them is on its way.
 */
export function takesOver(props: string[], payload: unknown): boolean {
    if (bringsValues(payload) && !hasReloadInFlight(props)) {
        props.forEach((prop) => gathered.delete(prop));
        return false;
    }

    gatherLiveProps(props);
    return true;
}

/** Queues props that a websocket update could only invalidate. */
export function gatherLiveProps(props: string[]): void {
    props.forEach((prop) => gathered.add(prop));
    scheduleRead();
}

/**
 * Gives the props of the page that wait for a gathered read, and forgets them; those of the tab wait on.
 */
export function takeGathered(): string[] {
    const names = [...gathered].filter((name) => !belongsToTab(name));

    names.forEach((name) => gathered.delete(name));
    clearTimeout(gatherTimer);
    gatherTimer = undefined;
    scheduleRead();

    return names;
}

function scheduleRead(): void {
    if (document.hidden || ![...gathered].some((prop) => !loading.has(prop))) return;

    gatherTimer ??= setTimeout(readGathered, Math.max(GATHER_MS, lastGatheredAt + SPACING_MS - Date.now()));
}

/**
 * Reads the gathered props in one reload; one still loading waits for the reload on its way.
 */
export function readGathered(): void {
    clearTimeout(gatherTimer);
    gatherTimer = undefined;

    if (document.hidden) return;

    const pending = [...gathered];

    if (catchingUp && hasReloadInFlight(pending)) return;

    catchingUp = false;
    const ready = pending.filter((prop) => !loading.has(prop));
    ready.forEach((prop) => gathered.delete(prop));

    if (ready.length > 0) {
        lastGatheredAt = Date.now();
        // What belongs to the tab is read apart, as another page ends the reads of the page left.
        [ready.filter(belongsToTab), ready.filter((name) => !belongsToTab(name))]
            .filter((names) => names.length > 0)
            .forEach((names) => reloadAutomatically({ only: names }));
    }
}

function bringsValues(payload: unknown): boolean {
    const values = (payload as { __inertia?: { props?: unknown } } | null)?.__inertia?.props;

    return typeof values === "object" && values !== null && Object.keys(values).length > 0;
}
