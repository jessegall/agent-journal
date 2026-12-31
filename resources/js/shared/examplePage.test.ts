// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { HttpRequestConfig, VisitOptions } from "@inertiajs/core";
import type { CreationFormData, PageActionData } from "@/generated/types/core";

const page = vi.hoisted(() => ({ url: "/examples/tasks", props: {} as Record<string, unknown> }));

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
    usePage: () => page,
}));

const { heldInExample, holdLink, isWayOut, notePress, shownHint, wordsOf } = await import("./examplePage");
const { ExampleHoldMiddleware } = await import("@/framework/exampleHold");

const DONE = "/actions/UpdateTaskCommand/example:sold-out?status=completed";

function actionOf(values: Partial<PageActionData>): PageActionData {
    return { label: "Mark done", href: null, dialog: null, method: "get", ...values } as PageActionData;
}

function dialogOf(recordId: string | null): PageActionData["dialog"] {
    return { key: "task", recordId, component: null } as unknown as PageActionData["dialog"];
}

function request(method: string, url: string): HttpRequestConfig {
    return { method, url, headers: {} } as unknown as HttpRequestConfig;
}

function visited(href: string, options: Partial<VisitOptions>): boolean {
    const next = vi.fn();

    new ExampleHoldMiddleware().visit({ href, options: options as VisitOptions }, next);

    return next.mock.calls.length > 0;
}

function pressOn(html: string): Element {
    document.body.innerHTML = html;

    const control = document.body.firstElementChild!;

    control.addEventListener("pointerdown", notePress);
    control.dispatchEvent(new Event("pointerdown", { bubbles: true }));

    return control;
}

beforeEach(() => {
    page.props = { example: { closeHref: "/tasks" } };
    shownHint.value = null;
});

describe("the words of a press in an example", () => {
    it("come from the label of the action itself", () => {
        expect(wordsOf(actionOf({ href: DONE, method: "post" }), null)).toBe("Would mark done");
    });

    it("name the setting and its value", () => {
        expect(wordsOf(actionOf({ label: "High", href: DONE, method: "post" }), null, "Priority")).toBe(
            "Would set Priority to High",
        );
    });

    it("say that a dialog for something new would open, and what one about the record would do", () => {
        const form = { url: DONE } as CreationFormData;

        expect(wordsOf(actionOf({ label: "New task", dialog: dialogOf(null) }), null)).toBe("Would open New task");
        expect(wordsOf(actionOf({ label: "Block", dialog: dialogOf("example:sold-out") }), null)).toBe("Would block");
        expect(wordsOf(actionOf({ dialog: dialogOf(null) }), form)).toBe("Would mark done");
    });
});

describe("what may leave an example", () => {
    it("holds nothing on a page of an extension with a value of its own named example", () => {
        page.props = { example: { name: "Pebble Works", people: 4 } };

        expect(visited("/companies", { method: "post" })).toBe(true);
    });

    it("holds every visit that changes something, but signing out", () => {
        expect(visited(DONE, { method: "post" })).toBe(false);
        expect(visited("/settings/theme", { method: "post" })).toBe(false);
        expect(visited("/tasks/example:sold-out", { method: "get" })).toBe(false);
        expect(visited("/logout", { method: "post" })).toBe(true);
        expect(visited("/plans", { method: "get" })).toBe(true);
        expect(visited("/examples/tasks/sold-out", { method: "get" })).toBe(true);
    });

    it("tells a held visit that it ended, so no control keeps waiting", () => {
        const onFinish = vi.fn();

        visited(DONE, { method: "post", onFinish });

        expect(onFinish).toHaveBeenCalledOnce();
    });

    it("holds every other request that changes something, and names the example on the rest", () => {
        expect(() => heldInExample(request("post", "/presence"))).toThrow();
        expect(heldInExample(request("get", "/examples/tasks")).headers).toHaveProperty("Journal-Example");
    });

    it("asks to close the example only for what a user pressed", () => {
        visited("/settings/theme", { method: "post" });
        expect(shownHint.value).toBeNull();

        pressOn("<button>Dark</button>");
        visited("/settings/theme", { method: "post" });
        expect(shownHint.value?.text).toBe("Close the example first");
    });

    it("leaves every other page alone", () => {
        page.props = {};

        expect(visited(DONE, { method: "post" })).toBe(true);
        expect(heldInExample(request("post", "/presence")).headers).toEqual({});
    });

    it("only opens another page for an action that is a link", () => {
        expect(isWayOut(actionOf({ href: "/examples/tasks/sold-out" }))).toBe(true);
        expect(isWayOut(actionOf({ href: DONE, method: "post" }))).toBe(false);
        expect(isWayOut(actionOf({ dialog: dialogOf(null) }))).toBe(false);
    });
});

describe("a link to a made-up record", () => {
    it("is held, and says what it would do", () => {
        const link = pressOn('<a download href="/records/task/example%3Asold-out/download">Download</a>');
        const click = new MouseEvent("click", { bubbles: true, cancelable: true });

        link.addEventListener("click", holdLink);
        link.dispatchEvent(click);

        expect(click.defaultPrevented).toBe(true);
        expect(shownHint.value?.text).toBe("Would download");
    });

    it("says that a link to a made-up record would open it", () => {
        const link = pressOn('<a href="/chats/example%3Aweb-shop">Web shop</a>');

        link.addEventListener("click", holdLink);
        link.dispatchEvent(new MouseEvent("click", { bubbles: true, cancelable: true }));

        expect(shownHint.value?.text).toBe("Would open Web shop");
    });
});
