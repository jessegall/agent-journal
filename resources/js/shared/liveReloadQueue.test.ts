import { beforeEach, describe, expect, it, vi } from "vitest";

const reload = vi.fn();

vi.mock("./automaticRequests", () => ({ reloadAutomatically: (options: unknown) => reload(options) }));

const { holdWhileLoading, noteLoading, readGathered, readWaitingAfter, takesOver } = await import("./liveReloadQueue");

describe("liveReloadQueue", () => {
    beforeEach(() => reload.mockClear());

    it("lets a live update reload a prop nothing reads", () => {
        expect(holdWhileLoading(["tasks"])).toBe(true);
    });

    it("reads a burst of updates during a reload once after it returns", () => {
        noteLoading(["entries"]);

        expect(holdWhileLoading(["entries"])).toBe(false);
        expect(holdWhileLoading(["entries"])).toBe(false);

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
        vi.useFakeTimers();

        expect(takesOver(["layout", "agentMessageStates"], {})).toBe(true);
        expect(takesOver(["agentBar", "layout"], {})).toBe(true);
        expect(takesOver(["subagentStates"], {})).toBe(true);

        vi.advanceTimersByTime(250);

        expect(reload).toHaveBeenCalledTimes(1);
        expect(reload).toHaveBeenCalledWith({ only: ["layout", "agentMessageStates", "agentBar", "subagentStates"] });

        vi.useRealTimers();
    });

    it("leaves an update that brings its values to Inertia", () => {
        expect(takesOver(["agentActivity"], { __inertia: { props: { agentActivity: [] } } })).toBe(false);
    });

    it("lets a gathered prop that is still loading wait for the reload on its way", () => {
        noteLoading(["pins"]);
        takesOver(["pins"], {});
        readGathered();

        expect(reload).not.toHaveBeenCalled();

        readWaitingAfter(["pins"]);

        expect(reload).toHaveBeenCalledWith({ only: ["pins"] });
    });
});
