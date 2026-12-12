// @vitest-environment happy-dom
import { expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({ router: { reload: vi.fn() } }));

const { surfaceOf } = await import("./useContextMenu");

it("names the item and its record's key", () => {
    const element = document.createElement("div");
    element.dataset.contextMenu = "p1";
    const event = new Event("contextmenu");
    element.addEventListener("contextmenu", () => expect(surfaceOf(event)).toEqual({ key: "p1", element }));
    element.dispatchEvent(event);
});

it("leaves the browser's menu in text being edited", () => {
    const element = document.createElement("div");
    element.dataset.contextMenu = "p1";
    const input = document.createElement("input");
    element.append(input);
    input.addEventListener("contextmenu", (event) => expect(surfaceOf(event)).toBeNull());
    input.dispatchEvent(new Event("contextmenu", { bubbles: true }));
});
