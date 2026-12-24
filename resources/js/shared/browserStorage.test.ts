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

    it("forgets what was held in memory too", () => {
        vi.spyOn(Storage.prototype, "setItem").mockImplementation(() => {
            throw new Error("denied");
        });
        keepStored("session", "choice", "d");

        forgetStored("session", "choice");

        expect(readStored("session", "choice")).toBeNull();
    });
});
