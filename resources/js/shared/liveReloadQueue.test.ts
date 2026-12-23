// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

const reload = vi.fn();

vi.mock("./automaticRequests", () => ({ reloadAutomatically: (options: unknown) => reload(options) }));

const { noteLoading, queueLiveReloads, readGathered, readWaitingAfter, takesOver } = await import("./liveReloadQueue");

describe("liveReloadQueue", () => {
    let time = Date.now();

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
        noteLoading(["entries"]);

        takesOver(["entries"], {});
        takesOver(["entries"], {});

        readWaitingAfter(["entries"]);

        expect(reload).toHaveBeenCalledTimes(1);
        expect(reload).toHaveBeenCalledWith({ only: ["entries"] });
    });

    it("reads nothing again when no update came during the reload", () => {
        noteLoading(["members"]);
        readWaitingAfter(["members"]);

        expect(reload).not.toHaveBeenCalled();
    });

    it("reads the props of updates that come close together in one reload", () => {
        expect(takesOver(["layout", "agentMessageStates"], {})).toBe(true);
        expect(takesOver(["agentBar", "layout"], {})).toBe(true);
        expect(takesOver(["subagentStates"], {})).toBe(true);

        vi.advanceTimersByTime(250);

        expect(reload).toHaveBeenCalledTimes(1);
        expect(reload).toHaveBeenCalledWith({ only: ["layout", "agentMessageStates", "agentBar", "subagentStates"] });

    });

    it("applies Working and the end of the turn from the payload without reading", () => {
        const stop = { url: "/stop", label: "Stop", isRequested: false };

        expect(takesOver(["agentStop"], { __inertia: { props: { agentStop: stop } } })).toBe(false);
        expect(takesOver(["agentStop"], { __inertia: { props: { agentStop: null } } })).toBe(false);
        vi.runOnlyPendingTimers();

        expect(reload).not.toHaveBeenCalled();
    });

    it("lets a gathered prop that is still loading wait for the reload on its way", () => {
        noteLoading(["pins"]);
        takesOver(["pins"], {});
        readGathered();

        expect(reload).not.toHaveBeenCalled();

        readWaitingAfter(["pins"]);

        expect(reload).toHaveBeenCalledWith({ only: ["pins"] });
    });

    it("catches up on the affected props once when a hidden tab becomes visible", () => {
        queueLiveReloads();
        const hidden = vi.spyOn(document, "hidden", "get").mockReturnValue(false);

        takesOver(["newestEntries"], {});
        hidden.mockReturnValue(true);
        document.dispatchEvent(new Event("visibilitychange"));
        vi.advanceTimersByTime(250);

        noteLoading(["dock"]);
        takesOver(["dock", "cardBadges"], {});
        takesOver(["cardBadges"], {});
        readWaitingAfter(["dock"]);
        vi.advanceTimersByTime(2000);

        expect(reload).not.toHaveBeenCalled();

        hidden.mockReturnValue(false);
        document.dispatchEvent(new Event("visibilitychange"));
        vi.runOnlyPendingTimers();

        expect(reload).toHaveBeenCalledExactlyOnceWith({ only: ["newestEntries", "dock", "cardBadges"] });
    });
});
