// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { defineComponent, nextTick, reactive, ref } from "vue";

type Reload = { only: string[]; onFinish: () => void };

const reloads: Reload[] = [];
const dropped: string[][] = [];
const page = reactive<{ url: string; props: Record<string, unknown> }>({ url: "/tasks", props: {} });

vi.mock("@inertiajs/vue3", () => ({ usePage: () => page }));
vi.mock("@shared/automaticRequests", () => ({ reloadAutomatically: (options: Reload) => reloads.push(options) }));
vi.mock("@shared/tabProps", () => ({
    keepWithTab: () => undefined,
    dropFromTab: (names: string[]) => names.length > 0 && dropped.push(names),
}));

const { useOpenChatReads } = await import("./useOpenChatReads");

const chatKeys = ref<string[]>([]);
const conversationKeys = ref<string[]>([]);
const gone = vi.fn();
const whole = { conversation: { key: "a" }, entries: { items: [] } };

function follow(): void {
    mount(
        defineComponent({
            setup() {
                useOpenChatReads({
                    chatKeys: () => chatKeys.value,
                    conversationKeys: () => conversationKeys.value,
                    onGone: gone,
                });

                return () => null;
            },
        }),
    );
}

enableAutoUnmount(afterEach);

beforeEach(() => {
    reloads.length = 0;
    dropped.length = 0;
    gone.mockClear();
    page.url = "/tasks";
    page.props = {};
    chatKeys.value = [];
    conversationKeys.value = [];
});

it("reads nothing while no chat stands open", () => {
    follow();

    expect(reloads).toEqual([]);
});

it("reads each chat and each shown conversation once, also when the page changes meanwhile", async () => {
    chatKeys.value = ["a", "b"];
    conversationKeys.value = ["a"];
    follow();

    expect(reloads.map(({ only }) => only)).toEqual([["openChats.a", "openChats.b", "openConversations.a"]]);

    page.url = "/plans";
    await nextTick();
    expect(reloads).toHaveLength(1);

    page.props = { openChats: { a: {}, b: {} }, openConversations: { a: whole } };
    reloads[0]!.onFinish();
    page.url = "/documents";
    await nextTick();
    expect(reloads).toHaveLength(1);
});

it("reads on the next page what did not come, and a conversation of which only a part is here", async () => {
    chatKeys.value = ["a"];
    conversationKeys.value = ["a"];
    page.props = { openChats: { a: {} }, openConversations: { a: { dock: {} } } };
    follow();
    reloads[0]!.onFinish();
    page.url = "/plans";
    await nextTick();

    expect(reloads.map(({ only }) => only)).toEqual([["openConversations.a"], ["openConversations.a"]]);
});

it("forgets the conversation of a minimised chat, and tells of a chat that is gone", async () => {
    chatKeys.value = ["a", "b"];
    conversationKeys.value = ["a"];
    page.props = { openChats: { a: {}, b: {} }, openConversations: { a: whole } };
    follow();

    conversationKeys.value = [];
    await nextTick();
    expect(dropped).toEqual([["openConversations.a"]]);

    page.props = { openChats: { a: {}, b: null } };
    await nextTick();
    expect(gone).toHaveBeenCalledExactlyOnceWith("b");
});
