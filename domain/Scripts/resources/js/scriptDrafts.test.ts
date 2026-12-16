// @vitest-environment happy-dom
import { beforeEach, describe, expect, it } from "vitest";
import { dropDrafts, keepDraft, newestDraft, retireDraft } from "./scriptDrafts";

const ANN = { viewer: "ann", authority: "user" };
const BOB = { viewer: "bob", authority: "user" };

describe("scriptDrafts", () => {
    beforeEach(() => {
        localStorage.clear();
        sessionStorage.clear();
    });

    it("gives back the text typed before the tab was closed", () => {
        keepDraft(ANN, "script-1", "ON StopRequested AS hook", "saved");

        expect(newestDraft(ANN, "script-1")?.text).toBe("ON StopRequested AS hook");
        expect(newestDraft(ANN, "script-1")?.base).toBe("saved");
    });

    it("never gives one viewer the text another viewer typed", () => {
        keepDraft(ANN, "new", "ann text", "", "Ann script");

        expect(newestDraft(BOB, "new")).toBeNull();
        expect(newestDraft({ viewer: "ann", authority: "agent" }, "new")).toBeNull();
    });

    it("does not adopt a draft kept without a viewer", () => {
        localStorage.setItem("script-draft:script-1:tab-a", JSON.stringify({ text: "old", base: "saved", at: 1 }));

        expect(newestDraft(ANN, "script-1")).toBeNull();
    });

    it("takes the newest text of two tabs", () => {
        keepDraft(ANN, "script-1", "older", "saved");
        const key = Object.keys(localStorage)[0].replace(/:[^:]+$/, ":tab-b");
        localStorage.setItem(key, JSON.stringify({ text: "newer", base: "saved", at: Date.now() + 10 }));

        expect(newestDraft(ANN, "script-1")?.text).toBe("newer");
    });

    it("forgets the texts of a script once it is saved, for that viewer only", () => {
        keepDraft(ANN, "script-1", "typed", "saved");
        keepDraft(ANN, "script-2", "other", "saved");

        dropDrafts(ANN, "script-1", "typed");

        expect(newestDraft(ANN, "script-1")).toBeNull();
        expect(newestDraft(ANN, "script-2")?.text).toBe("other");
    });

    it("keeps a differently named script that shares the saved source", () => {
        keepDraft(ANN, "new", "same source", "", "Second");

        dropDrafts(ANN, "new", "same source", "First");

        expect(newestDraft(ANN, "new")?.name).toBe("Second");

        dropDrafts(ANN, "new", "same source", "Second");

        expect(newestDraft(ANN, "new")).toBeNull();
    });

    it("keeps another tab's different text when one tab saves", () => {
        keepDraft(ANN, "script-1", "saved now", "saved");
        const key = Object.keys(localStorage)[0].replace(/:[^:]+$/, ":tab-b");
        localStorage.setItem(key, JSON.stringify({ text: "still typing", base: "saved", at: Date.now() + 10 }));

        dropDrafts(ANN, "script-1", "saved now");

        expect(newestDraft(ANN, "script-1")?.text).toBe("still typing");
    });

    it("retires the text this tab kept", () => {
        keepDraft(ANN, "script-1", "typed", "saved");

        retireDraft(ANN, "script-1");

        expect(newestDraft(ANN, "script-1")).toBeNull();
    });

    it("does not fail when the browser denies its storage", () => {
        const denied = () => {
            throw new Error("denied");
        };
        Object.defineProperty(globalThis, "localStorage", {
            configurable: true,
            value: { getItem: denied, setItem: denied, removeItem: denied },
        });

        expect(newestDraft(ANN, "script-1")).toBeNull();
        expect(keepDraft(ANN, "script-1", "x", "y")).toBe(false);
        expect(() => dropDrafts(ANN, "script-1", "x")).not.toThrow();
    });
});
