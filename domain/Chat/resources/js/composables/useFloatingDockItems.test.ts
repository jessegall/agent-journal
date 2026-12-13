// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from "vitest";

describe("useFloatingDockItems", () => {
    beforeEach(() => {
        sessionStorage.clear();
        vi.resetModules();
    });

    it("undocks at most six cards for this tab, docks one back and keeps them over a reload", async () => {
        const { useFloatingDockItems } = await import("./useFloatingDockItems");
        const windows = useFloatingDockItems();

        for (const key of ["1", "2", "3", "4", "5", "6", "7"]) windows.undock(key);

        expect(windows.floating.value.map((item) => item.key)).toEqual(["1", "2", "3", "4", "5", "6"]);
        expect(windows.canUndock()).toBe(false);

        windows.dockBack("2");

        expect(windows.isFloating("2")).toBe(false);

        vi.resetModules();

        const reloaded = (await import("./useFloatingDockItems")).useFloatingDockItems();

        expect(reloaded.floating.value.map((item) => item.key)).toEqual(["1", "3", "4", "5", "6"]);
    });

    it("forgets every window when the journal takes the view away, such as on signing out", async () => {
        const { useFloatingDockItems } = await import("./useFloatingDockItems");
        const { purge } = await import("@shared/protectedView");
        const windows = useFloatingDockItems();

        windows.undock("1");
        purge();

        expect(windows.floating.value).toEqual([]);
        expect(sessionStorage.getItem("chat.floating-dock-items")).toBe("[]");
    });

    it("keeps only the windows whose cards are still there", async () => {
        const { useFloatingDockItems } = await import("./useFloatingDockItems");
        const windows = useFloatingDockItems();

        windows.undock("1");
        windows.undock("2");
        windows.keepOnly(["2"]);

        expect(windows.floating.value.map((item) => item.key)).toEqual(["2"]);
    });
});
