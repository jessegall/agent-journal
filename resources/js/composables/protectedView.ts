import { router, usePage } from "@inertiajs/vue3";
import { useAppContext } from "@/framework/appContext";
import { CHILD_PAGE_PROPERTIES } from "@/framework/childPageVisits";
import { LOADER_HEADER } from "@/framework/loaders";
import type { ActiveVisit, PendingVisit } from "@inertiajs/core";
import { HttpCancelledError, interceptors } from "@inertiajs/core";
import { ref } from "vue";

/**
 * The generation of what the browser may show from protected sources. It moves on at once when a grant may have been
 * taken away or the connection was lost, so a view hides what it shows before anything is read again.
 */
export const protectedViewGeneration = ref(0);

/**
 * What one visit asked for: the props it requested (none named means every prop), for which user and page, and the
 * generation it started in.
 */
type VisitScope = {
    props: string[];
    userId: string | undefined;
    url: string;
    generation: number;
    visitId?: string;
};

/**
 * A prop is revealed by the last successful visit that requested it, in the scope it was asked in.
 */
const revealed = ref(new Map<string, VisitScope>());

const EVERY_KEY = "*";

const started = new Map<string, VisitScope>();
const discarded = new Set<string>();
const latestVisit = new Map<string, string>();
export function protectVisitResponses(): void {
    interceptors.onVisitResponse((visit, response) => {
        const scope = started.get(visit.id);
        const beforeUpdate = visit.onBeforeUpdate;
        // A loader call's answer is told apart from every other call's by its own token, so a later call, which asks
        // for the same loaderFailure prop, never makes it stale.
        const isLoaderCall = LOADER_HEADER in visit.headers;
        const refuseStale = () => {
            if (
                scope !== undefined &&
                !scope.props.includes(EVERY_KEY) &&
                (!hasSameScope(scope) || (!isLoaderCall && !isLatest(scope)))
            ) {
                discarded.add(visit.id);
                throw new HttpCancelledError();
            }
        };
        refuseStale();
        visit.onBeforeUpdate = (page) => {
            refuseStale();
            beforeUpdate(page);
        };

        return response;
    });
}

/**
 * The generation the page's last answered visit started in.
 */
const repliedGeneration = ref(0);

/**
 * The cancel tokens of the protected reads still in flight; a newer visit cancels them before its own starts.
 */
const inFlightReads = new Set<{ cancel: () => void }>();

const cleanups = new Set<() => void>();

function currentScope(props: string[]): VisitScope {
    const page = usePage();

    return {
        props,
        userId: useAppContext().viewer.value?.id,
        url: pageAddressOf(page.url),
        generation: protectedViewGeneration.value,
    };
}

/**
 * The page an address shows: its path and query.
 */
function pageAddressOf(url: string): string {
    const address = new URL(url, "http://journal.local");

    return `${address.pathname}${address.search}`;
}

/**
 * Whether a visit asks for the whole page at its address: it names no props, or it is a child page visit, which the
 * server answers with the page whole or with what differs from the same record's page shown.
 */
function requestsWholePage(visit: PendingVisit): boolean {
    return visit.only.length === 0 || visit.only.some(isChildPagePlaceholder);
}

function isChildPagePlaceholder(key: string): boolean {
    return key.startsWith(`${CHILD_PAGE_PROPERTIES}:`);
}

function hasSameScope(scope: VisitScope): boolean {
    const now = currentScope([]);

    return scope.userId === now.userId && scope.url === now.url && scope.generation === now.generation;
}

function isLatest(scope: VisitScope): boolean {
    return scope.visitId === undefined || scope.props.every((key) => latestVisit.get(key) === scope.visitId);
}

router.on("before", () => {
    inFlightReads.forEach((read) => read.cancel());
    inFlightReads.clear();
});
router.on("start", (event: CustomEvent<{ visit: PendingVisit }>) => {
    const visit = event.detail.visit;
    const props = requestsWholePage(visit) ? [EVERY_KEY] : visit.only;
    props.forEach((key) => latestVisit.set(key, visit.id));
    started.set(visit.id, { ...currentScope(props), visitId: visit.id });
});
router.on("finish", (event: CustomEvent<{ visit: ActiveVisit }>) => {
    const visit = event.detail.visit;
    const scope = started.get(visit.id);
    started.delete(visit.id);

    if (
        discarded.delete(visit.id) ||
        scope === undefined ||
        !visit.completed ||
        visit.cancelled ||
        visit.interrupted ||
        !isLatest(scope)
    ) {
        return;
    }

    repliedGeneration.value = scope.generation;

    if (scope.generation !== protectedViewGeneration.value) {
        return;
    }

    const replied = currentScope(scope.props);

    if (scope.userId !== replied.userId) {
        return;
    }

    // A whole page's answer replaces what earlier reads of single props revealed, which belonged to the page before.
    const next = replied.props.includes(EVERY_KEY) ? new Map<string, VisitScope>() : new Map(revealed.value);
    replied.props.forEach((key) => next.set(key, replied));
    revealed.value = next;
});

/**
 * Keeps a protected read's cancel token while it is in flight, so a newer visit or a navigation cancels it before
 * its late answer is installed. The answer takes the token off again.
 */
export function trackProtectedRead(token: { cancel: () => void }): () => void {
    inFlightReads.add(token);

    return () => inFlightReads.delete(token);
}

/**
 * Whether a successful visit that asked for the prop, for this user and page in the current generation, answered;
 * a visit that asked only for something else, such as the counts, reveals nothing of it.
 */
export function isRevealed(keyName: string): boolean {
    revealFirstPage();
    const scope = revealed.value.get(keyName) ?? revealed.value.get(EVERY_KEY);

    return scope !== undefined && hasSameScope(scope);
}

const hasLoadedFirstPage = ref(false);

/**
 * The page the browser loaded first came with every prop for its user, before any visit; it counts as revealed
 * until the generation first moves on.
 */
function revealFirstPage(): void {
    if (hasLoadedFirstPage.value) {
        return;
    }

    hasLoadedFirstPage.value = true;

    if (protectedViewGeneration.value === 0 && revealed.value.size === 0) {
        revealed.value = new Map([[EVERY_KEY, currentScope([EVERY_KEY])]]);
    }
}

/**
 * Moves the generation on, so what views show is hidden until a read started from now on answers.
 */
export function clearProtectedViews(): void {
    protectedViewGeneration.value++;
}

/**
 * Access was refused: what protected views show is hidden and forgotten, and every registered purger (drafts,
 * overlays, recovery data) clears its own part.
 */
export function purge(): void {
    clearProtectedViews();
    revealed.value = new Map();
    latestVisit.clear();
    cleanups.forEach((cleanup) => cleanup());
}

/**
 * Registers what a view clears on a denial; the answer takes it off again.
 */
export function onPurge(cleanup: () => void): () => void {
    cleanups.add(cleanup);

    return () => cleanups.delete(cleanup);
}

/**
 * Whether the page's current answer was asked for in the current generation.
 */
export function isReplyCurrent(): boolean {
    return repliedGeneration.value === protectedViewGeneration.value;
}
