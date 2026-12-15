// @vitest-environment happy-dom
import { beforeEach, describe, expect, it } from "vitest";
import { dropDrafts, keepDraft, newestDraft } from "./scriptDrafts";

describe("scriptDrafts", () => {
    beforeEach(() => {
        localStorage.clear();
        sessionStorage.clear();
    });

    it("gives back the text typed before the tab was closed", () => {
        keepDraft("script-1", "ON StopRequested", "saved");

        expect(newestDraft("script-1")?.text).toBe("ON StopRequested");
        expect(newestDraft("script-1")?.base).toBe("saved");
    });

    it("takes the newest text of two tabs", () => {
        localStorage.setItem("script-draft:script-1:tab-a", JSON.stringify({ text: "older", base: "saved", at: 1 }));
        localStorage.setItem("script-draft:script-1:tab-b", JSON.stringify({ text: "newer", base: "saved", at: 2 }));

        expect(newestDraft("script-1")?.text).toBe("newer");
    });

    it("forgets the texts of a script once it is saved", () => {
        keepDraft("script-1", "typed", "saved");
        keepDraft("script-2", "other", "saved");

        dropDrafts("script-1", "typed");

        expect(newestDraft("script-1")).toBeNull();
        expect(newestDraft("script-2")?.text).toBe("other");
    });

    it("keeps another tab's different text when one tab saves", () => {
        localStorage.setItem(
            "script-draft:script-1:tab-a",
            JSON.stringify({ text: "saved now", base: "saved", at: 1 }),
        );
        localStorage.setItem(
            "script-draft:script-1:tab-b",
            JSON.stringify({ text: "still typing", base: "saved", at: 2 }),
        );

        dropDrafts("script-1", "saved now");

        expect(localStorage.getItem("script-draft:script-1:tab-a")).toBeNull();
        expect(newestDraft("script-1")?.text).toBe("still typing");
    });
});
