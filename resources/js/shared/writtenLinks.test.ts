// @vitest-environment happy-dom
import { beforeAll, beforeEach, describe, expect, it, vi } from "vitest";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({ router: { visit: (...visited: unknown[]) => visit(...visited) } }));

const { followWrittenLinks } = await import("./writtenLinks");

/** The stand-in browser follows a link by itself, away from the page of the tests, unless it is told not to. */
const browser = window as unknown as {
    happyDOM: { settings: { navigation: object } };
};

/** Presses a link in a text and gives back whether the browser was kept from following it itself. */
function press(attributes: string, given: MouseEventInit = {}): boolean {
    document.body.innerHTML = `<p><a ${attributes}><b>Read</b></a></p>`;

    let isTaken = false;

    document.addEventListener(
        "click",
        (event) => {
            isTaken = event.defaultPrevented;
            event.preventDefault();
        },
        { once: true },
    );
    document.querySelector("b")!.dispatchEvent(new MouseEvent("click", { bubbles: true, cancelable: true, ...given }));

    return isTaken;
}

describe("followWrittenLinks", () => {
    beforeAll(followWrittenLinks);

    beforeEach(() => {
        visit.mockClear();
        Object.assign(browser.happyDOM.settings.navigation, {
            disableMainFrameNavigation: true,
            disableFallbackToSetURL: true,
        });
    });

    it("opens an address of the journal in place, written in full or as a path", () => {
        expect(press('href="/documents/5"')).toBe(true);
        expect(press(`href="${window.location.origin}/lists/2?x=1"`)).toBe(true);
        expect(visit.mock.calls.map(([url]) => url.pathname + url.search)).toEqual(["/documents/5", "/lists/2?x=1"]);
    });

    it.each([
        ["a press with Cmd", 'href="/documents/5"', { metaKey: true }],
        ["a press with Ctrl", 'href="/documents/5"', { ctrlKey: true }],
        ["the middle button", 'href="/documents/5"', { button: 1 }],
        ["another site", 'href="https://example.com/a"', {}],
        ["a new tab", 'href="/documents/5" target="_blank"', {}],
        ["a download", 'href="/documents/5" download', {}],
        ["a mail address", 'href="mailto:ada@example.com"', {}],
        ["a place on the page", 'href="#part"', {}],
        ["a text being written in", 'href="/documents/5" contenteditable="true"', {}],
    ])("leaves %s to the browser", (_, attributes, given) => {
        press(attributes, given);

        expect(visit).not.toHaveBeenCalled();
    });

    it("lets the browser open what turns out to be no page of the journal", () => {
        const assign = vi.spyOn(window.location, "assign").mockImplementation(() => undefined);

        press('href="/files/3/content"');

        expect(visit.mock.calls[0][1].onHttpException()).toBe(false);
        expect(String(assign.mock.calls[0][0])).toContain("/files/3/content");
        assign.mockRestore();
    });
});
