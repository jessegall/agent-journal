import { observeWithChildren } from "@shared/observeWithChildren";

/** How far a part is scrolled, as Inertia keeps it in the history for each `scroll-region`, in the order of the page. */
interface Place {
    top: number;
    left: number;
}

/** A part that stays from page to page, such as the menu: a new page must not send it back to its start. */
const STAYS = "[scroll-stays]";

/** What a person does that means they choose the place themselves from now on. */
const TAKES_OVER = ["wheel", "touchstart", "pointerdown", "keydown"] as const;

/**
 * Puts the parts of a page back where they were after it is loaded anew or come back to, also a part whose content comes
 * later. Inertia does so once, just after drawing, which cuts the place off to what there is by then.
 */
export class ScrollKeeper {
    /** The places not reached yet, by the number of the part. */
    private readonly wanted = new Map<number, Place>();

    private readonly stayed = new Map<HTMLElement, Place>();

    /** The parts put back, on which the browser does not move the place along with what changes above it. */
    private readonly unanchored = new Set<HTMLElement>();

    private readonly resizes = new ResizeObserver(() => this.plan());

    private readonly changes = new MutationObserver(() => this.plan());

    private address = "";

    private isDrawn = false;

    private isPlanned = false;

    /**
     * Holds the places of a page loaded anew, and of each page the browser goes back or forward to. Called before
     * Inertia starts, so its listener for a step through the history runs first.
     */
    start(): () => void {
        const stop = new AbortController();
        const options = { capture: true, passive: true, signal: stop.signal };
        const replaceState = window.history.replaceState;

        window.history.replaceState = (data, unused, url) =>
            replaceState.call(window.history, this.keptIn(data, url), unused, url);

        window.addEventListener("popstate", ({ state }) => this.comeBack(state), options);
        document.addEventListener("inertia:beforeUpdate", () => this.noteStaying(), options);
        document.addEventListener("inertia:navigate", () => this.draw(), options);
        document.addEventListener("inertia:success", () => this.putStayingBack(), options);
        TAKES_OVER.forEach((name) => window.addEventListener(name, () => this.handOver(), options));

        if (isLoadedAnew()) this.hold(window.history.state);

        return () => {
            stop.abort();
            this.handOver();
            window.history.replaceState = replaceState;
        };
    }

    private hold(state: unknown): void {
        this.handOver();
        this.address = window.location.href;

        placesIn(state).forEach((place, index) => {
            if (place.top > 0 || place.left > 0) this.wanted.set(index, place);
        });
    }

    private comeBack(state: unknown): void {
        this.noteStaying();
        this.hold(state);
    }

    /** The page is on screen: its parts can be put to their places. */
    private draw(): void {
        this.putStayingBack();

        if (this.wanted.size === 0) return;

        this.isDrawn = true;
        this.changes.observe(document.body, { childList: true, subtree: true });
        this.plan();
    }

    /** Waits for the next frame, so Inertia's own restoring is done and the changes of one moment count once. */
    private plan(): void {
        if (this.isPlanned) return;

        this.isPlanned = true;
        window.requestAnimationFrame(() => this.putBack());
    }

    private putBack(): void {
        this.isPlanned = false;

        if (window.location.href !== this.address) return this.handOver();
        if (!this.isDrawn) return;

        const parts = document.querySelectorAll<HTMLElement>("[scroll-region]");

        for (const [index, place] of this.wanted) {
            const part = parts[index];

            if (part === undefined) continue;

            observeWithChildren(this.resizes, part);
            this.unanchor(part);
            part.scrollTo({ ...place, behavior: "instant" });

            if (standsAt(part, place)) this.wanted.delete(index);
        }

        if (this.wanted.size === 0) this.release();
    }

    /**
     * A place counts from the top of the whole content. The browser would move it along with content that appears or
     * shrinks above it while the page still loads.
     */
    private unanchor(part: HTMLElement): void {
        part.style.overflowAnchor = "none";
        this.unanchored.add(part);
    }

    /** The places are the person's or the next page's from here on. */
    private handOver(): void {
        this.release();
        this.unanchored.forEach((part) => (part.style.overflowAnchor = ""));
        this.unanchored.clear();
    }

    private release(): void {
        this.wanted.clear();
        this.resizes.disconnect();
        this.changes.disconnect();
        this.isDrawn = false;
    }

    /**
     * What is written into the history, with the places not reached yet in it: the short place of a part that still
     * grows must not take the place of the one it is on its way to.
     */
    private keptIn(data: unknown, url?: string | URL | null): unknown {
        const places = placesIn(data);
        const isElsewhere = url && new URL(url, window.location.href).href !== this.address;

        if (this.wanted.size === 0 || places.length === 0 || isElsewhere) return data;

        const kept = [...places];

        this.wanted.forEach((place, index) => (kept[index] = place));

        return { ...(data as object), scrollRegions: kept };
    }

    private noteStaying(): void {
        for (const part of document.querySelectorAll<HTMLElement>(STAYS)) {
            if (!this.stayed.has(part)) this.stayed.set(part, { top: part.scrollTop, left: part.scrollLeft });
        }
    }

    private putStayingBack(): void {
        if (this.stayed.size === 0) return;

        window.requestAnimationFrame(() => {
            this.stayed.forEach((place, part) => part.scrollTo({ ...place, behavior: "instant" }));
            this.stayed.clear();
        });
    }
}

/** Whether the browser drew this document again: a reload, or a step back or forward to it. */
function isLoadedAnew(): boolean {
    const [entry] = window.performance.getEntriesByType("navigation") as PerformanceNavigationTiming[];

    return entry?.type === "reload" || entry?.type === "back_forward";
}

function placesIn(state: unknown): Place[] {
    return (state as { scrollRegions?: Place[] } | null)?.scrollRegions ?? [];
}

/** Whether the part is where it was asked to be, give or take the part of a pixel a screen rounds away. */
function standsAt(part: HTMLElement, place: Place): boolean {
    return Math.abs(part.scrollTop - place.top) < 1 && Math.abs(part.scrollLeft - place.left) < 1;
}

export const scrollKeeper = new ScrollKeeper();
