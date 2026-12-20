// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

type Listener = (event: { detail: { versionChange: boolean } }) => void;

const listeners = vi.hoisted(() => [] as Listener[]);
const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    router: { on: (_name: string, listener: Listener) => listeners.push(listener) },
}));

const { versionReloader } = await import("./versionReloader");
const { useRouterMiddleware } = await import("./routerMiddleware");

versionReloader.watchTyping();
useRouterMiddleware([versionReloader]);

function answerFromNewVersion(): void {
    listeners.forEach((listener) => listener({ detail: { versionChange: true } }));
}

function typeInField(text: string): HTMLInputElement {
    const field = document.createElement("input");
    document.body.append(field);
    field.value = text;
    field.dispatchEvent(new Event("input", { bubbles: true }));

    return field;
}

describe("version reloader", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        vi.spyOn(window.location, "reload").mockImplementation(reload);
    });

    afterEach(() => {
        vi.useRealTimers();
        reload.mockReset();
        document.body.innerHTML = "";
    });

    it("loads the page anew when a background reload is answered by another version", () => {
        answerFromNewVersion();

        expect(reload).toHaveBeenCalledOnce();
    });

    it("leaves a visit to another address to Inertia", () => {
        listeners.forEach((listener) => listener({ detail: { versionChange: false } }));

        expect(reload).not.toHaveBeenCalled();
    });

    it("waits while the page holds typed text, and loads it anew once that is cleared", () => {
        const field = typeInField("Hello");

        answerFromNewVersion();
        answerFromNewVersion();
        vi.advanceTimersByTime(3000);

        expect(reload).not.toHaveBeenCalled();
        expect(versionReloader.isWaiting.value).toBe(true);

        field.value = "";
        vi.advanceTimersByTime(1000);

        expect(reload).toHaveBeenCalledOnce();
        expect(versionReloader.isWaiting.value).toBe(false);
    });
});
