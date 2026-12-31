// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import { nextTick } from "vue";
import type { ChatPinData } from "@generated/types/chat";
import { pageAction } from "@shared/testing/made";
import { hosted } from "@shared/testing/pageActionHost";
import { rememberAsked } from "@shared/askedActions";
import type { PageActionData } from "@generated/types/core";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    useProp: () => ({ value: { value: null } }),
    usePage: () => ({ props: { shell } }),
    router: { visit: (...visited: unknown[]) => visit(...visited), on: () => () => undefined },
}));

// The motion keeps a closed pin in the page for the moment it fades, which happy-dom cannot play.
vi.mock("@formkit/auto-animate/vue", () => ({ vAutoAnimate: {} }));

const { default: ChatPins } = await import("./ChatPins.vue");

let bandWidth = 1200;

function pin(key: string, given: Partial<ChatPinData> = {}): ChatPinData {
    return {
        key,
        text: `Pin ${key}`,
        source: "example.com",
        icon: "pop-out",
        href: `https://example.com/${key}`,
        authorName: "Juniper",
        pinnedAt: "2026-12-11T09:12:00Z",
        close: pageAction({ label: "Close", href: `/close/${key}`, key: `close-${key}` }),
        open: null,
        ...given,
    };
}

function show(pins: ChatPinData[]) {
    return mount(hosted(ChatPins), { attachTo: document.body, props: { pins, chatKey: "chat-1" } });
}

async function shownWith(pins: ChatPinData[]) {
    const view = show(pins);

    await nextTick();

    return view;
}

describe("the pins at the top of a chat", () => {
    beforeEach(() => {
        bandWidth = 1200;
        vi.spyOn(HTMLElement.prototype, "clientWidth", "get").mockImplementation(() => bandWidth);
    });

    afterEach(() => {
        document.body.innerHTML = "";
        vi.restoreAllMocks();
        vi.useRealTimers();
        visit.mockReset();
    });

    it("shows a pin that is asked for at once, before the server made it", async () => {
        const pin = {
            label: "Pin at the top",
            href: "/commands/pin/chat-1",
            method: "post",
            adds: { list: "pins:chat-1", text: "Ship it" },
        } as unknown as PageActionData;
        const { onFinish } = rememberAsked(pin);
        const view = show([]);
        await nextTick();

        expect(view.get("[data-pin-pending]").text()).toBe("Ship it");

        onFinish?.({} as never);
        await nextTick();

        expect(view.find("[data-pin-pending]").exists()).toBe(false);
        view.unmount();
    });

    it("shows what fits, and the rest behind a number that opens the list of all of them", async () => {
        const view = await shownWith(["1", "2", "3", "4", "5"].map((key) => pin(key)));
        const line = view.get("[data-chat-pins]");

        expect(line.findAll("[data-pin]")).toHaveLength(3);
        expect(line.get("[data-pins-number]").text()).toBe("+2");

        await line.get("[data-pins-number]").trigger("click");
        await flushPromises();

        expect(document.querySelectorAll("[data-popover-panel] [data-pin]")).toHaveLength(5);
    });

    it("says New on a pin the viewer did not open, and records the first press on it", async () => {
        const close = pin("1").close as PageActionData;
        const view = await shownWith([pin("1", { open: { ...close, href: "/open/1", key: "open-1" } }), pin("2")]);
        const [fresh, opened] = view.findAll("[data-pin]");

        expect(fresh.get("[data-new-label]").text()).toBe("New");
        expect(fresh.find("svg.text-text-3").exists()).toBe(false);
        expect(fresh.get("[data-pin-link]").attributes("aria-label")).toMatch(/^New\. Pin 1/);
        expect(opened.find("[data-new-label]").exists()).toBe(false);

        await fresh.get("[data-pin-link]").trigger("click");
        await fresh.get("[data-pin-link]").trigger("click");

        expect(visit).toHaveBeenCalledOnce();
        expect(visit.mock.calls[0][0]).toBe("/open/1");
        expect(fresh.get("[data-pin-link]").attributes("aria-label")).toMatch(/^Pin 1/);
        (visit.mock.calls[0][1] as { onFinish: () => void }).onFinish();
    });

    it("says how many pins behind the number are new", async () => {
        const close = pin("5").close as PageActionData;
        const open = { ...close, href: "/open/5", key: "open-5" };
        const view = await shownWith([...["1", "2", "3", "4"].map((key) => pin(key)), pin("5", { open })]);

        expect(view.get("[data-pins-number]").text()).toBe("1 new");
        expect(view.get("[data-pins-number]").attributes("aria-label")).toBe("2 more pinned, 1 new");
    });

    it("shows one on a phone and leaves the number out when all fit", async () => {
        bandWidth = 390;

        expect((await shownWith([pin("1"), pin("2")])).findAll("[data-pin]")).toHaveLength(1);

        bandWidth = 1200;

        expect((await shownWith([pin("3"), pin("4")])).find("[data-pins-number]").exists()).toBe(false);
    });

    it("opens another site in a new tab and a page of the journal in place", async () => {
        const view = await shownWith([pin("1"), pin("2", { href: "/chats/1?message=2" })]);
        const [outside, inside] = view.findAll("[data-pin-link]");

        expect(outside.attributes("target")).toBe("_blank");
        expect(outside.attributes("rel")).toContain("noopener");
        expect(inside.attributes("target")).toBeUndefined();
    });

    it("says and washes only what arrives while the chat is open", async () => {
        const view = await shownWith([pin("1")]);

        expect(view.find("[data-pin-wash]").exists()).toBe(false);

        await view.setProps({ pins: [pin("2"), pin("1")] });
        await nextTick();

        expect(view.findAll("[data-pin-wash]")).toHaveLength(1);
        expect(view.get('[role="status"]').text()).toContain("Pin 2");
    });

    it("takes no press for a moment after a close and gives the focus to the next cross", async () => {
        vi.useFakeTimers();

        const view = await shownWith([pin("1"), pin("2")]);

        await view.findAll("[data-pin-close]")[0].trigger("click");

        expect(visit).toHaveBeenCalledWith("/close/1", expect.objectContaining({ method: "post" }));

        await view.setProps({ pins: [pin("2")] });
        await nextTick();
        await nextTick();

        expect(document.activeElement).toBe(view.get("[data-pin-close]").element);
        expect(view.get("[data-chat-pins]").classes()).toContain("pointer-events-none");

        await vi.advanceTimersByTimeAsync(300);

        expect(view.get("[data-chat-pins]").classes()).not.toContain("pointer-events-none");
    });

    it("keeps a closed pin away when an older value of the pins arrives after the answer", async () => {
        const closes = (key: string) => ({ ...(pin(key).close as PageActionData), removes: [`pin:${key}:1`] });
        const first = pin("late", { close: closes("late") });
        const second = pin("stays", { close: closes("stays") });
        const view = await shownWith([first, second]);

        await view.findAll("[data-pin-close]")[0].trigger("click");

        const visited = visit.mock.calls.at(-1)?.[1] as { onSuccess: () => void; onFinish: (done: unknown) => void };

        visited.onSuccess();
        visited.onFinish({});
        await view.setProps({ pins: [second] });
        await view.setProps({ pins: [first, second] });
        await nextTick();

        expect(view.findAll("[data-pin]").map((shown) => shown.text())).toEqual([expect.stringContaining("Pin stays")]);
    });

    it("shows no cross to someone who reads along", async () => {
        const view = await shownWith([pin("1", { close: null })]);

        expect(view.find("[data-pin-close]").exists()).toBe(false);
    });
});
