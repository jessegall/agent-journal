// @vitest-environment happy-dom
/// <reference types="node" />
import { createApp } from "vue";
import { afterEach, expect, it, vi } from "vitest";
import { browserProblems, clearBrowserProblems } from "@shared/browserProblems";
import { watchBrowserErrors } from "./browserErrors";
import { RequestBurst } from "./requestBursts";

const journalScript = "https://journal.test/build/assets/app.js";

afterEach(() => {
    clearBrowserProblems();
    vi.restoreAllMocks();
});

it("keeps app exceptions and drops extension, other-site and non-script errors", () => {
    const collector = watchBrowserErrors(window, journalScript, false);

    try {
        window.dispatchEvent(
            new ErrorEvent("error", { filename: journalScript, lineno: 8, colno: 2, message: "Failed" }),
        );
        window.dispatchEvent(
            new ErrorEvent("error", { filename: "chrome-extension://example/content.js", message: "Extension" }),
        );
        window.dispatchEvent(new ErrorEvent("error", { filename: "https://other.test/script.js", message: "Other" }));
        window.dispatchEvent(new ErrorEvent("error", { filename: "https://journal.test/agents/7", message: "Inline" }));

        expect(browserProblems.value).toEqual([{ message: "Failed", source: "/build/assets/app.js:8:2" }]);
    } finally {
        collector.stop();
    }
});

it("records Vue errors and Vite rejections, including blocked request bursts", () => {
    const entry = "http://localhost:5173/resources/js/app.ts";
    const write = vi.spyOn(window.console, "error").mockImplementation(() => undefined);
    const collector = watchBrowserErrors(window, entry, true);

    try {
        const app = createApp({});
        collector.attachVueErrors(app);
        const error = new Error("Render");
        error.stack = `Error: Render\n    at render (${entry}:9:4)`;
        app.config.errorHandler?.(error, null, "render");

        const burst = new RequestBurst(["GET /agents/1", "GET /agents/1", "GET /agents/1"]);
        burst.stack =
            "Error: Burst\n    at watch (http://localhost:5173/resources/js/framework/requestBursts.ts:35:12)";
        const rejected = new Event("unhandledrejection");
        Object.defineProperty(rejected, "reason", { value: burst });
        window.dispatchEvent(rejected);

        expect(write).toHaveBeenCalledWith(error);
        expect(browserProblems.value).toEqual([
            { message: burst.message, source: "/resources/js/framework/requestBursts.ts:35:12" },
            { message: "Render", source: "/resources/js/app.ts:9:4" },
        ]);
    } finally {
        collector.stop();
    }
});

it("drops a rejection with an extension frame even when its caller is the app", () => {
    const collector = watchBrowserErrors(window, journalScript, false);

    try {
        const error = new Error("Extension");
        error.stack = `inject@moz-extension://example/content.js:2:4\nrender@${journalScript}:8:2`;
        const rejected = new Event("unhandledrejection");
        Object.defineProperty(rejected, "reason", { value: error });
        window.dispatchEvent(rejected);

        expect(browserProblems.value).toEqual([]);
    } finally {
        collector.stop();
    }
});

it("keeps app console errors and preserves the original console output", () => {
    const write = vi.spyOn(window.console, "error").mockImplementation(() => undefined);
    const collector = watchBrowserErrors(window, journalScript, false);
    const prepare = Error.prepareStackTrace;

    try {
        Error.prepareStackTrace = () =>
            `Error\n    at consoleError (${journalScript}:2:1)\n    at read (${journalScript}:9:4)`;
        window.console.error("Console");
    } finally {
        Error.prepareStackTrace = prepare;
        collector.stop();
    }

    expect(write).toHaveBeenCalledWith("Console");
    expect(browserProblems.value).toEqual([{ message: "Console", source: "/build/assets/app.js:9:4" }]);
});
