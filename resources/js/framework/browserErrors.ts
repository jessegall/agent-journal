import type { App } from "vue";
import { recordBrowserProblem } from "@shared/browserProblems";
import { translate } from "@shared/translate";

const SCRIPT_ADDRESS = /\b[a-z][a-z\d+.-]*:\/\/[^\s)]+/i;
const POSITION = /:\d+(?::\d+)?$/;
const SCRIPT_PATH = /\.(?:[cm]?js|tsx?|vue)$/;
const DEV_SOURCE = /\/(?:resources\/js|node_modules\/\.vite\/deps)\//;
const EXTENSION = /\b(?:chrome-extension|moz-extension|safari-web-extension|safari-extension):\/\//i;

function stackOf(error: unknown): string {
    if (typeof error !== "object" || error === null || !("stack" in error)) return "";

    return typeof error.stack === "string" ? error.stack : "";
}

function messageOf(error: unknown): string {
    if (typeof error === "string" || typeof error === "number" || typeof error === "boolean") return String(error);
    if (typeof error !== "object" || error === null || !("message" in error)) return "";

    return typeof error.message === "string" ? error.message : "";
}

function scriptFrames(stack: string): (string | undefined)[] {
    return stack
        .split("\n")
        .map((line) => line.trim())
        .filter((line) => line.startsWith("at ") || line.includes("@"))
        .map((line) => line.match(SCRIPT_ADDRESS)?.[0]);
}

function sourceOf(address: string | undefined, entry: URL, dev: boolean): string | null {
    if (address === undefined) return null;

    const position = address.match(POSITION)?.[0] ?? "";
    const script = address.slice(0, address.length - position.length);
    if (!URL.canParse(script)) return null;

    const url = new URL(script);
    if (url.origin !== entry.origin || !SCRIPT_PATH.test(url.pathname)) return null;

    const scripts = new URL(".", entry);
    const shipped = url.pathname.startsWith(scripts.pathname);
    if (!shipped && !(dev && DEV_SOURCE.test(url.pathname))) return null;

    return url.pathname + position;
}

/**
 * Collects errors from the scripts this tab runs and leaves the browser's regular console output intact.
 */
export function watchBrowserErrors(browser: typeof window, entryAddress: string, dev: boolean) {
    const entry = new URL(entryAddress);
    const write = browser.console.error;

    function record(message: string, stack: string, address: string | undefined): void {
        if (EXTENSION.test(stack)) return;

        const source = sourceOf(address, entry, dev);
        if (source === null) return;

        recordBrowserProblem({
            message: message.trim() || translate("core.frontend.framework.browser_errors.browser_error"),
            source,
        });
    }

    function onError(event: ErrorEvent): void {
        const stack = stackOf(event.error);
        const frames = scriptFrames(stack);
        const location = event.filename ? `${event.filename}:${event.lineno}:${event.colno}` : undefined;
        const address = frames.length > 0 ? frames[0] : location;
        record(event.message, stack, address);
    }

    function recordThrown(error: unknown): void {
        const stack = stackOf(error);
        const frames = scriptFrames(stack);
        record(messageOf(error), stack, frames[0]);
    }

    function onRejection(event: PromiseRejectionEvent): void {
        recordThrown(event.reason);
    }

    function consoleError(...values: unknown[]): void {
        write.apply(browser.console, values);

        const stack = stackOf(new Error());
        const frames = scriptFrames(stack);
        const message = values.map(messageOf).filter(Boolean).join(" ");
        record(message, stack, frames[1]);
    }

    function attachVueErrors(app: App): void {
        const previous = app.config.errorHandler;

        app.config.errorHandler = (error, instance, lifecycleHook) => {
            recordThrown(error);

            if (previous !== undefined) {
                previous(error, instance, lifecycleHook);

                return;
            }

            write.call(browser.console, error);
        };
    }

    function stop(): void {
        browser.removeEventListener("error", onError);
        browser.removeEventListener("unhandledrejection", onRejection);

        if (browser.console.error === consoleError) browser.console.error = write;
    }

    browser.addEventListener("error", onError);
    browser.addEventListener("unhandledrejection", onRejection);
    browser.console.error = consoleError;

    return { attachVueErrors, stop };
}
