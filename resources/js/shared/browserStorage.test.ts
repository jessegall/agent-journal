// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { forgetStored, keepStored, readStored } from "./browserStorage";

beforeEach(() => {
    vi.spyOn(console, "warn").mockImplementation(() => undefined);
});

afterEach(() => {
    forgetStored("session", "choice");
    vi.restoreAllMocks();
});

describe("the browser's storage", () => {
    it("keeps and reads a text", () => {
        keepStored("session", "choice", "a");

        expect(readStored("session", "choice")).toBe("a");
        expect(window.sessionStorage.getItem("choice")).toBe("a");
    });

    it("keeps the choice in memory when the browser refuses to store", () => {
        vi.spyOn(Storage.prototype, "setItem").mockImplementation(() => {
            throw new Error("denied");
        });

        keepStored("session", "choice", "b");

        expect(readStored("session", "choice")).toBe("b");
    });

    it("still reads when the browser refuses every read", () => {
        vi.spyOn(Storage.prototype, "getItem").mockImplementation(() => {
            throw new Error("denied");
        });
        vi.spyOn(Storage.prototype, "setItem").mockImplementation(() => {
            throw new Error("denied");
        });

        keepStored("session", "choice", "c");

        expect(readStored("session", "choice")).toBe("c");
    });

    it("reads the newer held choice, not the older stored one, until a write works again", () => {
        const kept = new Map([["choice", "older"]]);
        let isFull = true;

        vi.stubGlobal("sessionStorage", {
            getItem: (key: string) => kept.get(key) ?? null,
            setItem: (key: string, value: string) => {
                if (isFull) throw new Error("denied");

                kept.set(key, value);
            },
        });

        keepStored("session", "choice", "newer");

        expect(kept.get("choice")).toBe("older");
        expect(readStored("session", "choice")).toBe("newer");

        isFull = false;
        keepStored("session", "choice", "newest");

        expect(kept.get("choice")).toBe("newest");
        expect(readStored("session", "choice")).toBe("newest");

        vi.unstubAllGlobals();
    });

    it("forgets what was held in memory too", () => {
        vi.spyOn(Storage.prototype, "setItem").mockImplementation(() => {
            throw new Error("denied");
        });
        keepStored("session", "choice", "d");

        forgetStored("session", "choice");

        expect(readStored("session", "choice")).toBeNull();
    });
});
