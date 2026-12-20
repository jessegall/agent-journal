import type { PendingVisit } from "@inertiajs/core";
import type { RouterHandlers, RouterMiddleware } from "./routerMiddleware";

/**
 * How close together the same request must start again to count as a repeat; different requests may start together.
 */
const REPEAT_WINDOW_MILLISECONDS = 100;

/**
 * The same request to the journal started again within the window, which one action should never cause.
 */
export class RequestBurst extends Error {
    constructor(readonly requests: string[]) {
        super(`the same request started again within ${REPEAT_WINDOW_MILLISECONDS} ms: ${requests.join("; ")}`);
        this.name = "RequestBurst";
    }
}

/**
 * The starts of the requests in the current window, each repeat reported once.
 */
export class RequestBurstGuard {
    private starts: Array<{ at: number; request: string }> = [];

    constructor(private readonly report: (burst: RequestBurst) => void) {}

    /**
     * Records a request about to start, and answers whether the same request already started within the window.
     */
    isBurst(request: string, at: number): boolean {
        this.starts = this.starts.filter((start) => at - start.at < REPEAT_WINDOW_MILLISECONDS);
        const repeats = this.starts.filter((start) => start.request === request);
        this.starts.push({ at, request });

        if (repeats.length === 1) {
            this.report(new RequestBurst([request, request]));
        }

        return repeats.length > 0;
    }
}

/**
 * In development, throws a RequestBurst in the console naming each request of a burst; every request still goes on.
 */
export class RequestBurstMiddleware implements RouterMiddleware {
    private readonly bursts = new RequestBurstGuard(throwInConsole);

    handlers(): RouterHandlers {
        return { before: ({ visit }) => this.note(visit) };
    }

    private note(visit: PendingVisit): void {
        const isDeferred = "deferredProps" in visit && visit.deferredProps === true;

        if (!isDeferred) this.bursts.isBurst(describe(visit), performance.now());
    }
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
    const reads = visit.only.join(",");

    return `${visit.method.toUpperCase()} ${visit.url.pathname} ${reads}`.trim();
}
