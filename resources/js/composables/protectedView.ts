import { router, usePage } from "@inertiajs/vue3";
import { useAppContext } from "@/framework/appContext";
import { forgetScopedHistory } from "@/shared/scopedHistoryKey";
import type { ActiveVisit, PendingVisit } from "@inertiajs/core";
import { computed, onBeforeUnmount, onMounted, readonly, ref, watchEffect } from "vue";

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
const latestVisit = new Map<string, string>();

/**
 * The generation the page's last replied visit started in.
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
 * Whether a visit asks for the whole page at its address: it names no props, or it goes to another address, such as
 * another tab of the same record, which shows a page of its own.
 */
function requestsWholePage(visit: PendingVisit): boolean {
    return visit.only.length === 0 || pageAddressOf(visit.url.href) !== pageAddressOf(usePage().url);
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
 * Whether a successful visit that asked for the prop, for this user and page in the current generation, replied;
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
    forgetScopedHistory();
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

/**
 * Who a page was replied for: the viewer and the authority it signed in with. A page for anyone else closes the view.
 */
type RepliedScope = { viewerId: string | undefined; viewerType: string };

/**
 * A recovery the shell asked for: the recovery id it sent, the address it visits and who it expects the answer for.
 */
type ExpectedRecovery = { recoveryId: string; href: string; authority: RepliedScope };

/**
 * The header a recovery visit sends its id in; the server echoes it as the recoveryId prop.
 */
export const RECOVERY_HEADER = "X-Journal-Recovery";

const expected = ref<ExpectedRecovery | null>(null);

/**
 * The scope the shell last admitted: the first authorized document, or the answer to a matching recovery. Null while
 * the connection is lost, access was revoked or a recovery waits for its answer.
 */
const acceptedScope = ref<RepliedScope | null>(null);

/**
 * The scope the shell admitted, for a read outside Inertia: a new object only after an authorized installation.
 */
export const acceptedViewScope = readonly(acceptedScope);

/**
 * Who the shell expects pages for: the viewer it last admitted, or the one it switched to. A recovery expects it.
 */
const intendedAuthority = ref<RepliedScope | null>(null);

let cancelRecovery: (() => void) | undefined;

function repliedScopeOf(props: { viewer?: { id?: string; type: string } }): RepliedScope {
    return { viewerId: props.viewer?.id, viewerType: props.viewer?.type ?? "guest" };
}

function isSameScope(first: RepliedScope, second: RepliedScope): boolean {
    return first.viewerId === second.viewerId && first.viewerType === second.viewerType;
}

/**
 * Whether protected content may show: the shell admitted a scope and the page is still replied for it.
 */
export const isProtectedViewOpen = computed(() => {
    const accepted = acceptedScope.value;

    return accepted !== null && isSameScope(accepted, repliedScopeOf(usePage().props));
});

/**
 * The connection was lost: protected content hides at once and writes wait, keeping drafts, until a recovery answers.
 */
export function closeProtectedView(): void {
    acceptedScope.value = null;
    clearProtectedViews();
}

/**
 * Access was revoked, the viewer signed out or switched authority: nothing kept may show again. Reads in flight and
 * prefetches are cancelled, cached pages flushed and the encrypted history cleared.
 */
export function revoke(): void {
    expected.value = null;
    closeProtectedView();
    router.cancelAll({ prefetch: true, async: true, sync: true });
    router.flushAll();
    forgetScopedHistory();
    router.clearHistory();
}

/**
 * Reads the address again in a full authorized visit under a fresh recovery id; the view opens only when the answer
 * carrying that id is installed for the expected viewer at that address.
 */
export function recover(href: string): void {
    cancelRecovery?.();
    router.cancelAll({ prefetch: true });
    router.flushAll();
    const recoveryId = crypto.randomUUID();
    const authority = intendedAuthority.value ?? repliedScopeOf(usePage().props);
    acceptedScope.value = null;
    expected.value = { recoveryId, href, authority };
    router.visit(href, {
        replace: true,
        preserveState: false,
        headers: { [RECOVERY_HEADER]: recoveryId },
        onCancelToken: (token) => {
            cancelRecovery = () => token.cancel();
        },
        onFinish: () => {
            if (expected.value?.recoveryId === recoveryId) cancelRecovery = undefined;
        },
    });
}

/**
 * Opens the view when the installed page answers the expected recovery: its id, its address and its viewer.
 */
export function acceptRecovery(page: { url: string; props: Record<string, unknown> }): void {
    const wanted = expected.value;
    const replied = repliedScopeOf(page.props as { viewer?: { id?: string; type: string } });

    if (wanted === null || page.props.recoveryId !== wanted.recoveryId) return;
    if (pageAddressOf(page.url) !== pageAddressOf(wanted.href) || !isSameScope(replied, wanted.authority)) return;

    acceptedScope.value = replied;
    intendedAuthority.value = replied;
    expected.value = null;
}

/**
 * The shell's gate: it trusts the first authorized document, opens again only on a matching recovery, and a Back
 * while the view is closed asks for a fresh authorization of the restored address.
 */
export function useRecoveryGate(): void {
    const page = usePage();
    const recoverRestored = () => {
        if (acceptedScope.value === null) recover(window.location.href);
    };

    acceptedScope.value = repliedScopeOf(page.props);
    intendedAuthority.value = acceptedScope.value;
    watchEffect(() => acceptRecovery(page));
    onMounted(() => window.addEventListener("popstate", recoverRestored));
    onBeforeUnmount(() => window.removeEventListener("popstate", recoverRestored));
}

/**
 * The shell follows another viewer: what the previous one saw is revoked, and the current address is read again for
 * the new viewer before anything shows.
 */
export function switchViewer(): void {
    revoke();
    intendedAuthority.value = repliedScopeOf(usePage().props);
    recover(window.location.href);
}
