import { beforeEach, describe, expect, it, vi } from "vitest";

const reload = vi.fn();

vi.mock("./automaticRequests", () => ({ reloadAutomatically: (options: unknown) => reload(options) }));

const { holdWhileLoading, noteLoading, readWaitingAfter } = await import("./liveReloadQueue");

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
});
