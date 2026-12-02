import { describe, expect, it } from "vitest";
import { flashedNoticeToast } from "./flashedNotice";

describe("flashedNoticeToast", () => {
    it("makes one success toast of a flashed notice that links nowhere else, and none without one", () => {
        const [toast] = flashedNoticeToast({ notice: "Settings saved" });

        expect(toast).toMatchObject({ type: "success", title: "Settings saved", href: null });
        expect(flashedNoticeToast({ stopRequestId: "r-1" })).toEqual([]);
    });
});
