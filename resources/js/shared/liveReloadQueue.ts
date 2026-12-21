import { router } from "@inertiajs/vue3";
import { reloadAutomatically } from "./automaticRequests";

/** The props a reload is reading now. */
const loading = new Set<string>();

/** The props a live update made stale while they were loading: read once more after that reload returns. */
const waiting = new Set<string>();

/**
 * Keeps one reload per prop on its way and at most one waiting: a live update for a prop that is still loading only
 * marks it to be read again, and that happens once the reload on its way returns, however many updates came meanwhile.
 */
export function queueLiveReloads(): void {
    router.on("live", (event) => holdWhileLoading(event.detail.props) || event.preventDefault());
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
