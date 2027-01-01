// @vitest-environment happy-dom
import { readFileSync } from "node:fs";
import { resolve } from "node:path";
import { beforeAll, describe, expect, it, vi } from "vitest";

const source = readFileSync(resolve("domain/Artifacts/resources/still/play.js"), "utf8");

/** Whether the script stops what the browser would do with the event on a link, which the link itself cannot undo. */
function isStopped(event: MouseEvent): boolean {
    const link = document.body.querySelector("a") as HTMLAnchorElement;
    link.addEventListener(event.type, (seen) => seen.stopPropagation(), { once: true });
    link.dispatchEvent(event);
    return event.defaultPrevented;
}

const event = (type: string, keys: MouseEventInit = {}) =>
    new MouseEvent(type, { bubbles: true, cancelable: true, ...keys });

describe("The playing screen", () => {
    beforeAll(() => {
        document.body.innerHTML =
            '<template data-journal-screen="home"><a href="/else">Out</a><button data-screen="done">Pay</button></template>' +
            '<template data-journal-screen="done">Paid</template>';
        Object.defineProperty(document, "currentScript", { configurable: true, value: { remove: () => {} } });
        new Function(source)();
    });

    it.each(["contextmenu", "auxclick", "dragstart"])("stops %s, so a link is not opened by hand", (type) => {
        expect(isStopped(event(type))).toBe(true);
    });

    it.each(["ctrlKey", "metaKey", "shiftKey", "altKey"])("stops a click with %s held", (key) => {
        expect(isStopped(event("click", { [key]: true }))).toBe(true);
    });

    it("passes up that Escape was pressed, also past a script of the design that stops the key", () => {
        const said = vi.spyOn(window.parent, "postMessage").mockImplementation(() => {});
        addEventListener("keydown", (key) => key.stopImmediatePropagation(), true);

        dispatchEvent(new KeyboardEvent("keydown", { key: "a" }));
        dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }));

        expect(said.mock.calls).toEqual([["closed", "*"]]);
        said.mockRestore();
    });

    it("lets a plain click through", () => {
        expect(isStopped(event("click"))).toBe(false);
    });

    it("follows no link to a place in the screen, which would add an entry to the history", () => {
        const link = document.body.querySelector("a") as HTMLAnchorElement;
        link.setAttribute("href", "#else");

        expect(isStopped(event("click"))).toBe(true);
        link.setAttribute("href", "/else");
    });

    it("adds no entry to the history when a press leads to another screen", () => {
        const entries = vi.spyOn(history, "pushState");

        document.body.querySelector("[data-screen]")!.dispatchEvent(event("click"));

        expect(document.body.textContent).toContain("Paid");
        expect(entries).not.toHaveBeenCalled();
        entries.mockRestore();
    });
});
