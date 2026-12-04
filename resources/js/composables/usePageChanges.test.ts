// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, reactive } from "vue";

type ReloadOptions = {
    only: string[];
    headers?: Record<string, string>;
    async: boolean;
    onSuccess: () => void;
    onHttpException: (response: { status: number }) => boolean;
    onNetworkError: () => boolean;
    onFinish: () => void;
    onCancel: () => void;
};
type Visit = { method: string; only: string[]; headers: Record<string, string>; url: URL; deferredProps?: boolean };
type BeforeListener = (event: { detail: { visit: Visit } }) => boolean | void;

const reloads: ReloadOptions[] = [];
const ownBeforeAnswers: Array<boolean | void> = [];
const listeners: { before: BeforeListener[]; navigate: Array<() => void> } = { before: [], navigate: [] };
const statusListeners = new Set<(connected: boolean) => void>();
const page = reactive({
    props: { page: { status: "ready" }, navigation: [] } as Record<string, unknown>,
    liveProps: { page: {}, navigation: {}, navigationCounts: {} } as Record<string, unknown>,
    deferredProps: {} as Record<string, string[]>,
});

function fireBefore(visit: Visit): boolean | void {
    return listeners.before.map((listener) => listener({ detail: { visit } })).find((answer) => answer === false);
}

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    router: {
        on: (type: "before" | "navigate", listener: BeforeListener & (() => void)) => {
            listeners[type].push(listener);

            return () => (listeners[type] = listeners[type].filter((known) => known !== listener) as never);
        },
        reload: (options: ReloadOptions) => {
            // The tab's own read goes through the before event too, and must be let through.
            ownBeforeAnswers.push(
                fireBefore({
                    method: "get",
                    only: options.only,
                    headers: options.headers ?? {},
                    url: new URL(window.location.href),
                }),
            );
            reloads.push(options);
        },
        visit: vi.fn(),
    },
}));
vi.mock("@/routes", () => ({ login: () => "/login" }));
vi.mock("@/framework/liveTransport", () => ({
    onLiveStatusChange: (listener: (connected: boolean) => void) => {
        statusListeners.add(listener);

        return () => statusListeners.delete(listener);
    },
}));
vi.mock("./protectedView", () => ({ purge: vi.fn(), trackProtectedRead: () => () => undefined }));
vi.mock("./liveTrace", () => ({ traceLive: vi.fn() }));

async function changes() {
    vi.resetModules();
    const module = await import("./usePageChanges");
    const { router } = await import("@inertiajs/vue3");
    const { purge } = await import("./protectedView");
    const { traceLive } = await import("./liveTrace");
    const shell = mount(
        defineComponent({
            setup: () => {
                module.useLiveVisits();
                return () => h("div");
            },
        }),
    );

    return { ...module, router, purge, traceLive, shell };
}

function liveVisit(only: string[] = ["page"], address = window.location.href): Visit {
    return { method: "get", only, headers: {}, url: new URL(address) };
}

function answer(read: ReloadOptions, how: "applied" | "network" | number): void {
    if (how === "applied") {
        read.onSuccess();
    } else if (how === "network") {
        read.onNetworkError();
    } else {
        read.onHttpException({ status: how });
    }

    read.onFinish();
}

describe("usePageChanges", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        reloads.length = 0;
        ownBeforeAnswers.length = 0;
        listeners.before = [];
        listeners.navigate = [];
        statusListeners.clear();
        vi.clearAllMocks();
    });

    afterEach(() => vi.useRealTimers());

    it("leaves the first subscription alone and reads the held live props once per reconnect", async () => {
        const { shell } = await changes();
        const report = (connected: boolean) => statusListeners.forEach((listener) => listener(connected));

        report(false);
        report(true);
        report(true);
        expect(reloads).toHaveLength(0);

        report(false);
        report(false);
        report(true);
        report(true);
        expect(reloads).toHaveLength(1);
        expect(reloads[0]).toMatchObject({
            only: ["page", "navigation"],
            async: true,
            preserveErrors: true,
            preserveUrl: true,
        });
        expect(ownBeforeAnswers).toEqual([undefined]);
        answer(reloads[0], "applied");

        report(false);
        report(true);
        expect(reloads).toHaveLength(2);
        shell.unmount();
        expect(statusListeners.size).toBe(0);
    });

    it("treats a new viewer's first connection as the first subscription again", async () => {
        const { forgetPageChanges, shell } = await changes();
        const report = (connected: boolean) => statusListeners.forEach((listener) => listener(connected));

        report(true);
        report(false);
        forgetPageChanges();
        report(true);

        expect(reloads).toHaveLength(0);
        shell.unmount();
    });

    it("cancels the live client reload and reads its props as its own async reload, let through", async () => {
        await changes();

        expect(fireBefore(liveVisit(["page", "navigation"]))).toBe(false);

        expect(reloads).toHaveLength(1);
        expect(reloads[0]).toMatchObject({ only: ["page", "navigation"], async: true });
        expect(ownBeforeAnswers).toEqual([undefined]);
    });

    it("never cancels a form, a navigation or a loader call", async () => {
        await changes();

        const here = new URL(window.location.href);
        expect(fireBefore({ method: "post", only: [], headers: {}, url: here })).toBeUndefined();
        expect(fireBefore({ method: "get", only: [], headers: {}, url: here })).toBeUndefined();
        expect(
            fireBefore({
                method: "get",
                only: ["load_chat_rows"],
                headers: { "X-Journal-Loader": "chat.rows" },
                url: here,
            }),
        ).toBeUndefined();
        expect(reloads).toHaveLength(0);
    });

    it("refreshes an activity window without reading Home or the other open window", async () => {
        const chat = "window_chat_conversation";
        const plans = "window_plans_plans";
        page.props[chat] = { status: "ready" };
        page.props[plans] = { status: "ready" };
        page.liveProps[chat] = {};
        page.liveProps[plans] = {};

        try {
            await changes();
            fireBefore(liveVisit([chat]));

            expect(reloads.map((read) => read.only)).toEqual([[chat]]);
            answer(reloads[0], "applied");
        } finally {
            delete page.props[chat];
            delete page.props[plans];
            delete page.liveProps[chat];
            delete page.liveProps[plans];
        }
    });

    it("lets a reload that changes the address through with its data, as choosing a chat does", async () => {
        await changes();

        expect(fireBefore(liveVisit(["page"], `${window.location.origin}/?agent=agent-2`))).toBeUndefined();
        expect(reloads).toHaveLength(0);
    });

    it("lets the first load of deferred live props through, so a page arriving again fills its windows", async () => {
        await changes();

        expect(
            fireBefore({
                method: "get",
                only: ["page"],
                headers: {},
                url: new URL(window.location.href),
                deferredProps: true,
            }),
        ).toBeUndefined();
        expect(reloads).toHaveLength(0);
    });

    it("lets a window ask for a live prop the page does not hold yet, so a page arriving again fills its window", async () => {
        await changes();

        expect(fireBefore(liveVisit(["navigationCounts"]))).toBeUndefined();
        expect(reloads).toHaveLength(0);
    });

    it("takes over a reconnect or tab-shown reload the same way, as an async read", async () => {
        await changes();

        fireBefore(liveVisit(["page", "navigation", "navigationCounts"]));

        expect(reloads[0].async).toBe(true);
        expect(reloads[0].only).toEqual(["page", "navigation"]);
    });

    it("reads after a form is sent when an event arrives during the send", async () => {
        const { formSendingHooks } = await changes();
        const hooks = formSendingHooks();

        hooks.onStart();
        fireBefore(liveVisit());
        expect(reloads).toHaveLength(0);
        hooks.onFinish();

        expect(reloads).toHaveLength(1);
    });

    it("retries a failed read after 1, 2 and 4 seconds, marks its props stale, then waits for Retry", async () => {
        const { isPropStale, pageReadStatus, retryPageRead } = await changes();
        fireBefore(liveVisit());

        answer(reloads[0], "network");
        expect(isPropStale("page")).toBe(true);
        vi.advanceTimersByTime(1000);
        answer(reloads[1], "network");
        vi.advanceTimersByTime(2000);
        answer(reloads[2], "network");
        vi.advanceTimersByTime(4000);
        answer(reloads[3], "network");
        vi.advanceTimersByTime(9000);

        expect(reloads).toHaveLength(4);
        expect(pageReadStatus.value).toBe("failed");
        retryPageRead();
        answer(reloads[4], "applied");
        expect(isPropStale("page")).toBe(false);
    });

    it("reads again by itself after it failed, at a growing pause that stops at one minute", async () => {
        const { pageReadStatus } = await changes();
        fireBefore(liveVisit());

        for (const pause of [1000, 2000, 4000]) {
            answer(reloads[reloads.length - 1], "network");
            vi.advanceTimersByTime(pause);
        }

        answer(reloads[3], "network");
        expect(pageReadStatus.value).toBe("failed");
        vi.advanceTimersByTime(10000);
        expect(reloads).toHaveLength(5);

        answer(reloads[4], "network");
        vi.advanceTimersByTime(19999);
        expect(reloads).toHaveLength(5);
        vi.advanceTimersByTime(1);
        expect(reloads).toHaveLength(6);

        for (const pause of [40000, 60000, 60000]) {
            answer(reloads[reloads.length - 1], "network");
            vi.advanceTimersByTime(pause);
        }

        expect(reloads).toHaveLength(9);
        answer(reloads[8], "applied");
        expect(pageReadStatus.value).toBe("idle");
    });

    it("reads again at once on a live signal after three failures", async () => {
        const { pageReadStatus } = await changes();
        fireBefore(liveVisit());

        for (const pause of [1000, 2000, 4000]) {
            answer(reloads[reloads.length - 1], "network");
            vi.advanceTimersByTime(pause);
        }

        answer(reloads[3], "network");
        expect(pageReadStatus.value).toBe("failed");

        fireBefore(liveVisit());

        expect(reloads).toHaveLength(5);
        answer(reloads[4], "applied");
        expect(pageReadStatus.value).toBe("idle");
    });

    it("counts a read with no answer as failed after its deadline, and the next signal reads", async () => {
        const { isPropStale, pageReadStatus, traceLive } = await changes();
        fireBefore(liveVisit());

        vi.advanceTimersByTime(19999);
        expect(pageReadStatus.value).toBe("reading");
        vi.advanceTimersByTime(1);

        expect(pageReadStatus.value).toBe("retrying");
        expect(isPropStale("page")).toBe(true);
        expect(traceLive).toHaveBeenCalledWith("read timed out");

        fireBefore(liveVisit());
        vi.advanceTimersByTime(1000);
        expect(reloads).toHaveLength(2);
        answer(reloads[1], "applied");
        expect(pageReadStatus.value).toBe("idle");
    });

    it("lets the late answer of a read that timed out change nothing", async () => {
        const { appliedReadGeneration } = await changes();
        fireBefore(liveVisit());
        vi.advanceTimersByTime(20000);

        answer(reloads[0], "applied");

        expect(appliedReadGeneration.value).toBe(0);
    });

    it("follows a read a second signal cancelled with a read that applies", async () => {
        const { appliedReadGeneration, markDirty, traceLive } = await changes();
        fireBefore(liveVisit());

        const marked = markDirty();
        reloads[0].onCancel();

        expect(traceLive).toHaveBeenCalledWith("read cancelled");
        expect(reloads).toHaveLength(2);
        answer(reloads[1], "applied");
        expect(appliedReadGeneration.value).toBe(marked);
    });

    it("leaves a read a navigation cancelled to the page that arrives", async () => {
        const { appliedReadGeneration } = await changes();
        fireBefore(liveVisit());

        reloads[0].onCancel();
        expect(reloads).toHaveLength(1);

        listeners.navigate.forEach((listener) => listener());
        expect(reloads).toHaveLength(2);
        answer(reloads[1], "applied");
        expect(appliedReadGeneration.value).toBe(1);
    });

    it("purges on 403 and goes to the sign-in page on 401 or 419", async () => {
        const { router, purge } = await changes();

        fireBefore(liveVisit());
        answer(reloads[0], 403);
        expect(purge).toHaveBeenCalledOnce();

        vi.advanceTimersByTime(1000);
        answer(reloads[1], 401);
        vi.advanceTimersByTime(2000);
        answer(reloads[2], 419);

        expect(router.visit).toHaveBeenCalledTimes(2);
        expect(router.visit).toHaveBeenCalledWith("/login");
    });

    it("reads the requested live props again when the window regains focus", async () => {
        await changes();

        window.dispatchEvent(new Event("focus"));

        expect(reloads[0].only).toEqual(["page", "navigation"]);
    });

    it("reads the deferred props it shows with its live props once protected views were cleared", async () => {
        const { markShownPropsDirty } = await changes();
        page.deferredProps = { chat: ["section_web_bar_chat_agent"], counts: ["navigationCounts"] };
        page.props.section_web_bar_chat_agent = { agent: "Main agent" };

        markShownPropsDirty();

        expect(reloads[0].only).toEqual(["page", "navigation", "section_web_bar_chat_agent"]);
        page.deferredProps = {};
        delete page.props.section_web_bar_chat_agent;
    });

    it("reads once for a catch-up", async () => {
        const { markDirty } = await changes();

        markDirty();

        expect(reloads).toHaveLength(1);
    });

    it("reaches the generation a write marked once a read covering it applied", async () => {
        const { appliedReadGeneration, markDirty } = await changes();

        const marked = markDirty();
        expect(appliedReadGeneration.value).toBeLessThan(marked);
        answer(reloads[0], "applied");

        expect(appliedReadGeneration.value).toBe(marked);
    });
});
