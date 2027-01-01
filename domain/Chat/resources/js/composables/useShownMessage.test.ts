// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick } from "vue";

const { reload, replace, visit } = vi.hoisted(() => ({ reload: vi.fn(), replace: vi.fn(), visit: vi.fn() }));

vi.mock("@inertiajs/vue3", () => ({ router: { reload, replace, visit } }));

const { useShownMessage } = await import("./useShownMessage");
const { conversationHost } = await import("../conversationHost");

const CHAT = "01JAAAAAAAAAAAAAAAAAAAAAAA";
const loaded = new Set<string>();
const scrollTo = vi.fn((id: string) => loaded.has(id));
let shown: ReturnType<typeof useShownMessage>;

enableAutoUnmount(afterEach);

beforeEach(() => {
    vi.clearAllMocks();
    loaded.clear();
    window.history.replaceState({}, "", `/chats/${CHAT}/tasks/7?size=2`);
    mount(
        defineComponent({
            setup() {
                shown = useShownMessage(() => CHAT, scrollTo);

                return () => h("div");
            },
        }),
    );
});

function press(href: string, given: MouseEventInit = {}): boolean {
    const link = document.createElement("a");
    link.href = href;
    link.addEventListener("click", (event) => event.preventDefault());
    document.body.append(link);
    const went = vi.fn();
    link.addEventListener("click", went);
    link.dispatchEvent(new MouseEvent("click", { bubbles: true, cancelable: true, ...given }));
    link.remove();

    return went.mock.calls.length > 0;
}

it("goes to a linked message of its chat in place, with the message in the address, and lights it up", async () => {
    loaded.add("m1");

    expect(press(`/chats/${CHAT}/messages/m1`)).toBe(false);
    expect(visit).not.toHaveBeenCalled();

    const [named] = replace.mock.calls[0];
    expect(named.url).toBe(`/chats/${CHAT}/tasks/7?size=2#message-m1`);

    named.onSuccess();
    await nextTick();
    expect(scrollTo).toHaveBeenCalledWith("m1");
    expect(shown.litId.value).toBe("m1");
});

it("reads the part of the chat a message stands in before it goes there", async () => {
    shown.showMessage("old");
    expect(reload.mock.calls[0][0].data).toEqual({ message: "old" });

    loaded.add("old");
    reload.mock.calls[0][0].onSuccess();
    await nextTick();
    await nextTick();
    expect(shown.litId.value).toBe("old");
});

it("leaves every other link and a press for a new tab alone", () => {
    expect(press("/chats/01JBBBBBBBBBBBBBBBBBBBBBBB/messages/m1")).toBe(true);
    expect(press(`/chats/${CHAT}`)).toBe(true);
    expect(press(`/chats/${CHAT}/messages/m1`, { metaKey: true })).toBe(true);
    expect(replace).not.toHaveBeenCalled();
});

it("takes the message out of the address before the chat goes on", () => {
    window.history.replaceState({}, "", `/chats/${CHAT}/tasks/7#message-m1`);
    const goOn = vi.fn();

    shown.forgetNamed(goOn);
    expect(goOn).not.toHaveBeenCalled();
    expect(replace.mock.calls[0][0].url).toBe(`/chats/${CHAT}/tasks/7`);

    replace.mock.calls[0][0].onSuccess();
    expect(goOn).toHaveBeenCalledOnce();
});

it("reads a message for its own window, and leaves the address to the page under it", () => {
    const place = {
        isWindow: true,
        nameOf: (value: string) => `openConversations.${CHAT}.${value}`,
        holds: () => true,
    };

    window.history.replaceState({}, "", "/tasks/7?message=m1");
    mount(
        defineComponent({
            setup() {
                shown = useShownMessage(() => CHAT, scrollTo);

                return () => h("div");
            },
        }),
        { global: { provide: { [conversationHost as symbol]: place } } },
    );

    expect(shown.showNamed()).toBe(false);

    shown.showMessage("old");
    expect(reload.mock.calls[0][0].only).toEqual([`openConversations.${CHAT}.entries`]);
    expect(replace).not.toHaveBeenCalled();
});
