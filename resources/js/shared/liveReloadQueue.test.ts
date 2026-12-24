// @vitest-environment happy-dom
import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from "vitest";

const reload = vi.fn();

vi.mock("./automaticRequests", () => ({
    forgetStaleNames: vi.fn(),
    reloadAutomatically: (options: unknown) => reload(options),
}));

const { liveReloads } = await import("./liveReloadQueue");

/** Tells the page of a live update as Inertia does, and gives whether the page may still use its values. */
function isLeftToInertia(props: string[], payload: unknown): boolean {
    return document.dispatchEvent(new CustomEvent("inertia:live", { cancelable: true, detail: { props, payload } }));
}

describe("liveReloadQueue", () => {
    let time = Date.now();

    beforeAll(() => liveReloads.start());

    beforeEach(() => {
        reload.mockClear();
        vi.useFakeTimers();
        time += 2000;
        vi.setSystemTime(time);
    });

    afterEach(() => {
        vi.restoreAllMocks();
        vi.useRealTimers();
    });

    it("reads a burst of updates during a reload once after it returns", () => {
        liveReloads.noteLoading(["entries"]);

        liveReloads.takesOver(["entries"], {});
        liveReloads.takesOver(["entries"], {});

        liveReloads.readWaitingAfter(["entries"]);

        expect(reload).toHaveBeenCalledTimes(1);
        expect(reload).toHaveBeenCalledWith({ only: ["entries"] });
    });

    it("reads nothing again when no update came during the reload", () => {
        liveReloads.noteLoading(["members"]);
        liveReloads.readWaitingAfter(["members"]);

        expect(reload).not.toHaveBeenCalled();
    });

    it("reads the props of updates that come close together in one reload", () => {
        expect(liveReloads.takesOver(["layout", "agentMessageStates"], {})).toBe(true);
        expect(liveReloads.takesOver(["agentBar", "layout"], {})).toBe(true);
        expect(liveReloads.takesOver(["subagentStates"], {})).toBe(true);

        vi.advanceTimersByTime(250);

        expect(reload).toHaveBeenCalledTimes(1);
        expect(reload).toHaveBeenCalledWith({ only: ["layout", "agentMessageStates", "agentBar", "subagentStates"] });
    });

    it("applies Working and the end of the turn from the payload without reading", () => {
        const stop = { url: "/stop", label: "Stop", isRequested: false };

        expect(liveReloads.takesOver(["agentStop"], { __inertia: { props: { agentStop: stop } } })).toBe(false);
        expect(liveReloads.takesOver(["agentStop"], { __inertia: { props: { agentStop: null } } })).toBe(false);
        vi.runOnlyPendingTimers();

        expect(reload).not.toHaveBeenCalled();
    });

    it("lets a gathered prop that is still loading wait for the reload on its way", () => {
        liveReloads.noteLoading(["pins"]);
        liveReloads.takesOver(["pins"], {});
        liveReloads.readGathered();

        expect(reload).not.toHaveBeenCalled();

        liveReloads.readWaitingAfter(["pins"]);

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
