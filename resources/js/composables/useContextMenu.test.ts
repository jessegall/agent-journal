// @vitest-environment happy-dom
import { expect, it } from "vitest";
import { surfaceOf } from "./useContextMenu";

it("returns a menu only for a complete record identity", () => {
    const element = document.createElement("div");
    const event = new Event("contextmenu");
    element.addEventListener("contextmenu", () => {
        expect(surfaceOf(event)).toEqual({
            element,
            target: { key: "agent", type: "agent", id: "agent-1" },
        });
    });

    element.dataset.contextMenu = "agent";
    element.dataset.contextType = "agent";
    element.dataset.contextId = "agent-1";
    element.dispatchEvent(event);
});

it("leaves an incomplete menu surface unopened", () => {
    const element = document.createElement("div");
    element.dataset.contextMenu = "agent";
    element.dataset.contextType = "agent";
    element.addEventListener("contextmenu", (event) => expect(surfaceOf(event)).toBeNull());
    element.dispatchEvent(new Event("contextmenu"));
});
