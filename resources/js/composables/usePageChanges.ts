import type { PendingVisit } from "@inertiajs/core";
import { router, usePage } from "@inertiajs/vue3";
import { onBeforeUnmount, onMounted, reactive, readonly, ref, watch } from "vue";
import { LOADER_HEADER } from "@/framework/loaders";
import { login } from "@/routes";
import { LivePageFreshness } from "./livePageFreshness";
import { traceLive } from "./liveTrace";
import { purge, trackProtectedRead } from "./protectedView";

/**
 * Keeps the page on screen up to date with the live changes, as this tab's own reloads that never cancel a form or a
 * visit: changes during a read make one more read, a form being sent makes it wait, and a failed read retries with a
 * growing pause, giving up a read with no answer by its deadline.
 */
export type PageReadStatus = "idle" | "reading" | "retrying" | "failed";

/**
 * How one read ended: its answer was applied, it failed, or a navigation cancelled it.
 */
export type PageReadEnd = "applied" | "failed" | "cancelled";

/**
 * Reads the named props again and calls ended exactly once when that read is over.
 */
export type PageRead = (only: string[], ended: (end: PageReadEnd, applied?: string[]) => void) => void;

const RETRY_DELAYS_MS = [1000, 2000, 4000];

/**
 * The pause before the first retry of a read that stays failed after its quick retries; each next one doubles it up to
 * the most.
 */
const FAILED_RETRY_FIRST_MS = 10000;

const FAILED_RETRY_MOST_MS = 60000;

/**
 * How long a read may wait for its answer before it counts as failed.
 */
const READ_DEADLINE_MS = 20000;

/**
 * One read in flight: over once it ended or was given up.
 */
type ReadInFlight = { isOver: boolean };

/**
 * The page reads of one tab: one at a time, each covering every change marked before it started.
 */
export class PageReadScheduler {
    readonly status = ref<PageReadStatus>("idle");

    /**
     * The dirty generation the last applied read covered.
     */
    readonly appliedGeneration = ref(0);

    /**
     * The props marked to be read again and not yet read.
     */
    private readonly wanted = new Set<string>();

    private dirtyGeneration = 0;

    private isReading = false;

    private formsSending = 0;

    private failures = 0;

    private retryTimer: ReturnType<typeof setTimeout> | undefined;

    private deadlineTimer: ReturnType<typeof setTimeout> | undefined;

    private inFlight: ReadInFlight | undefined;

    private queuedRead: (() => void) | undefined;

    private wakeOnQueuedRead = false;

    /**
     * @param timedOut called with the props of a read that got no answer within its deadline
     */
    constructor(
        private readonly read: PageRead,
        private readonly timedOut: (only: string[]) => void = () => undefined,
        private readonly applied: (only: string[]) => void = () => undefined,
    ) {}

    /**
     * Marks the props dirty and answers the generation marked: a read covers it once appliedGeneration reaches it.
     */
    markDirty(props: string[]): number {
        const marked = this.remember(props);
        this.readDirty();

        return marked;
    }

    queueDirty(props: string[]): void {
        this.remember(props);

        if (this.queuedRead !== undefined) {
            return;
        }

        const run = () => {
            if (this.queuedRead !== run) {
                return;
            }

            this.queuedRead = undefined;
            const wake = this.wakeOnQueuedRead;
            this.wakeOnQueuedRead = false;

            if (wake) {
                this.readDirty();

                return;
            }

            this.readNext();
        };
        this.queuedRead = run;
        queueMicrotask(run);
    }

    wakeOnSignal(): void {
        this.wakeOnQueuedRead = true;
    }

    /**
     * Reads the props again now, after a failure or when the user asks for it.
     */
    retry(props: string[]): void {
        props.forEach((prop) => this.wanted.add(prop));
        this.dirtyGeneration = Math.max(this.dirtyGeneration, this.appliedGeneration.value + 1);
        this.resume();
    }

    formStarted(): void {
        this.formsSending++;
    }

    formFinished(): void {
        this.formsSending = Math.max(0, this.formsSending - 1);
        this.readNext();
    }

    /**
     * A navigation brought a new page: dirty work a cancelled read left is read on it.
     */
    pageArrived(): void {
        this.readNext();
    }

    /**
     * Nothing waits any more: the user signed out or changed.
     */
    forget(): void {
        this.queuedRead = undefined;
        this.wakeOnQueuedRead = false;
        clearTimeout(this.retryTimer);
        clearTimeout(this.deadlineTimer);
        this.retryTimer = undefined;
        this.deadlineTimer = undefined;
        this.giveUpRead();
        this.formsSending = 0;
        this.failures = 0;
        this.wanted.clear();
        this.dirtyGeneration = this.appliedGeneration.value;
        this.status.value = "idle";
    }

    private remember(props: string[]): number {
        props.forEach((prop) => this.wanted.add(prop));

        return ++this.dirtyGeneration;
    }

    private readDirty(): void {
        if (this.status.value === "failed") {
            this.resume();

            return;
        }

        this.readNext();
    }

    private resume(): void {
        clearTimeout(this.retryTimer);
        this.retryTimer = undefined;
        this.failures = 0;
        this.status.value = "idle";
        traceLive("read resumed");
        this.readNext();
    }

    /**
     * Lets go of the read in flight: its late answer changes nothing here.
     */
    private giveUpRead(): void {
        if (this.inFlight !== undefined) {
            this.inFlight.isOver = true;
        }

        this.inFlight = undefined;
        this.isReading = false;
    }

    private readNext(): void {
        if (!this.isDirty() || !this.canStart()) {
            return;
        }

        const covered = this.dirtyGeneration;
        const only = [...this.wanted];
        const read: ReadInFlight = { isOver: false };
        this.wanted.clear();
        this.isReading = true;
        this.inFlight = read;
        this.status.value = this.failures === 0 ? "reading" : "retrying";

        this.deadlineTimer = setTimeout(() => {
            if (read.isOver) {
                return;
            }

            traceLive("read timed out");
            this.giveUpRead();
            this.timedOut(only);
            this.settle("failed", covered, only);
        }, READ_DEADLINE_MS);

        this.read(only, (end, applied) => {
            if (read.isOver) {
                return;
            }

            clearTimeout(this.deadlineTimer);
            this.deadlineTimer = undefined;
            this.giveUpRead();
            this.settle(end, covered, only);

            if (end === "applied") {
                this.applied(applied ?? only);
            }

            // A navigation cancelled it: the page it leads to reads the dirty work when it arrives. A signal marked
            // since the read started is what cancelled it, and no page follows, so its read comes now.
            if (end !== "cancelled" || this.dirtyGeneration > covered) {
                this.readNext();
            }
        });
    }

    private settle(end: PageReadEnd, covered: number, only: string[]): void {
        if (end === "applied") {
            this.failures = 0;
            this.appliedGeneration.value = Math.max(this.appliedGeneration.value, covered);
            this.status.value = "idle";

            return;
        }

        only.forEach((prop) => this.wanted.add(prop));

        if (end === "cancelled") {
            traceLive("read cancelled");
            this.status.value = "idle";

            return;
        }

        this.failures++;
        this.status.value = this.failures > RETRY_DELAYS_MS.length ? "failed" : "retrying";
        this.retryTimer = setTimeout(() => {
            this.retryTimer = undefined;
            this.readNext();
        }, this.retryDelay());
    }

    /**
     * The pause after the latest failure: 1, 2 and 4 seconds, then a growing one, never past the most.
     */
    private retryDelay(): number {
        if (this.failures <= RETRY_DELAYS_MS.length) {
            return RETRY_DELAYS_MS[this.failures - 1];
        }

        return Math.min(
            FAILED_RETRY_FIRST_MS * 2 ** (this.failures - RETRY_DELAYS_MS.length - 1),
            FAILED_RETRY_MOST_MS,
        );
    }

    private isDirty(): boolean {
        return this.dirtyGeneration > this.appliedGeneration.value;
    }

    private canStart(): boolean {
        return !this.isReading && this.formsSending === 0 && this.retryTimer === undefined;
    }
}

/**
 * The props the last failed page read included: each keeps what it showed, read-only, until a read applies again.
 * A prop the page did not read in that batch stays fresh.
 */
const staleProps = reactive(new Set<string>());

/**
 * The header that marks this tab's own page read, so its before event is let through whenever it goes out, also when
 * it waited behind another reload.
 */
const OWN_READ = "X-Journal-Own-Read";

/**
 * The live props the page on screen holds: those the server marked live and the page asked for.
 */
function requestedLiveProps(): string[] {
    const page = usePage();

    return Object.keys(page.liveProps ?? {}).filter((prop) => page.props[prop] !== undefined);
}

/**
 * The deferred props the page on screen holds: each shows only once a read in the current protected generation
 * answered it, so one cleared view must be read again with the live props.
 */
function requestedDeferredProps(): string[] {
    const page = usePage();

    return Object.values(page.deferredProps ?? {})
        .flat()
        .filter((prop) => page.props[prop] !== undefined);
}

/**
 * One page read: an async partial reload of the props still on the page, which never cancels a form or a navigation.
 */
function readPage(wanted: string[], ended: (end: PageReadEnd, applied?: string[]) => void): void {
    const requested = new Set([...requestedLiveProps(), ...requestedDeferredProps()]);
    const only = wanted.filter((prop) => requested.has(prop));

    // Nothing on the page is live: the read is over at once, after the caller has taken the generation it marked.
    if (only.length === 0) {
        queueMicrotask(() => ended("applied", []));

        return;
    }

    let end: PageReadEnd = "cancelled";
    let untrack: (() => void) | undefined;
    const finish = (how: PageReadEnd) => {
        untrack?.();
        ended(how, only);
    };
    const failed = () => {
        end = "failed";
        only.forEach((name) => staleProps.add(name));
        traceLive("read failed");
    };

    router.reload({
        only,
        headers: { [OWN_READ]: "1" },
        async: true,
        preserveUrl: true,
        preserveErrors: true,
        onCancelToken: (token) => (untrack = trackProtectedRead(token)),
        onStart: () => traceLive("read started"),
        onSuccess: () => {
            end = "applied";
            staleProps.clear();
            traceLive("read applied");
        },
        onHttpException: (response) => {
            failed();
            replyRefusedRead(response.status);

            return false;
        },
        onNetworkError: () => {
            failed();

            return false;
        },
        onFinish: () => finish(end),
        onCancel: () => finish("cancelled"),
    });
}

let freshnessTimer: LivePageFreshness | undefined;
let deferredAfterReconnect = false;

const reads = new PageReadScheduler(
    readPage,
    (only) => only.forEach((name) => staleProps.add(name)),
    (only) => freshnessTimer?.applied(only),
);

function queuePageRead(props: string[]): void {
    const deferred = deferredAfterReconnect ? requestedDeferredProps() : [];
    deferredAfterReconnect = false;
    const wanted = [...props, ...deferred];

    if (wanted.length > 0) {
        reads.queueDirty(wanted);
    }
}

/**
 * A reload the Inertia live client started: a GET partial reload that names only live props of the page, some of
 * which the page holds, and is no loader call and no first load of deferred props. A read of props the page does not
 * hold yet, such as a window asking for its own prop when it opens, is never one: the page read reads only held props.
 */
function isLiveVisit(visit: PendingVisit): boolean {
    const page = usePage();
    const live = new Set(Object.keys(page.liveProps ?? {}));
    // Inertia sets the flag on the visit it sends for deferred props, though its PendingVisit type does not name it.
    const loadsDeferredProps = "deferredProps" in visit && visit.deferredProps === true;

    // A signal reads the page's own address again; a reload that changes the address, such as choosing a chat, is not one.
    return (
        visit.method === "get" &&
        visit.url.search === window.location.search &&
        visit.only.length > 0 &&
        !(LOADER_HEADER in visit.headers) &&
        !loadsDeferredProps &&
        visit.only.every((prop) => live.has(prop)) &&
        visit.only.some((prop) => page.props[prop] !== undefined)
    );
}

/**
 * Whether the prop was part of a page read that failed and has not been read since, whatever it last held.
 */
export function isPropStale(name: string): boolean {
    return staleProps.has(name);
}

/**
 * Whether any prop on screen waits for a read that failed, so the page shows its one notice.
 */
export function hasStaleProps(): boolean {
    return staleProps.size > 0;
}

/**
 * Where the page's reads stand, for a host that shows Retry, and the dirty generation the last applied read covered.
 */
export const pageReadStatus = readonly(reads.status);

export const appliedReadGeneration = readonly(reads.appliedGeneration);

/**
 * Marks the page's live props to be read again and answers the generation marked.
 */
export function markDirty(): number {
    return reads.markDirty(requestedLiveProps());
}

/**
 * Marks every prop the page shows to be read again, its deferred ones with its live ones, as protected views were
 * cleared and show nothing until a read in the new generation answers them; answers the generation marked.
 */
export function markShownPropsDirty(): number {
    return reads.markDirty([...requestedLiveProps(), ...requestedDeferredProps()]);
}

/** Restores cleared deferred views with Inertia's reconnect read, or alone when the page holds no live props. */
export function restoreDeferredAfterReconnect(): void {
    deferredAfterReconnect = true;

    if (requestedLiveProps().length === 0) {
        queuePageRead([]);
    }
}

/**
 * Reads the stale props again now, after a failed read.
 */
export function retryPageRead(): void {
    reads.retry([...staleProps, ...requestedLiveProps()]);
}

/**
 * Called by the shell when the user signs out or changes: nothing waits any more.
 */
export function forgetPageChanges(): void {
    deferredAfterReconnect = false;
    reads.forget();
    staleProps.clear();
}

/**
 * Takes over every reload the live client starts while the shell is mounted: the live visit is cancelled and its
 * props are read as this tab's own read. A new page reads what a cancelled read left, and the window regaining focus
 * marks the live props dirty.
 */
export function useLiveVisits(): void {
    const page = usePage();
    const freshness = new LivePageFreshness(queuePageRead);
    const markFocused = () => {
        const props = requestedLiveProps();

        if (props.length > 0) {
            reads.wakeOnSignal();
            queuePageRead(props);
        }
    };
    const visibilityChanged = () => {
        if (document.hidden) {
            freshness.hide();

            return;
        }

        freshness.show();
    };
    const off: Array<() => void> = [];

    watch([() => page.component, () => page.url], () => freshness.enter(requestedLiveProps()), { flush: "sync" });
    watch(requestedLiveProps, (props) => freshness.hold(props), { flush: "sync" });

    onMounted(() => {
        freshnessTimer = freshness;
        freshness.enter(requestedLiveProps());

        if (!document.hidden) {
            freshness.start();
        }

        off.push(
            router.on("before", (event) => {
                const visit = event.detail.visit;

                if (visit.headers[OWN_READ] !== undefined || !isLiveVisit(visit)) {
                    return;
                }

                traceLive("signal received");
                reads.wakeOnSignal();
                queuePageRead(visit.only);

                return false;
            }),
        );
        off.push(router.on("live", (event) => freshness.notice(event.detail.props)));
        off.push(router.on("navigate", () => reads.pageArrived()));
        window.addEventListener("focus", markFocused);
        document.addEventListener("visibilitychange", visibilityChanged);
    });
    onBeforeUnmount(() => {
        off.forEach((stop) => stop());
        freshness.hide();
        freshnessTimer = undefined;
        window.removeEventListener("focus", markFocused);
        document.removeEventListener("visibilitychange", visibilityChanged);
    });
}

/**
 * A read the server refused: a denial hides and forgets what protected views show, and an expired sign-in goes back to
 * the sign-in page. Any other failure is retried.
 */
function replyRefusedRead(status: number): void {
    if (status === 403) {
        purge();

        return;
    }

    if (status === 401 || status === 419) {
        router.visit(login());
    }
}

/**
 * The start and finish hooks a form adds to its submit, so a change that arrives while it is sent is read after it.
 * A JSON write never uses them and holds no read back.
 */
export function formSendingHooks(): {
    onStart: () => void;
    onFinish: () => void;
} {
    return {
        onStart: () => reads.formStarted(),
        onFinish: () => reads.formFinished(),
    };
}
