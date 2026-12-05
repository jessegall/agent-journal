import type { PendingVisit } from "@inertiajs/core";
import { router } from "@inertiajs/vue3";
import { LOADER_HEADER } from "@/framework/loaders";

/**
 * How close together requests must start to count as one burst, and how many requests make one.
 */
const BURST_WINDOW_MILLISECONDS = 250;
const BURST_SIZE = 3;

/**
 * Requests to the journal that started in one burst, which one action should never cause.
 */
export class RequestBurst extends Error {
    constructor(readonly requests: string[]) {
        super(`${requests.length} requests started within ${BURST_WINDOW_MILLISECONDS} ms: ${requests.join("; ")}`);
        this.name = "RequestBurst";
    }
}

/**
 * The starts of the requests in the current window, reported once when they make a burst.
 */
export class RequestBursts {
    private starts: Array<{ at: number; request: string }> = [];

    constructor(private readonly report: (burst: RequestBurst) => void) {}

    /**
     * Records a request about to start, and answers whether it makes a burst, so it is stopped before it is sent.
     */
    isBurst(request: string, at: number): boolean {
        this.starts = this.starts.filter((start) => at - start.at < BURST_WINDOW_MILLISECONDS);
        this.starts.push({ at, request });

        if (this.starts.length === BURST_SIZE) {
            this.report(new RequestBurst(this.starts.map((start) => start.request)));
        }

        return this.starts.length >= BURST_SIZE;
    }
}

/**
 * In development, stops each Inertia request that makes a burst before it is sent, and throws a RequestBurst in the
 * console naming each request of it.
 */
export function watchRequestBursts(): void {
    const bursts = new RequestBursts(throwInConsole);

    router.on("before", (event) => {
        const visit = event.detail.visit;

        if ("deferredProps" in visit && visit.deferredProps === true) {
            return true;
        }

        return !bursts.isBurst(describe(visit), performance.now());
    });
}

/**
 * Throws after the visit started, so the console shows the error and the visit goes on.
 */
function throwInConsole(burst: RequestBurst): void {
    setTimeout(() => {
        throw burst;
    });
}

function describe(visit: PendingVisit): string {
    const loader = visit.headers[LOADER_HEADER];
    const reads = loader ?? visit.only.join(",");

    return `${visit.method.toUpperCase()} ${visit.url.pathname} ${reads}`.trim();
}
