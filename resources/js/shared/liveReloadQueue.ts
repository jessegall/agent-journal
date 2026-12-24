import { router } from "@inertiajs/vue3";
import { forgetStaleNames, reloadAutomatically } from "./automaticRequests";
import { belongsToTab } from "./tabProps";

/** How long the queue gathers the updates that come close together before it reads them, in milliseconds. */
const GATHER_MS = 250;

/** The least time between two gathered reads, in milliseconds. */
const SPACING_MS = 1000;

/** How many answered actions the queue knows, as the live update of one may come after its answer. */
const ANSWERED_LIMIT = 20;

/**
 * Keeps one reload per prop on its way and at most one waiting: a live update for a prop that is still loading only
 * marks it to be read again, and that happens once the reload on its way returns, however many updates came meanwhile.
 * Updates that bring no values are gathered and read together in one reload at most once a second, so props that
 * different updates make stale do not each go out on their own.
 */
export class LiveReloadQueue {
    /** The props a reload is reading now, each with how many reloads read it. */
    private readonly loading = new Map<string, number>();

    /** The props live updates made stale, read together at the next gathered read. */
    private readonly gathered = new Set<string>();

    /** The actions of this tab on their way, each with the props its live updates made stale. */
    private readonly actions = new Map<string, Set<string>>();

    /** The actions whose answer held what they changed of the page, the last ones. */
    private answered: string[] = [];

    private gatherTimer: ReturnType<typeof setTimeout> | undefined;

    private lastGatheredAt = 0;

    private address = "";

    private isCatchingUp = false;

    /**
     * Follows the live updates, the reloads and the pages of this tab from now on.
     */
    start(): void {
        this.address = window.location.pathname;
        router.on("live", (event) => {
            if (this.takesOver(event.detail.props, event.detail.payload)) event.preventDefault();
        });
        router.on("start", (event) => this.noteLoading(event.detail.visit.only));
        router.on("finish", (event) => this.readWaitingAfter(event.detail.visit.only));
        router.on("navigate", ({ detail }) => this.enter(new URL(detail.page.url, window.location.origin).pathname));
        document.addEventListener("visibilitychange", () => {
            if (document.hidden) this.isCatchingUp = true;
            else this.readGathered();
        });
    }

    /**
     * Notes the props a reload is reading now.
     */
    noteLoading(props: string[]): void {
        props.forEach((prop) => this.loading.set(prop, (this.loading.get(prop) ?? 0) + 1));
    }

    /**
     * Reads once more the props that went stale while a reload was on its way, once nothing reads them any more.
     */
    readWaitingAfter(finished: string[]): void {
        finished.forEach((prop) => {
            const count = this.loading.get(prop) ?? 0;

            if (count > 1) this.loading.set(prop, count - 1);
            else this.loading.delete(prop);
        });

        if (this.gatherTimer === undefined) this.readGathered();
    }

    /**
     * Whether the queue reads the update's props itself, gathered with the others; an update that brings the values of
     * its props is left to Inertia, unless a reload of them is on its way.
     */
    takesOver(props: string[], payload: unknown): boolean {
        if (bringsValues(payload) && !this.hasReloadInFlight(props)) {
            props.forEach((prop) => this.gathered.delete(prop));
            return false;
        }

        this.gather(this.unansweredOf(props, causeOf(payload)));
        return true;
    }

    /**
     * Notes that an action of this tab is on its way: its answer brings what it changed of the page, so a live update
     * it causes reads that no second time.
     */
    begin(id: string): void {
        this.actions.set(id, new Set());
    }

    /**
     * Notes that the action was answered. What its live updates made stale is read after all when the answer did not
     * hold it, and what stands beside the page at once.
     */
    end(id: string, holdsChanges: boolean): void {
        const stale = [...(this.actions.get(id) ?? [])];

        this.actions.delete(id);

        if (holdsChanges) {
            this.answered = [...this.answered, id].slice(-ANSWERED_LIMIT);
            forgetStaleNames(stale);
        } else {
            this.gather(stale);
        }

        if (this.gathered.size > 0) this.readGathered();
    }

    /**
     * Queues props that a websocket update could only invalidate.
     */
    gather(props: string[]): void {
        props.forEach((prop) => this.gathered.add(prop));
        this.scheduleRead();
    }

    /**
     * Gives the props of the page that wait for a gathered read, and forgets them; those of the tab wait on.
     */
    takeGathered(): string[] {
        const names = [...this.gathered].filter((name) => !belongsToTab(name));

        names.forEach((name) => this.gathered.delete(name));
        this.stopTimer();
        this.scheduleRead();

        return names;
    }

    /**
     * Reads the gathered props in one reload; one still loading waits for the reload on its way.
     */
    readGathered(): void {
        this.stopTimer();

        if (document.hidden) return;

        const pending = [...this.gathered];

        if (this.isCatchingUp && this.hasReloadInFlight(pending)) return;

        this.isCatchingUp = false;
        const ready = pending.filter((prop) => !this.loading.has(prop));
        ready.forEach((prop) => this.gathered.delete(prop));

        if (ready.length > 0) {
            this.lastGatheredAt = Date.now();
            // What belongs to the tab is read apart, as another page ends the reads of the page left.
            [ready.filter(belongsToTab), ready.filter((name) => !belongsToTab(name))]
                .filter((names) => names.length > 0)
                .forEach((names) => reloadAutomatically({ only: names }));
        }
    }

    /**
     * Forgets what the page left still waited for, once the tab shows another page.
     */
    private enter(address: string): void {
        if (address === this.address) return;

        this.address = address;
        [...this.gathered].filter((name) => !belongsToTab(name)).forEach((name) => this.gathered.delete(name));
        this.stopTimer();
        this.lastGatheredAt = 0;
        this.isCatchingUp = false;
        this.scheduleRead();
    }

    /**
     * The props an action's answer does not bring: all of them for an update no action of this tab caused, else those
     * that stand beside the page, such as in a window over it or in an open card.
     */
    private unansweredOf(props: string[], cause: string | undefined): string[] {
        const held = cause === undefined ? undefined : this.actions.get(cause);

        if (cause === undefined || (held === undefined && !this.answered.includes(cause))) return props;

        const ofPage = props.filter(isOfPage);

        if (held) ofPage.forEach((name) => held.add(name));
        else forgetStaleNames(ofPage);

        return props.filter((name) => !isOfPage(name));
    }

    private hasReloadInFlight(props: string[]): boolean {
        return props.some((prop) => this.loading.has(prop));
    }

    private scheduleRead(): void {
        if (document.hidden || ![...this.gathered].some((prop) => !this.loading.has(prop))) return;

        this.gatherTimer ??= setTimeout(
            () => this.readGathered(),
            Math.max(GATHER_MS, this.lastGatheredAt + SPACING_MS - Date.now()),
        );
    }

    private stopTimer(): void {
        clearTimeout(this.gatherTimer);
        this.gatherTimer = undefined;
    }
}

/** The queue of this tab. */
export const liveReloads = new LiveReloadQueue();

/** Whether the prop is a value of the page itself. */
function isOfPage(name: string): boolean {
    return !name.includes(".") && !belongsToTab(name);
}

/** The id of the action that caused the update; none for one that came another way. */
function causeOf(payload: unknown): string | undefined {
    return (payload as { cause?: string } | null)?.cause;
}

function bringsValues(payload: unknown): boolean {
    const values = (payload as { __inertia?: { props?: unknown } } | null)?.__inertia?.props;

    return typeof values === "object" && values !== null && Object.keys(values).length > 0;
}
