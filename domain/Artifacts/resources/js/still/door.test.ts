// @vitest-environment happy-dom
import { readFileSync } from "node:fs";
import { resolve } from "node:path";
import { beforeAll, describe, expect, it, vi } from "vitest";

const source = readFileSync(resolve("domain/Artifacts/resources/play/page.js"), "utf8");
const JOURNAL = "http://localhost:54700";

const said = vi.fn();
let saidAtStart: unknown[][] = [];
let design: Element;

function hear(data: unknown, from: MessageEventSource | null) {
    window.dispatchEvent(new MessageEvent("message", { data, source: from }));
}

describe("The page of the door", () => {
    beforeAll(() => {
        document.body.innerHTML =
            '<button id="stop"></button><p id="unfit" hidden></p><iframe id="screen"></iframe>' +
            `<form id="open" data-journal="${JOURNAL}" data-of="abc"></form>`;
        design = document.querySelector("#screen")!;
        vi.spyOn(window.parent, "postMessage").mockImplementation(said);
        new Function(source)();
        saidAtStart = [...said.mock.calls];
    });

    it("says it opened, to the journal that asked alone", () => {
        expect(saidAtStart).toEqual([["open", JOURNAL]]);
    });

    it("tries the wall with the digest of its own code", () => {
        const probes = [...document.querySelectorAll("iframe[data-probe]")].map((frame) => frame.getAttribute("src"));

        expect(probes).toEqual(["/play/probe/open?of=abc", "/play/probe/walled?of=abc"]);
    });

    it("tells the journal that asked one word, and only when its screen or its own keys say so", () => {
        const screen = document.querySelector<HTMLIFrameElement>("#screen")!.contentWindow;

        hear("closed", window);
        hear("open-something", screen);
        expect(said).not.toHaveBeenCalled();

        hear("closed", screen);
        dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }));
        document.getElementById("stop")!.click();

        expect(said.mock.calls).toEqual([["closed", JOURNAL], ["closed", JOURNAL], ["closed", JOURNAL]]);
    });

    it("passes a link to another artifact on only just after a press inside its own design", () => {
        const screen = {} as MessageEventSource;
        Object.defineProperty(design, "contentWindow", { value: screen });
        const link = "artifact:01arz3ndektsv4rrffq69g5fav";
        said.mockClear();

        vi.stubGlobal("navigator", { userActivation: { isActive: false } });
        hear(link, screen);

        expect(said).not.toHaveBeenCalled();

        vi.stubGlobal("navigator", { userActivation: { isActive: true } });
        hear(link, screen);

        expect(said.mock.calls).toEqual([[link, JOURNAL]]);
        vi.unstubAllGlobals();
    });
});
