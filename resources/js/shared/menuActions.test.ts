// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from "vitest";
import { shownToast } from "./toasts";
import {
    coreExecutors,
    DuplicateMenuExecutor,
    MenuBinding,
    MenuCapabilityMissing,
    menuCapability,
    MenuExecutorRegistry,
    MenuSubjectChanged,
    MissingMenuExecutor,
    provideMenuCapability,
    type Execution,
} from "./menuActions";

const NOTHING = { execute: () => undefined };

describe("menu executors", () => {
    it("refuses a second executor for one type", () => {
        const executors = new MenuExecutorRegistry();
        executors.register("page", NOTHING);

        expect(() => executors.register("page", NOTHING)).toThrow(DuplicateMenuExecutor);
    });

    it("refuses an action of a type nobody runs", () => {
        expect(() => new MenuExecutorRegistry().execute({ type: "notes.reply" }, {} as Execution)).toThrow(
            MissingMenuExecutor,
        );
    });
});

describe("a menu binding", () => {
    const composer = menuCapability<{ quote: (text: string) => void }>("composer");

    it("gives what the component lends, and refuses what it does not", () => {
        const adapter = { quote: () => undefined };
        const binding = new MenuBinding({
            key: "notes.entry",
            subject: "m1",
            capabilities: [provideMenuCapability(composer, adapter)],
        });

        expect(binding.require(composer)).toBe(adapter);
        expect(() => new MenuBinding({ key: "notes.entry", subject: "m1" }).require(composer)).toThrow(
            MenuCapabilityMissing,
        );
    });

    it("refuses an action meant for another subject", () => {
        expect(() => new MenuBinding({ key: "notes.entry", subject: "m1" }).requireSubject("m2")).toThrow(
            MenuSubjectChanged,
        );
    });
});

describe("copying from a menu", () => {
    afterEach(() => vi.unstubAllGlobals());

    it("writes the exact text, its indentation and lines kept", async () => {
        const writeText = vi.fn(() => Promise.resolve());
        vi.stubGlobal("navigator", { clipboard: { writeText } });

        await coreExecutors["copy-text"].execute({ type: "copy-text", text: "  first\n\tsecond\n" });

        expect(writeText).toHaveBeenCalledWith("  first\n\tsecond\n");
    });

    it("says so when the browser refuses", async () => {
        vi.stubGlobal("navigator", { clipboard: { writeText: () => Promise.reject(new Error("denied")) } });
        shownToast.value = null;

        await coreExecutors["copy-text"].execute({ type: "copy-text", text: "first" });

        expect(shownToast.value).not.toBeNull();
    });
});

describe("downloading from a menu", () => {
    it("follows the address the server gave as a download, and leaves no link behind", async () => {
        const clicked = vi.spyOn(HTMLAnchorElement.prototype, "click").mockImplementation(function (
            this: HTMLAnchorElement,
        ) {
            expect(this.getAttribute("href")).toBe("/files/f1");
            expect(this.hasAttribute("download")).toBe(true);
        });

        await coreExecutors.download.execute({ type: "download", url: "/files/f1" });

        expect(clicked).toHaveBeenCalledTimes(1);
        expect(document.querySelector("a[download]")).toBeNull();
        clicked.mockRestore();
    });
});
