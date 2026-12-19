// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from "vitest";
import { draftFor, dropDrafts, keepDraft, retireDraft } from "./scriptDrafts";

const ANN = { viewer: "ann", authority: "user" };
const BOB = { viewer: "bob", authority: "user" };

/**
 * The module as a tab of its own loads it, with nothing in the storage of that tab.
 */
async function newTab(): Promise<typeof import("./scriptDrafts")> {
    vi.resetModules();
    sessionStorage.clear();

    return import("./scriptDrafts");
}

/**
 * What the keys of Ann's drafts of the first script start with.
 */
function keyStart(): string {
    keepDraft(ANN, "script-1", "typed", "saved");
    const start = Object.keys(localStorage)[0].replace(/[^:]+$/, "");
    localStorage.clear();

    return start;
}

describe("scriptDrafts", () => {
    beforeEach(() => {
        localStorage.clear();
        sessionStorage.clear();
    });

    it("gives back the text typed before the tab was closed", () => {
        keepDraft(ANN, "script-1", "ON StopRequested AS hook", "saved");

        expect(draftFor(ANN, "script-1")?.text).toBe("ON StopRequested AS hook");
        expect(draftFor(ANN, "script-1")?.base).toBe("saved");
    });

    it("never gives one viewer the text another viewer typed", () => {
        keepDraft(ANN, "new", "ann text", "");

        expect(draftFor(BOB, "new")).toBeNull();
        expect(draftFor({ viewer: "ann", authority: "agent" }, "new")).toBeNull();
    });

    it("does not adopt a draft kept without a viewer", () => {
        localStorage.setItem("script-draft:script-1:tab-a", JSON.stringify({ text: "old", base: "saved", at: 1 }));

        expect(draftFor(ANN, "script-1")).toBeNull();
    });

    it("takes the newest text of the other tabs when nothing was typed in this one", () => {
        const start = keyStart();
        localStorage.setItem(`${start}tab-a`, JSON.stringify({ text: "older", base: "saved", at: 1 }));
        localStorage.setItem(`${start}tab-b`, JSON.stringify({ text: "newer", base: "saved", at: 2 }));

        expect(draftFor(ANN, "script-1")?.text).toBe("newer");
    });

    it("gives each of two tabs its own text back, also without randomUUID", async () => {
        vi.stubGlobal("crypto", { getRandomValues: crypto.getRandomValues.bind(crypto) });
        const first = await newTab();

        first.keepDraft(ANN, "script-1", "typed in the first", "saved");

        const second = await newTab();

        second.keepDraft(ANN, "script-1", "typed in the second", "saved");

        expect(first.draftFor(ANN, "script-1")?.text).toBe("typed in the first");
        expect(second.draftFor(ANN, "script-1")?.text).toBe("typed in the second");

        vi.unstubAllGlobals();
    });

    it("forgets the texts of a script once it is saved, for that viewer only", () => {
        keepDraft(ANN, "script-1", "typed", "saved");
        keepDraft(ANN, "script-2", "other", "saved");

        dropDrafts(ANN, "script-1", "typed");

        expect(draftFor(ANN, "script-1")).toBeNull();
        expect(draftFor(ANN, "script-2")?.text).toBe("other");
    });

    it("keeps another tab's different text when one tab saves", () => {
        keepDraft(ANN, "script-1", "saved now", "saved");
        const key = Object.keys(localStorage)[0].replace(/:[^:]+$/, ":tab-b");
        localStorage.setItem(key, JSON.stringify({ text: "still typing", base: "saved", at: Date.now() + 10 }));

        dropDrafts(ANN, "script-1", "saved now");

        expect(draftFor(ANN, "script-1")?.text).toBe("still typing");
    });

    it("retires the text this tab kept", () => {
        keepDraft(ANN, "script-1", "typed", "saved");

        retireDraft(ANN, "script-1");

        expect(draftFor(ANN, "script-1")).toBeNull();
    });

    it("does not fail when the browser denies its storage", () => {
        const denied = () => {
            throw new Error("denied");
        };
        Object.defineProperty(globalThis, "localStorage", {
            configurable: true,
            value: { getItem: denied, setItem: denied, removeItem: denied },
        });

        expect(draftFor(ANN, "script-1")).toBeNull();
        expect(keepDraft(ANN, "script-1", "x", "y")).toBe(false);
        expect(() => dropDrafts(ANN, "script-1", "x")).not.toThrow();
    });
});
