// @vitest-environment happy-dom
import { afterEach, describe, expect, it } from "vitest";
import { focusedTargetOf, pageMarkOf, pointerTargetOf, splitMark } from "./menuTarget";

/** A right click on the element the selector finds inside the markup. */
function rightClickOn(markup: string, selector: string): MouseEvent {
    document.body.innerHTML = markup;
    const event = new MouseEvent("contextmenu", { bubbles: true, cancelable: true });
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

        expect(pointerTargetOf(event).mark).toBe("record/project:1");
    });

    it("opens the menu of the element a control stands in when the control says so", () => {
        const event = rightClickOn(
            '<div data-context-menu="record/process:1"><button data-parent-menu><i class="in"></i></button></div>',
            ".in",
        );

        expect(pointerTargetOf(event).mark).toBe("record/process:1");
    });

    it.each([
        [
            "an unmarked button inside a row",
            '<div data-context-menu="record/a:1"><button class="x"><i class="in"></i></button></div>',
            ".in",
        ],
        ["a link in a text", '<div data-context-menu="record/a:1"><a href="/b" class="in"><i></i></a></div>', ".in"],
        ["an image outside a record", '<main><img class="in" /></main>', ".in"],
        ["a place with no mark", '<main><p class="in">A word</p></main>', ".in"],
    ])("opens the page's menu on %s", (_name, markup, selector) => {
        expect(pointerTargetOf(rightClickOn(markup, selector)).mark).toBe(pageMarkOf(window.location.pathname));
    });

    it.each([
        ["an input", '<div data-context-menu="record/a:1"><input class="in" /></div>', ".in"],
        ["the script editor", '<div data-native-menu><i class="in"></i></div>', ".in"],
    ])("opens the text menu of %s", (_name, markup, selector) => {
        expect(pointerTargetOf(rightClickOn(markup, selector)).mark).toBe("text/field");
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
