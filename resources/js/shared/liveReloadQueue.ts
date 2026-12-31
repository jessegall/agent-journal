import { router, usePage } from "@inertiajs/vue3";
import type { RouterHandlers, RouterMiddleware } from "@/framework/routerMiddleware";
import { pathOf } from "@shared/pathOf";
import { forgetStaleNames, reloadAutomatically } from "./automaticRequests";
import { belongsToTab } from "./tabProps";

/** How long the queue gathers the updates that come close together before it reads them, in milliseconds. */
const GATHER_MS = 250;

/** The least time between two gathered reads, in milliseconds. */
const SPACING_MS = 1000;

/** How many ended actions the queue knows, as the live update of one may come after its response. */
const SETTLED_LIMIT = 20;

/**
 * Keeps one reload per prop on its way and at most one waiting, however many updates came meanwhile. Updates that bring
 * no values are read together in one reload, at most once a second, and one that asks for a longer pause no sooner.
 */
export class LiveReloadQueue implements RouterMiddleware {
    /** The props a reload is reading now, each with how many reloads read it. */
    private readonly loading = new Map<string, number>();

    /** The props live updates made stale, read together at the next gathered read. */
    private readonly gathered = new Set<string>();

    /** The actions of this tab on their way, each with the props its live updates made stale. */
    private readonly actions = new Map<string, Set<string>>();

    /** The last actions that ended, each with the props its response brought. */
    private readonly settled = new Map<string, readonly string[]>();

    /** When each prop was asked for last, for those that ask for a pause of their own. */
    private readonly readAt = new Map<string, number>();

    private gatherTimer: ReturnType<typeof setTimeout> | undefined;

    private timerEndsAt = 0;

    private lastGatheredAt = 0;

    private address: string | undefined;

    private isCatchingUp = false;

    /**
     * Follows the live updates of this tab from now on, and whether anybody looks at it.
     */
    start(): void {
        this.address = window.location.pathname;
        router.on("live", (event) => {
            if (this.takesOver(event.detail.props, event.detail.payload)) event.preventDefault();
        });
        document.addEventListener("visibilitychange", () => {
            if (document.hidden) this.isCatchingUp = true;
            else this.readGathered();
        });
    }

    /**
     * Follows the reloads and the pages of this tab.
     */
    handlers(): RouterHandlers {
        return {
            start: ({ visit }) => this.noteLoading(visit.only),
            finish: ({ visit }) => this.readWaitingAfter(visit.only),
            navigate: ({ page }) => this.enter(pathOf(page.url)),
        };
    }

    /**
     * Notes the props a reload is reading now.
     */
    noteLoading(props: string[]): void {
        props.forEach((prop) => {
            this.loading.set(prop, (this.loading.get(prop) ?? 0) + 1);
            this.readAt.set(prop, Date.now());
        });
    }

    /**
     * Plans a read of the props that went stale while a reload was on its way, once nothing reads them any more.
     */
    readWaitingAfter(finished: string[]): void {
        finished.forEach((prop) => {
            const count = this.loading.get(prop) ?? 0;

            if (count > 1) this.loading.set(prop, count - 1);
            else this.loading.delete(prop);
        });

        this.scheduleRead();
    }

    /**
     * Whether a reload of the prop is on its way.
     */
    isLoading(prop: string): boolean {
        return this.loading.has(prop);
    }

    /**
     * Whether the queue reads the update's props itself, gathered with the others; an update that brings the values of
     * its props is left to Inertia, unless a reload of them is on its way.
     */
    takesOver(props: string[], payload: unknown): boolean {
        const values = valuesOf(payload);

        if (Object.keys(values).length > 0 && !this.hasReloadInFlight(props)) {
            nameForWindows(props, values);
            props.forEach((prop) => this.gathered.delete(prop));
            return false;
        }

        this.gather(this.unsettledOf(props, causeOf(payload)));
        return true;
    }

    /**
     * Notes that an action of this tab is on its way: its response brings what it changed of the page, so a live update
     * it causes reads that no second time.
     */
    begin(id: string): void {
        this.actions.set(id, new Set());
    }

    /**
     * Notes that the action ended, with the props its response brought. What its live updates made stale beside those is
     * read at once.
     */
    end(id: string, brought: string[]): void {
        const stale = [...(this.actions.get(id) ?? [])];

        this.actions.delete(id);
        this.settled.set(id, brought);
        [...this.settled.keys()].slice(0, -SETTLED_LIMIT).forEach((old) => this.settled.delete(old));

        forgetStaleNames(brought);
        this.gather(stale.filter((name) => !brought.includes(name)));

        if (this.gathered.size > 0) this.readGathered(stale);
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
     * Reads the gathered props in one reload; one still loading waits for the reload on its way, and one that asked for a
     * pause waits until that is over, but for the urgent ones.
     */
    readGathered(urgent: string[] = []): void {
        this.stopTimer();

        if (document.hidden) return;

        const pending = [...this.gathered];

        if (this.isCatchingUp && this.hasReloadInFlight(pending)) return;

        this.isCatchingUp = false;
        const isDue = (prop: string): boolean => urgent.includes(prop) || this.waitOf(prop) === 0;
        const ready = pending.filter((prop) => !this.loading.has(prop) && isDue(prop));
        ready.forEach((prop) => this.gathered.delete(prop));

        if (ready.length > 0) {
            this.lastGatheredAt = Date.now();
            // What belongs to the tab is read apart, as another page ends the reads of the page left.
            [ready.filter(belongsToTab), ready.filter((name) => !belongsToTab(name))]
                .filter((names) => names.length > 0)
                .forEach((names) => reloadAutomatically({ only: names }));
        }

        this.scheduleRead();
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
        this.readAt.clear();
        this.isCatchingUp = false;
        this.scheduleRead();
    }

    /**
     * The props of the update to read: none while the action of this tab that caused it is on its way, as its response
     * may bring them, and those the response did not bring once it came.
     */
    private unsettledOf(props: string[], cause: string | undefined): string[] {
        if (cause === undefined) return props;

        const held = this.actions.get(cause);

        if (held !== undefined) {
            props.forEach((name) => held.add(name));

            return [];
        }

        const brought = props.filter((name) => this.settled.get(cause)?.includes(name));

        forgetStaleNames(brought);

        return props.filter((name) => !brought.includes(name));
    }

    private hasReloadInFlight(props: string[]): boolean {
        return props.some((prop) => this.isLoading(prop));
    }

    private scheduleRead(): void {
        const waiting = [...this.gathered].filter((prop) => !this.loading.has(prop));

        if (document.hidden || waiting.length === 0) return;

        const pause = Math.min(...waiting.map((prop) => this.waitOf(prop)));
        const wait = Math.max(GATHER_MS, this.lastGatheredAt + SPACING_MS - Date.now(), pause);
        const endsAt = Date.now() + wait;

        if (this.gatherTimer !== undefined && this.timerEndsAt <= endsAt) return;

        this.stopTimer();
        this.timerEndsAt = endsAt;
        this.gatherTimer = setTimeout(() => this.readGathered(), wait);
    }

    /**
     * How long the prop still waits, as the server gave it a pause between two reads.
     */
    private waitOf(prop: string): number {
        const pause = usePage().liveProps?.[prop]?.throttle ?? 0;

        return Math.max(0, (this.readAt.get(prop) ?? -Infinity) + pause - Date.now());
    }

    private stopTimer(): void {
        clearTimeout(this.gatherTimer);
        this.gatherTimer = undefined;
    }
}

/** The queue of this tab. */
export const liveReloads = new LiveReloadQueue();

/** The id of the action that caused the update; none for one that came another way. */
function causeOf(payload: unknown): string | undefined {
    return (payload as { cause?: string } | null)?.cause;
}

/** The values the update brings, by the name of their prop; empty for one that brings none. */
function valuesOf(payload: unknown): Record<string, unknown> {
    const values = (payload as { __inertia?: { props?: unknown } } | null)?.__inertia?.props;

    return typeof values === "object" && values !== null ? (values as Record<string, unknown>) : {};
}

/**
 * Gives each value the name under which a window over the page holds it too, such as `openConversations.<chat>.agentTurn`:
 * Inertia fetches a prop whose name is not among the values.
 */
function nameForWindows(props: string[], values: Record<string, unknown>): void {
    props.forEach((prop) => {
        const name = prop.split(".").at(-1)!;

        if (!(prop in values) && name in values) values[prop] = values[name];
    });
}
