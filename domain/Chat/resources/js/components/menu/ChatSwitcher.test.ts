// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { nextTick, reactive } from "vue";
import type { ChatTabData } from "@generated/types/chat";

const page = reactive<{ props: Record<string, unknown> }>({ props: {} });

vi.mock("@inertiajs/vue3", async (load) => ({
    ...(await load<object>()),
    router: { reload: vi.fn(), visit: vi.fn(), on: () => () => undefined },
    usePage: () => page,
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
}));

const { default: ChatSwitcher } = await import("./ChatSwitcher.vue");

const mark = { label: "Claude", markUrl: "/claude.svg", hasBrandColours: true };
const agent = { name: "Ada Fern", mark, status: "idle" } as ChatTabData["agent"];

function chat(key: string, label: string, more: Partial<ChatTabData> = {}): object {
    const facts = { count: 0, isWaiting: false, displayStatus: null, agent, lastWrittenAt: null };

    return { key, label, href: `/chats/${key}`, ...facts, ...more };
}

const choices = {
    groups: [
        {
            label: "Open",
            items: [chat("a", "Atlas", { displayStatus: "waiting", isWaiting: true }), chat("b", "Webshop")],
        },
        { label: "Recent", items: [chat("c", "Garden", { count: 3, lastWrittenAt: "2020-12-24T10:00:00Z" })] },
    ],
    previousKey: "a",
    chatCount: 24,
    newChatHref: "/chats/new",
    listHref: "/chats",
};

async function show() {
    const list = mount(ChatSwitcher, {
        attachTo: document.body,
        props: { open: true, anchor: document.body, currentKey: "b" },
        global: { stubs: { teleport: true } },
    });

    page.props = { chatSwitcher: choices };
    await nextTick();
    await nextTick();

    return list;
}

beforeEach(() => {
    vi.clearAllMocks();
    page.props = {};
});

it("names the agent of each chat, and says of a chat that is not open when something was last written", async () => {
    const list = await show();
    const [, waiting, current, recent] = list.findAll('[role="option"]');

    expect(waiting?.text()).toContain("Ada Fern");
    expect(waiting?.get("[data-chat-state]").classes()).toContain("text-tone-warn");
    expect(waiting?.text()).not.toContain("·");
    expect(current?.attributes("aria-current")).toBe("page");
    expect(recent?.text()).toMatch(/Ada Fern\s· .*24/);
    expect(recent?.get("[data-unread-badge]").text()).toBe("3");
    list.unmount();
});

it("lets only the chats scroll, between a new chat and all chats", async () => {
    const list = await show();
    const scrolling = list.get("[data-chat-groups]");
    const hrefs = list.findAll('[role="option"]').map((line) => line.attributes("href"));

    expect(hrefs).toEqual(["/chats/new", "/chats/a", "/chats/b", "/chats/c", "/chats"]);
    expect(scrolling.findAll('[role="option"]')).toHaveLength(3);
    list.unmount();
});

it("marks the words typed in the name of a chat and of its agent, without the names of the groups", async () => {
    const list = await show();

    await list.get("input").setValue("a");

    expect(list.text()).not.toContain("Recent");
    expect(list.findAll("[data-highlight]").map((mark) => mark.text())).toContain("A");
    expect(list.findAll('[role="option"]').at(-1)?.attributes("href")).toBe("/chats/new?name=a");
    list.unmount();
});

it("marks the chat Enter opens, but on a touch screen only once words are typed", async () => {
    const marked = (list: Awaited<ReturnType<typeof show>>) => list.findAll('[aria-selected="true"]').length;
    const withKeys = await show();

    expect(marked(withKeys)).toBe(1);
    withKeys.unmount();

    vi.stubGlobal("matchMedia", (query: string) =>
        Object.assign(new EventTarget(), { matches: query === "(pointer: coarse)" }),
    );

    const onPhone = await show();

    expect(marked(onPhone)).toBe(0);
    await onPhone.get("input").setValue("a");
    expect(marked(onPhone)).toBe(1);
    onPhone.unmount();
    vi.unstubAllGlobals();
});
