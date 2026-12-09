// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from "vitest";
import { mount } from "@vue/test-utils";
import { defineComponent, nextTick, reactive } from "vue";

const listeners = new Map<string, Array<(event: CustomEvent) => void>>();
const page = reactive({
    url: "/home",
    props: {
        viewer: { type: "owner", id: "user-1", canShare: true } as { type: string; id?: string; canShare: boolean },
        recoveryId: undefined as string | undefined,
    },
});
const router = {
    cancelAll: vi.fn(),
    flushAll: vi.fn(),
    clearHistory: vi.fn(),
    visit: vi.fn(),
};

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    router: {
        cancelAll: (...values: unknown[]) => router.cancelAll(...values),
        flushAll: () => router.flushAll(),
        clearHistory: () => router.clearHistory(),
        visit: (...values: unknown[]) => router.visit(...values),
        on: (name: string, listener: (event: CustomEvent) => void) => {
            listeners.set(name, [...(listeners.get(name) ?? []), listener]);

            return () => undefined;
        },
    },
}));

const {
    RECOVERY_HEADER,
    clearProtectedViews,
    closeProtectedView,
    isProtectedViewOpen,
    isRevealed,
    onPurge,
    purge,
    recover,
    revoke,
    trackProtectedRead,
    useRecoveryGate,
} = await import("./protectedView");

let visitCount = 0;

function fire(name: string, visit: object): void {
    listeners.get(name)?.forEach((listener) => listener(new CustomEvent(name, { detail: { visit } })));
}

/**
 * Runs one visit that asked for these props and ended as given, at the page shown unless it names another address.
 */
function visit(
    only: string[],
    ending: { completed: boolean; cancelled?: boolean } = { completed: true },
    address: string = page.url,
): void {
    const id = `visit-${++visitCount}`;
    const url = new URL(address, "http://journal.local");
    fire("before", { id, only, url });
    fire("start", { id, only, url });
    fire("finish", {
        id,
        only,
        url,
        completed: ending.completed,
        cancelled: ending.cancelled ?? false,
        interrupted: false,
    });
}

describe("protected views", () => {
    beforeEach(() => {
        purge();
        page.url = "/home";
        page.props.viewer = { type: "owner", id: "user-1", canShare: true };
    });

    it("cancels a protected read still in flight when a newer visit starts, so its late answer is never installed", () => {
        const older = { cancel: vi.fn() };
        trackProtectedRead(older);

        fire("before", { id: "newer", only: ["page"] });

        expect(older.cancel).toHaveBeenCalledOnce();
    });

    it("reveals only the props a successful visit asked for, so a counts-only reload leaves a dialog hidden", () => {
        visit(["navigationCounts"]);

        expect(isRevealed("navigationCounts")).toBe(true);
        expect(isRevealed("inspector")).toBe(false);
    });

    it("reveals every prop of the page a visit to another tab of the same record opens", () => {
        visit([]);
        page.url = "/agents/2";

        visit(["tab", "tabComponent", "sessionItems"], { completed: true }, "/agents/2/sessions");

        expect(isRevealed("agent")).toBe(true);
    });

    it("hides protected props after a reconnect until a read that includes them succeeds", () => {
        visit(["page", "inspector"]);
        clearProtectedViews();

        expect(isRevealed("page")).toBe(false);
        visit(["navigationCounts"]);
        expect(isRevealed("page")).toBe(false);
        visit(["page"], { completed: false, cancelled: true });
        expect(isRevealed("page")).toBe(false);
        visit(["page"]);
        expect(isRevealed("page")).toBe(true);
        expect(isRevealed("inspector")).toBe(false);
    });

    it("reveals nothing for another user", () => {
        visit(["page"]);

        page.props.viewer = { type: "owner", id: "user-2", canShare: true };

        expect(isRevealed("page")).toBe(false);
    });

    it("clears what was revealed on a denial and calls every cleanup", () => {
        const cleanup = vi.fn();
        const stop = onPurge(cleanup);
        visit([]);
        expect(isRevealed("page")).toBe(true);

        purge();

        expect(isRevealed("page")).toBe(false);
        expect(cleanup).toHaveBeenCalledOnce();
        stop();
    });
});

/**
 * Mounts a shell that holds the recovery gate, as the layouts do.
 */
function mountGate(): ReturnType<typeof mount> {
    return mount(
        defineComponent({
            setup() {
                useRecoveryGate();

                return () => null;
            },
        }),
    );
}

/**
 * The recoveryId and options of the last recovery visit.
 */
function lastRecovery(): { href: string; recoveryId: string; options: Record<string, unknown> } {
    const [href, options] = router.visit.mock.calls.at(-1) as [string, { headers: Record<string, string> }];

    return { href, recoveryId: options.headers[RECOVERY_HEADER], options };
}

describe("the recovery gate", () => {
    beforeEach(() => {
        vi.clearAllMocks();
        page.url = "/home";
        page.props.viewer = { type: "owner", id: "user-1", canShare: true };
        page.props.recoveryId = undefined;
    });

    it("trusts the first authorized document and hides at once when the connection is lost", () => {
        const shell = mountGate();
        expect(isProtectedViewOpen.value).toBe(true);

        closeProtectedView();

        expect(isProtectedViewOpen.value).toBe(false);
        shell.unmount();
    });

    it("shows again only when the answer carrying its own recoveryId is installed at its address", async () => {
        const shell = mountGate();
        closeProtectedView();
        recover("/home");
        const { href, recoveryId, options } = lastRecovery();
        expect(href).toBe("/home");
        expect(options).toMatchObject({ replace: true, preserveState: false });

        page.props.recoveryId = "an-old-recoveryId";
        await nextTick();
        expect(isProtectedViewOpen.value).toBe(false);

        page.url = "/elsewhere";
        page.props.recoveryId = recoveryId;
        await nextTick();
        expect(isProtectedViewOpen.value).toBe(false);

        page.url = "/home";
        await nextTick();
        expect(isProtectedViewOpen.value).toBe(true);
        shell.unmount();
    });

    it("keeps the view closed when the recoveryId comes back for another viewer", async () => {
        const shell = mountGate();
        closeProtectedView();
        recover("/home");
        page.props.viewer = { type: "owner", id: "user-2", canShare: true };
        page.props.recoveryId = lastRecovery().recoveryId;
        await nextTick();

        expect(isProtectedViewOpen.value).toBe(false);
        shell.unmount();
    });

    it("hides a page replied for another viewer before it renders", () => {
        const shell = mountGate();

        page.props.viewer = { type: "member", id: "user-3", canShare: false };

        expect(isProtectedViewOpen.value).toBe(false);
        shell.unmount();
    });

    it("cancels prefetches, flushes cached pages and clears the history on a revocation", () => {
        const shell = mountGate();

        revoke();

        expect(router.cancelAll).toHaveBeenCalledWith({ prefetch: true, async: true, sync: true });
        expect(router.flushAll).toHaveBeenCalledOnce();
        expect(router.clearHistory).toHaveBeenCalledOnce();
        expect(isProtectedViewOpen.value).toBe(false);
        shell.unmount();
    });

    it("flushes a prefetched page before the recovery visit, so a clicked link needs a fresh authorization", () => {
        const shell = mountGate();

        recover("/tasks/1");

        expect(router.flushAll).toHaveBeenCalledOnce();
        expect(router.flushAll.mock.invocationCallOrder[0]).toBeLessThan(router.visit.mock.invocationCallOrder[0]);
        shell.unmount();
    });

    it("asks a Back taken while the view is closed for a fresh authorization, and leaves an open view alone", () => {
        const shell = mountGate();
        window.dispatchEvent(new PopStateEvent("popstate"));
        expect(router.visit).not.toHaveBeenCalled();

        closeProtectedView();
        window.dispatchEvent(new PopStateEvent("popstate"));

        expect(lastRecovery().href).toBe(window.location.href);
        expect(isProtectedViewOpen.value).toBe(false);
        shell.unmount();
    });
});
