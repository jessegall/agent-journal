// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({ router: { reload: vi.fn() }, usePage: () => ({ props: {} }) }));

const { focusedTargetOf, pointerTargetOf, splitMark } = await import("./useContextMenu");

/** A right click on the element the selector finds inside the markup. */
function rightClickOn(markup: string, selector: string, shiftKey = false): MouseEvent {
    document.body.innerHTML = markup;
    const event = new MouseEvent("contextmenu", { bubbles: true, cancelable: true, shiftKey });
    Object.defineProperty(event, "target", { value: document.querySelector(selector) });

    return event;
}

afterEach(() => {
    document.body.innerHTML = "";
    window.getSelection()?.removeAllRanges();
});

describe("which element opens the menu", () => {
    it("opens the nearest marked element, also a marked row link", () => {
        const event = rightClickOn(
            '<a href="/p/1" data-context-menu="record/project:1"><span class="dot"></span></a>',
            ".dot",
        );

        expect(pointerTargetOf(event)?.mark).toBe("record/project:1");
    });

    it.each([
        [
            "an unmarked button inside a row",
            '<div data-context-menu="record/a:1"><button class="x"><i class="in"></i></button></div>',
            ".in",
        ],
        ["a link in a text", '<div data-context-menu="record/a:1"><a href="/b" class="in"><i></i></a></div>', ".in"],
        ["an input", '<div data-context-menu="record/a:1"><input class="in" /></div>', ".in"],
        ["an image", '<div data-context-menu="record/a:1"><img class="in" /></div>', ".in"],
        [
            "the script editor",
            '<div data-context-menu="record/a:1"><div data-native-menu><i class="in"></i></div></div>',
            ".in",
        ],
        ["text of its own", '<div data-context-menu="record/a:1"><p class="in">A word</p></div>', ".in"],
    ])("leaves the browser's menu on %s", (_name, markup, selector) => {
        expect(pointerTargetOf(rightClickOn(markup, selector))).toBeNull();
    });

    it("leaves the browser's menu with Shift held", () => {
        const event = rightClickOn('<div data-context-menu="record/a:1"><i class="in"></i></div>', ".in", true);

        expect(pointerTargetOf(event)).toBeNull();
    });

    it("opens the focused element's record with the keys, and gives focus back to the focused element", () => {
        document.body.innerHTML = '<a href="/p/1" data-context-menu="record/project:1" class="row">Atlas</a>';
        const row = document.querySelector<HTMLElement>(".row")!;

        expect(focusedTargetOf(row)).toEqual({ mark: "record/project:1", element: row, opener: row });
    });
});

describe("a mark", () => {
    it("names its key before the first slash and its subject after it, decoded once", () => {
        expect(splitMark("record/document%3A42%2F1")).toEqual({ key: "record", subject: "document:42/1" });
    });
});
