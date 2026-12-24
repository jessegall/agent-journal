// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

const reload = vi.fn();

vi.mock("./automaticRequests", () => ({ reloadAutomatically: (options: unknown) => reload(options) }));

const { liveReloads } = await import("./liveReloadQueue");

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

    it("catches up on the affected props once when a hidden tab becomes visible", () => {
        liveReloads.start();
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
});
