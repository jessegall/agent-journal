// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from "vitest";

type Listener = (event: { detail: { visit: { id: string; method: string } } }) => void;

const listeners = vi.hoisted(() => new Map<string, Listener[]>());

vi.mock("@inertiajs/vue3", () => ({
    router: {
        on: (name: string, listener: Listener) => listeners.set(name, [...(listeners.get(name) ?? []), listener]),
    },
}));

const { useRouterMiddleware } = await import("./routerMiddleware");
const { CONTROL_ATTRIBUTE, pressedControlRegistry } = await import("./pressedControls");

pressedControlRegistry.watchPresses();
useRouterMiddleware([pressedControlRegistry]);

function emit(name: string, id: string, method = "post"): void {
    listeners.get(name)?.forEach((listener) => listener({ detail: { visit: { id, method } } }));
}

function controlPressedWith(key: string, press: () => void): void {
    const button = document.createElement("button");

    button.setAttribute(CONTROL_ATTRIBUTE, key);
    button.addEventListener("click", press);
    document.body.append(button);
    button.click();
}

afterEach(() => {
    vi.useRealTimers();
    document.body.innerHTML = "";
});

describe("pressed controls", () => {
    it("holds a control busy for the write its press started, until that write finishes", () => {
        controlPressedWith("save", () => emit("start", "v1"));

        expect(pressedControlRegistry.isBusy("save")).toBe(true);

        emit("finish", "v2");

        expect(pressedControlRegistry.isBusy("save")).toBe(true);

        emit("finish", "v1");

        expect(pressedControlRegistry.isBusy("save")).toBe(false);
    });

    it("shows a read only after a moment, so a quick one does not flicker", () => {
        vi.useFakeTimers();
        controlPressedWith("open", () => emit("start", "v3", "get"));

        expect(pressedControlRegistry.isBusy("open")).toBe(false);

        vi.advanceTimersByTime(150);

        expect(pressedControlRegistry.isBusy("open")).toBe(true);

        emit("finish", "v3");

        expect(pressedControlRegistry.isBusy("open")).toBe(false);
    });

    it("leaves a control alone for a request started outside its press", async () => {
        controlPressedWith("idle", () => undefined);
        await new Promise((resolve) => setTimeout(resolve));

        emit("start", "v4");

        expect(pressedControlRegistry.isBusy("idle")).toBe(false);
    });
});
