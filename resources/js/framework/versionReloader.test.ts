// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

type Visit = { url: URL; async: boolean; prefetch: boolean };
type Listener = (event: { detail: { url?: URL; versionChange?: boolean; visit?: Visit } }) => void;

const listeners = vi.hoisted(() => new Map<string, Listener>());
const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    router: { on: (name: string, listener: Listener) => listeners.set(name, listener) },
}));

const { versionReloader } = await import("./versionReloader");
const { useRouterMiddleware } = await import("./routerMiddleware");

versionReloader.watchTyping();
useRouterMiddleware([versionReloader]);

function answerFromNewVersion(url = new URL(window.location.href)): void {
    listeners.get("location")?.({ detail: { url, versionChange: true } });
}

function startVisit(address: string, async: boolean, prefetch = false): URL {
    const url = new URL(address, window.location.href);

    listeners.get("before")?.({ detail: { visit: { url, async, prefetch } } });

    return url;
}

function typeInField(text: string): HTMLInputElement {
    const field = document.createElement("input");
    document.body.append(field);
    field.value = text;
    field.dispatchEvent(new Event("input", { bubbles: true }));

    return field;
}

describe("version reloader", () => {
    beforeEach(() => {
        vi.useFakeTimers({ now: Date.now() + 60_000 });
        vi.spyOn(window.location, "reload").mockImplementation(reload);
    });

    afterEach(() => {
        vi.useRealTimers();
        reload.mockReset();
        document.body.innerHTML = "";
    });

    it("loads the page anew when a background reload is answered by another version", () => {
        answerFromNewVersion();

        expect(reload).toHaveBeenCalledOnce();
    });

    it("leaves a visit to another address to Inertia", () => {
        listeners.get("location")?.({ detail: { url: new URL(window.location.href), versionChange: false } });

        expect(reload).not.toHaveBeenCalled();
    });

    it("leaves the open page alone when a visit to another address finds another version", () => {
        answerFromNewVersion(new URL("/elsewhere", window.location.href));
        vi.advanceTimersByTime(10_000);

        expect(reload).not.toHaveBeenCalled();
    });

    it("loads the open page anew when the search palette's background read finds another version", () => {
        startVisit("?search=checkout&page=2", true);
        answerFromNewVersion(new URL("?page=2&search=checkout", window.location.href));

        expect(reload).toHaveBeenCalledOnce();
    });

    it("leaves a pressed link to Inertia, also one that was prefetched or read in the background before", () => {
        startVisit("/artifacts/1", true);
        startVisit("/artifacts/1", true, true);
        answerFromNewVersion(startVisit("/artifacts/1", false));
        vi.advanceTimersByTime(10_000);

        expect(reload).not.toHaveBeenCalled();
    });

    it("waits while the page holds typed text, and loads it anew once that is cleared", () => {
        const field = typeInField("Hello");

        answerFromNewVersion();
        answerFromNewVersion();
        vi.advanceTimersByTime(3000);

        expect(reload).not.toHaveBeenCalled();
        expect(versionReloader.unsaved.value).toBe("Unsaved text");

        field.value = "";
        vi.advanceTimersByTime(3000);

        expect(reload).toHaveBeenCalledOnce();
        expect(versionReloader.unsaved.value).toBeNull();
    });

    it("leaves whoever types a message in peace, and loads the page anew while its words are kept", () => {
        const field = typeInField("Hello");
        field.setAttribute("data-draft-kept", "");

        answerFromNewVersion();
        vi.advanceTimersByTime(4000);

        expect(reload).not.toHaveBeenCalled();
        expect(versionReloader.unsaved.value).toBeNull();

        vi.advanceTimersByTime(2000);

        expect(reload).toHaveBeenCalledOnce();
    });

    it("waits for what a reload would lose, such as a file that was not sent", () => {
        const box = document.createElement("form");
        box.setAttribute("data-unsaved", "Unsaved file");
        document.body.append(box);

        answerFromNewVersion();
        vi.advanceTimersByTime(20_000);

        expect(reload).not.toHaveBeenCalled();
        expect(versionReloader.unsaved.value).toBe("Unsaved file");

        box.remove();
        vi.advanceTimersByTime(1000);

        expect(reload).toHaveBeenCalledOnce();
    });

    it("says what is unsaved in the words of what is around the field", () => {
        const comment = document.createElement("form");
        const field = typeInField("I like it");

        comment.dataset.unsavedName = "Unsaved comment";
        document.body.append(comment);
        comment.append(field);

        answerFromNewVersion();

        expect(versionReloader.unsaved.value).toBe("Unsaved comment");

        field.value = "";
        vi.advanceTimersByTime(20_000);
    });

    it("never waits for the words of a search or a filter", () => {
        const search = document.createElement("div");

        search.dataset.searchField = "";
        document.body.append(search);
        search.append(typeInField("invoices"));

        answerFromNewVersion();
        vi.advanceTimersByTime(6000);

        expect(reload).toHaveBeenCalledOnce();
        expect(versionReloader.unsaved.value).toBeNull();
    });

    it("waits without a word while files are being sent", () => {
        const sending = document.createElement("span");

        sending.dataset.onItsWay = "";
        document.body.append(sending);

        answerFromNewVersion();
        vi.advanceTimersByTime(20_000);

        expect(reload).not.toHaveBeenCalled();
        expect(versionReloader.unsaved.value).toBeNull();

        sending.remove();
        vi.advanceTimersByTime(1000);

        expect(reload).toHaveBeenCalledOnce();
    });
});
