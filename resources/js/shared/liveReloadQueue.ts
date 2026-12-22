import { router } from "@inertiajs/vue3";
import { reloadAutomatically } from "./automaticRequests";

/** The props a reload is reading now. */
const loading = new Set<string>();

/** The props a live update made stale while they were loading: read once more after that reload returns. */
const waiting = new Set<string>();

/** How long the queue gathers the updates that come close together before it reads them, in milliseconds. */
const GATHER_MS = 250;

/** The least time between two gathered reads, in milliseconds. */
const SPACING_MS = 1000;

/** The props live updates made stale, read together at the next gathered read. */
const gathered = new Set<string>();

let gatherTimer: ReturnType<typeof setTimeout> | undefined;

let lastGatheredAt = 0;

/**
 * Keeps one reload per prop on its way and at most one waiting: a live update for a prop that is still loading only
 * marks it to be read again, and that happens once the reload on its way returns, however many updates came meanwhile.
 * Updates that bring no values are gathered and read together in one reload at most once a second, so props that
 * different updates make stale do not each go out on their own.
 */
export function queueLiveReloads(): void {
    router.on("live", (event) => takesOver(event.detail.props, event.detail.payload) && event.preventDefault());
    router.on("start", (event) => noteLoading(event.detail.visit.only));
    router.on("finish", (event) => readWaitingAfter(event.detail.visit.only));
}

/**
 * Notes the props a reload is reading now.
 */
export function noteLoading(props: string[]): void {
    props.forEach((prop) => loading.add(prop));
}

/**
 * Whether the live update may reload now; otherwise its props wait for the reload on its way.
 */
export function holdWhileLoading(props: string[]): boolean {
    const isLoading = props.some((prop) => loading.has(prop));

    if (isLoading) {
        props.forEach((prop) => waiting.add(prop));
    }

    return !isLoading;
}

/**
 * Reads once more the props that went stale while a reload was on its way, once nothing reads them any more.
 */
export function readWaitingAfter(finished: string[]): void {
    finished.forEach((prop) => loading.delete(prop));

    const again = [...waiting].filter((prop) => !loading.has(prop));

    again.forEach((prop) => waiting.delete(prop));

    if (again.length > 0) {
        reloadAutomatically({ only: again });
    }
}

/**
 * Whether the queue reads the update's props itself, gathered with the others; an update that brings the values of
 * its props is left to Inertia, unless a reload of them is on its way.
 */
export function takesOver(props: string[], payload: unknown): boolean {
    if (bringsValues(payload)) {
        return !holdWhileLoading(props);
    }

    props.forEach((prop) => gathered.add(prop));
    gatherTimer ??= setTimeout(readGathered, Math.max(GATHER_MS, lastGatheredAt + SPACING_MS - Date.now()));

    return true;
}

/**
 * Reads the gathered props in one reload; one still loading waits for the reload on its way.
 */
export function readGathered(): void {
    gatherTimer = undefined;

    const ready = [...gathered].filter((prop) => !loading.has(prop));

    gathered.forEach((prop) => loading.has(prop) && waiting.add(prop));
    gathered.clear();

    if (ready.length > 0) {
        lastGatheredAt = Date.now();
        reloadAutomatically({ only: ready });
    }
}

function bringsValues(payload: unknown): boolean {
    const values = (payload as { __inertia?: { props?: unknown } } | null)?.__inertia?.props;

    return typeof values === "object" && values !== null && Object.keys(values).length > 0;
}
