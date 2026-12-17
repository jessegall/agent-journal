// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from "vitest";
import { shownToasts } from "./toasts";
import { useShellOverlays } from "@/composables/useShellOverlays";
import {
    coreExecutors,
    DuplicateMenuExecutor,
    MenuBinding,
    MenuCapabilityMissing,
    menuCapability,
    MenuExecutorRegistry,
    MenuSubjectChanged,
    MissingMenuExecutor,
    chosenStateOf,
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
        shownToasts.value = [];

        await coreExecutors["copy-text"].execute({ type: "copy-text", text: "first" });

        expect(shownToasts.value).toHaveLength(1);
    });
});

describe("the account menu actions", () => {
    afterEach(() => {
        vi.unstubAllGlobals();
        document.documentElement.classList.remove("dark");
    });

    it("chooses the colour scheme, shows it at once and marks it as the choice made", () => {
        coreExecutors.appearance.execute({ type: "appearance", scheme: "dark" });

        expect(document.documentElement.classList.contains("dark")).toBe(true);
        expect(chosenStateOf({ type: "appearance", scheme: "dark" } as never)).toBe(true);
        expect(chosenStateOf({ type: "appearance", scheme: "light" } as never)).toBe(false);
    });

    it("draws an action that is no choice as none", () => {
        expect(chosenStateOf({ type: "full-screen" })).toBeNull();
        expect(chosenStateOf(null)).toBeNull();
    });

    it("opens the keyboard help", () => {
        coreExecutors["keyboard-help"].execute({ type: "keyboard-help" });

        expect(useShellOverlays().isHelpOpen.value).toBe(true);
    });

    it("turns full screen on, and off while it is on", () => {
        const requestFullscreen = vi.fn(() => Promise.resolve());
        const exitFullscreen = vi.fn(() => Promise.resolve());
        document.documentElement.requestFullscreen = requestFullscreen;
        document.exitFullscreen = exitFullscreen;

        coreExecutors["full-screen"].execute({ type: "full-screen" });
        expect(requestFullscreen).toHaveBeenCalledOnce();

        Object.defineProperty(document, "fullscreenElement", { configurable: true, value: document.body });
        coreExecutors["full-screen"].execute({ type: "full-screen" });
        expect(exitFullscreen).toHaveBeenCalledOnce();

        Object.defineProperty(document, "fullscreenElement", { configurable: true, value: null });
    });
});
