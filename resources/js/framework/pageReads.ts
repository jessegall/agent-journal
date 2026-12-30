import type { ActiveVisit, CancelToken, VisitOptions } from "@inertiajs/core";
import { router } from "@inertiajs/vue3";
import { isAutomaticVisit, isBackgroundReload, isPoll, reloadAutomatically } from "@shared/automaticRequests";
import { opensPage } from "@shared/childPage";
import { readsTab } from "@shared/tabProps";
import {
    addressOfCall,
    shownAddress,
    type NextVisit,
    type RouterCall,
    type RouterMiddleware,
} from "./routerMiddleware";

/**
 * A read of a part of the page shown that is under way.
 */
interface PageRead {
    names: string[];
    token: CancelToken;
    /** Whether it took the place of the same read before it, after which nothing takes its place in turn. */
    hasReplaced: boolean;
}

/**
 * A read that waits for the same one under way.
 */
interface WaitingRead {
    call: RouterCall;
    next: NextVisit;
}

/**
 * Keeps the reads of a page to that page. Opening another page cancels every read of the page left, and holds the ones the
 * journal starts by itself until the other page shows. The same read never runs twice at once: a read the user asks for
 * takes the place of the one under way, and one the journal starts by itself waits for it. Only reads are cancelled; what
 * is being saved always goes on. The page the viewer is on the way to always comes: only another page they open takes its
 * place, never one the journal opens by itself, nor something saved meanwhile. A read that is not sent ends for whoever asked
 * for it, as a clock may wait for that end. What belongs to the browser tab is read on whichever page comes. A visit that
 * is stopped before it leaves, as one that opens a card over the page is, opens no page and holds nothing back.
 */
export class PageReadsMiddleware implements RouterMiddleware {
    private readonly reads = new Map<string, PageRead>();

    /** The reads to send once more when the same one under way is done. */
    private readonly repeats = new Map<string, WaitingRead>();

    /** The props whose read was cancelled or held since the last page showed. */
    private readonly unread = new Set<string>();

    /** For each visit under way that brings the whole page shown, the props read after it left. */
    private readonly overtaking = new Map<symbol, Set<string>>();

    /** The visit that opens another page, while it is under way. */
    private opening: symbol | undefined;

    constructor(private readonly takeStale: () => string[] = () => []) {}

    visit(call: RouterCall, next: NextVisit): void {
        const { method, only, except, reset } = partsOf(call.options);

        if (method !== "get") return this.refresh(call, next);

        if (opensPage({ method, only, except, reset })) return this.open(call, next);

        this.read(call, next);
    }

    /**
     * Gives the props that still have to be read, and forgets them.
     */
    takeUnread(): string[] {
        const names = [...this.unread, ...this.takeStale()];

        this.unread.clear();

        return names;
    }

    private open(call: RouterCall, next: NextVisit): void {
        const { href, options } = call;

        if (this.opening && isAutomaticVisit(options)) return endUnsent(call);
        if (options.async) return next(call);
        if (addressOfCall(call) === shownAddress()) return this.refresh(call, next);

        const earlier = this.opening;
        const opening = Symbol(addressOfCall(call));
        let isStopped = false;

        this.opening = opening;
        this.cancelReads();

        // It listens last, so it hears whether any other listener stopped the visit: Inertia never ends one that was.
        const stopListening = router.on("before", (event) => {
            isStopped = event.defaultPrevented;
        });

        next({
            href,
            options: {
                ...options,
                onSuccess: (page) => {
                    if (this.opening === opening) this.arrive();

                    return options.onSuccess?.(page);
                },
                onFinish: (visit) => {
                    if (this.opening === opening) this.stay();

                    options.onFinish?.(visit);
                },
            },
        });

        stopListening();

        if (!isStopped || this.opening !== opening) return;

        this.opening = earlier;

        if (earlier === undefined) this.stay();
    }

    /**
     * Sends a visit that answers with the page shown, as one that saves does. That answer may hold less than a live
     * update that left later and came back sooner, so what was read in the meantime is read once more after it.
     */
    private refresh(call: RouterCall, next: NextVisit): void {
        const { href, options } = call;
        const refresh = Symbol(addressOfCall(call));
        const address = shownAddress();

        this.overtaking.set(refresh, new Set());

        next({
            href,
            options: {
                ...options,
                // Inertia ends the page that is on its way for any later visit that is not beside it.
                async: options.async || this.opening !== undefined,
                onFinish: (visit) => {
                    const names = [...(this.overtaking.get(refresh) ?? [])];

                    this.overtaking.delete(refresh);
                    options.onFinish?.(visit);

                    const isStillShown = address === shownAddress();

                    const isAnswered = visit.completed && isStillShown;

                    if (isAnswered && names.length > 0) {
                        reloadAutomatically({ only: names });
                    }
                },
            },
        });
    }

    private read(call: RouterCall, next: NextVisit): void {
        const { href, options } = call;
        const { only } = partsOf(options);
        const isAutomatic = isOwnRead(options);
        const isOfPage = !readsTab(only);

        if (isAutomatic && isOfPage && this.opening) {
            only.forEach((name) => this.unread.add(name));

            return endUnsent(call);
        }

        if (isAutomatic && isOfPage) this.overtaking.forEach((names) => only.forEach((name) => names.add(name)));

        const key = keyOf(call);

        const running = this.reads.get(key);

        // One that replaced another always comes back, so asking faster than the answers come still shows something.
        if (running && (isAutomatic || running.hasReplaced)) {
            this.dropRepeat(key);

            return void this.repeats.set(key, { call, next });
        }

        this.cancel(key);

        let read: PageRead | undefined;

        next({
            href,
            options: {
                ...options,
                onCancelToken: (token) => {
                    read = { names: only, token, hasReplaced: running !== undefined };
                    this.reads.set(key, read);
                    options.onCancelToken?.(token);
                },
                onFinish: (visit) => {
                    options.onFinish?.(visit);

                    if (read && this.reads.get(key) === read) this.finish(key);
                },
            },
        });
    }

    private finish(key: string): void {
        const repeat = this.repeats.get(key);

        this.reads.delete(key);
        this.repeats.delete(key);

        if (repeat) this.read(repeat.call, repeat.next);
    }

    private cancelReads(): void {
        [...this.reads].forEach(([key, { names }]) => {
            if (readsTab(names)) return;

            names.forEach((name) => this.unread.add(name));
            this.cancel(key);
        });
    }

    private cancel(key: string): void {
        const read = this.reads.get(key);

        this.reads.delete(key);
        this.dropRepeat(key);
        read?.token.cancel();
    }

    /**
     * Lets go of the read that waits for the one under way.
     */
    private dropRepeat(key: string): void {
        const repeat = this.repeats.get(key);

        this.repeats.delete(key);

        if (repeat) endUnsent(repeat.call);
    }

    /**
     * The other page shows: what it still needs was taken when it came in.
     */
    private arrive(): void {
        this.opening = undefined;
        this.unread.clear();
    }

    /**
     * The other page did not come: the page shown stays, so what was cancelled is read after all.
     */
    private stay(): void {
        this.opening = undefined;

        const names = this.takeUnread();

        if (names.length > 0) reloadAutomatically({ only: names });
    }
}

function partsOf({ method = "get", only = [], except = [], reset = [], headers = {} }: VisitOptions) {
    return { method, only, except, reset, headers };
}

/**
 * Whether the journal started the read by itself, for a live update or on a clock.
 */
function isOwnRead(options: VisitOptions): boolean {
    return isPoll(options) || isBackgroundReload(partsOf(options));
}

/**
 * Tells whoever asked for a read that it ended without being sent.
 */
function endUnsent({ options }: RouterCall): void {
    options.onFinish?.({ ...options, completed: false, cancelled: true, interrupted: false } as ActiveVisit);
}

/**
 * What names a read: the page it reads and the parts it asks for.
 */
function keyOf(call: RouterCall): string {
    const { only, except, reset } = partsOf(call.options);

    return JSON.stringify([addressOfCall(call), ...[only, except, reset].map((names) => [...names].sort())]);
}
