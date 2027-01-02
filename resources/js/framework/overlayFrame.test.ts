// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from "vitest";

const disconnect = vi.fn();

vi.mock("@shared/echo", () => ({ journalEcho: () => ({ disconnect }) }));
vi.mock("@inertiajs/vue3", () => ({ router: { on: () => () => {} }, usePage: () => ({}) }));

const { startOverlayFrame } = await import("./overlayFrame");

function place(role: string, isShown: boolean): HTMLElement {
    const placed = document.createElement("div");

    placed.setAttribute("role", role);
    placed.checkVisibility = () => isShown;
    document.body.append(placed);

    return placed;
}

function press(key: string) {
    window.dispatchEvent(new KeyboardEvent("keydown", { key }));
}

describe("The page in the frame", () => {
    afterEach(() => {
        vi.restoreAllMocks();
        disconnect.mockClear();
        document.body.innerHTML = "";
    });

    it("says to close on Escape, unless something on the page takes the key itself", () => {
        window.history.replaceState({}, "", "/artifacts/01mb4bh350xyw7kdtzcyxjmps9");
        const said = vi.spyOn(window.parent, "postMessage").mockImplementation(() => {});
        const stop = startOverlayFrame();

        press("a");
        const dialog = place("dialog", true);
        press("Escape");
        expect(said).not.toHaveBeenCalled();

        dialog.remove();
        place("menu", false);
        press("Escape");
        expect(said).toHaveBeenCalledWith({ overlay: "close" }, window.location.origin);
        stop();
    });

    it("hands a page it may not show to the page around it", () => {
        const said = vi.spyOn(window.parent, "postMessage").mockImplementation(() => {});
        window.history.replaceState({}, "", "/chats/1");

        startOverlayFrame()();

        expect(said).toHaveBeenCalledWith(
            { overlay: "go", href: "/chats/1", isOwnPage: false },
            window.location.origin,
        );
        window.history.replaceState({}, "", "/");
    });

    it("closes its connection as it goes", () => {
        const stop = startOverlayFrame();

        window.dispatchEvent(new Event("pagehide"));

        expect(disconnect).toHaveBeenCalledTimes(1);
        stop();
    });
});
