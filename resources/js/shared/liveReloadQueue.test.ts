// @vitest-environment happy-dom
import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from "vitest";
import { useRouterMiddleware } from "@/framework/routerMiddleware";

const reload = vi.fn();
const liveProps: Record<string, { throttle: number }> = { accounts: { throttle: 10_000 } };

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ liveProps }),
}));

vi.mock("./automaticRequests", () => ({
    forgetStaleNames: vi.fn(),
    reloadAutomatically: (options: unknown) => reload(options),
}));

const { liveReloads } = await import("./liveReloadQueue");

/** Raises a live update on the page as Inertia does, and gives whether the page may still use its values. */
function isLeftToInertia(props: string[], payload: unknown): boolean {
    return document.dispatchEvent(new CustomEvent("inertia:live", { cancelable: true, detail: { props, payload } }));
}

/** Raises the start or the end of a reload of the props, as Inertia does. */
function tellOfReload(name: "start" | "finish", only: string[]): void {
    document.dispatchEvent(new CustomEvent(`inertia:${name}`, { detail: { visit: { only } } }));
}

describe("liveReloadQueue", () => {
    let time = Date.now();

    beforeAll(() => liveReloads.start());

    beforeEach(() => {
        reload.mockReset();
        vi.useFakeTimers();
        time += 60_000;
        vi.setSystemTime(time);
    });

    afterEach(() => {
        // Nothing waits on in the queue all tests share.
        vi.runAllTimers();
        vi.restoreAllMocks();
        vi.useRealTimers();
    });

    it("reads a burst of updates during a reload once after it returns", () => {
        liveReloads.noteLoading(["entries"]);

        liveReloads.takesOver(["entries"], {});
        liveReloads.takesOver(["entries"], {});

        liveReloads.readWaitingAfter(["entries"]);
        vi.runOnlyPendingTimers();

        expect(reload).toHaveBeenCalledTimes(1);
        expect(reload).toHaveBeenCalledWith({ only: ["entries"] });
    });

    it("reads a prop at most once a second, however soon its reloads return", () => {
        for (let second = 0; second < 5; second += 1) {
            liveReloads.takesOver(["entries"], {});
            vi.advanceTimersByTime(500);
            liveReloads.noteLoading(["entries"]);
            liveReloads.takesOver(["entries"], {});
            liveReloads.readWaitingAfter(["entries"]);
            vi.advanceTimersByTime(500);
        }

        expect(reload.mock.calls.length).toBeLessThanOrEqual(6);
    });

    it("waits as long as a prop asks for between two reads, and reads the others meanwhile", () => {
        const readsOf = (name: string): number => reload.mock.calls.filter(([{ only }]) => only.includes(name)).length;

        reload.mockImplementation(({ only }: { only: string[] }) => {
            liveReloads.noteLoading(only);
            liveReloads.readWaitingAfter(only);
        });

        for (let second = 0; second < 9; second += 1) {
            liveReloads.takesOver(["accounts", "dock"], {});
            vi.advanceTimersByTime(1000);
        }

        expect(readsOf("accounts")).toBe(1);
        expect(readsOf("dock")).toBeGreaterThan(6);

        vi.advanceTimersByTime(2000);

        expect(readsOf("accounts")).toBe(2);
    });

    it("follows the reloads of the router until its middleware is taken off", () => {
        const remove = useRouterMiddleware([liveReloads]);

        tellOfReload("start", ["entries"]);
        liveReloads.takesOver(["entries"], {});
        vi.runOnlyPendingTimers();
        expect(reload).not.toHaveBeenCalled();

        tellOfReload("finish", ["entries"]);
        vi.runOnlyPendingTimers();
        expect(reload).toHaveBeenCalledExactlyOnceWith({ only: ["entries"] });

        remove();
        reload.mockClear();
        tellOfReload("start", ["pins"]);
        liveReloads.takesOver(["pins"], {});
        vi.runOnlyPendingTimers();
        expect(reload).toHaveBeenCalledExactlyOnceWith({ only: ["pins"] });
    });

    it("reads nothing again when no update came during the reload", () => {
        liveReloads.noteLoading(["members"]);
        liveReloads.readWaitingAfter(["members"]);

        expect(reload).not.toHaveBeenCalled();
    });

    it("reads the props of updates that come close together in one reload", () => {
        expect(liveReloads.takesOver(["layout", "agentMessageStates"], {})).toBe(true);
        expect(liveReloads.takesOver(["agentBar", "layout"], {})).toBe(true);
        expect(liveReloads.takesOver(["childStates"], {})).toBe(true);

        vi.advanceTimersByTime(250);

        expect(reload).toHaveBeenCalledTimes(1);
        expect(reload).toHaveBeenCalledWith({ only: ["layout", "agentMessageStates", "agentBar", "childStates"] });
    });

    it("applies Working and the end of the turn from the payload without reading", () => {
        const agentTurn = { isWorking: true, isThinking: false, stop: null };

        expect(liveReloads.takesOver(["agentTurn"], { __inertia: { props: { agentTurn } } })).toBe(false);
        expect(liveReloads.takesOver(["agentTurn"], { __inertia: { props: { agentTurn: null } } })).toBe(false);
        vi.runOnlyPendingTimers();

        expect(reload).not.toHaveBeenCalled();
    });

    it("gives a window over the page the value too, under the name it has there", () => {
        const agentTurn = { isWorking: true, isThinking: false, stop: null };
        const inWindow = "openConversations.c1.agentTurn";
        const payload = { __inertia: { props: { agentTurn } } };

        expect(liveReloads.takesOver([inWindow], payload)).toBe(false);
        expect(payload.__inertia.props).toEqual({ agentTurn, [inWindow]: agentTurn });
    });

    it("lets a gathered prop that is still loading wait for the reload on its way", () => {
        liveReloads.noteLoading(["pins"]);
        liveReloads.takesOver(["pins"], {});
        liveReloads.readGathered();

        expect(reload).not.toHaveBeenCalled();

        liveReloads.readWaitingAfter(["pins"]);
        vi.runOnlyPendingTimers();

        expect(reload).toHaveBeenCalledWith({ only: ["pins"] });
    });

    it("has Inertia use the values an update brings, and reads the props of one without values itself", () => {
        expect(isLeftToInertia(["agentUsage"], { __inertia: { props: { agentUsage: null } } })).toBe(true);
        expect(isLeftToInertia(["agentUsage"], {})).toBe(false);

        vi.runOnlyPendingTimers();

        expect(reload).toHaveBeenCalledExactlyOnceWith({ only: ["agentUsage"] });
    });

    it("catches up on the affected props once when a hidden tab becomes visible", () => {
        const hidden = vi.spyOn(document, "hidden", "get").mockReturnValue(false);

        liveReloads.takesOver(["newestEntries"], {});
        hidden.mockReturnValue(true);
        document.dispatchEvent(new Event("visibilitychange"));
        vi.advanceTimersByTime(250);

        liveReloads.noteLoading(["dock"]);
        liveReloads.takesOver(["dock", "cardBadges"], {});
        liveReloads.takesOver(["cardBadges"], {});
        liveReloads.readWaitingAfter(["dock"]);
        vi.advanceTimersByTime(2000);

        expect(reload).not.toHaveBeenCalled();

        hidden.mockReturnValue(false);
        document.dispatchEvent(new Event("visibilitychange"));
        vi.runOnlyPendingTimers();

        expect(reload).toHaveBeenCalledExactlyOnceWith({ only: ["newestEntries", "dock", "cardBadges"] });
    });

    it("reads nothing a second time that the answer to an action of this tab holds", () => {
        liveReloads.begin("early");
        liveReloads.takesOver(["dock"], { cause: "early" });
        vi.advanceTimersByTime(2000);
        liveReloads.end("early", ["dock"]);

        // The live update of an action may also come after its answer.
        liveReloads.takesOver(["dock"], { cause: "early" });
        vi.runOnlyPendingTimers();

        expect(reload).not.toHaveBeenCalled();
    });

    it("reads what an action changed that its answer did not bring", () => {
        liveReloads.begin("lost");
        liveReloads.takesOver(["dock", "pins"], { cause: "lost" });

        expect(reload).not.toHaveBeenCalled();

        liveReloads.end("lost", ["pins"]);

        expect(reload).toHaveBeenCalledExactlyOnceWith({ only: ["dock"] });
    });

    it("reads what an action changed beside its answer when the update comes last", () => {
        liveReloads.begin("window");
        liveReloads.end("window", ["dock"]);
        liveReloads.takesOver(["dock", "openConversations.c1.newestEntries"], { cause: "window" });
        vi.runOnlyPendingTimers();

        expect(reload).toHaveBeenCalledExactlyOnceWith({ only: ["openConversations.c1.newestEntries"] });
    });

    it("reads what an action of another tab changed", () => {
        liveReloads.takesOver(["dock"], { cause: "elsewhere" });
        vi.runOnlyPendingTimers();

        expect(reload).toHaveBeenCalledExactlyOnceWith({ only: ["dock"] });
    });
});
