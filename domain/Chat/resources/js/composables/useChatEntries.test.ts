// @vitest-environment happy-dom
import { effectScope, nextTick, reactive } from "vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { HttpRequestConfig } from "@inertiajs/core";
import type { ChatEntryChangesData, ChatEntryData, ChatEntryListData } from "@generated/types/chat";

const reload = vi.fn();
const replaceProp = vi.fn();
const requestHandlers: ((config: HttpRequestConfig) => HttpRequestConfig)[] = [];

vi.mock("@inertiajs/vue3", () => ({
    router: { reload, replaceProp },
    http: {
        onRequest: (handler: (config: HttpRequestConfig) => HttpRequestConfig) => {
            requestHandlers.push(handler);

            return () => requestHandlers.splice(requestHandlers.indexOf(handler), 1);
        },
    },
}));

const { useChatEntries } = await import("./useChatEntries");

function entry(number: number, text = `Entry ${number}`): ChatEntryData {
    return { id: `e${number}`, position: `p${number}`, text } as ChatEntryData;
}

function list(items: ChatEntryData[], given: Partial<ChatEntryListData> = {}): ChatEntryListData {
    return {
        chatKey: "c1",
        items,
        previousPosition: null,
        isAtEnd: true,
        changeCursor: "first",
        firstUnreadKey: null,
        ...given,
    };
}

function changes(
    items: ChatEntryData[],
    keptIds: string[],
    given: Partial<ChatEntryChangesData> = {},
): ChatEntryChangesData {
    return { chatKey: "c1", items, keptIds, previousPosition: null, changeCursor: "next", ...given };
}

function used(entries: ChatEntryListData, newestEntries?: null) {
    const props = reactive<{ entries: ChatEntryListData; newestEntries?: ChatEntryChangesData | null }>({
        entries,
        newestEntries,
    });
    const scope = effectScope();
    const made = scope.run(() => useChatEntries(props))!;

    return { props, scope, ids: () => made.entries.value.map((shown) => shown.id), ...made };
}

function headersOfRead(only: string): Record<string, unknown> | undefined {
    const config = requestHandlers.reduce(
        (sent, handler) => handler(sent),
        { url: "/chats/c1", method: "get", headers: { "X-Inertia-Partial-Data": only } } as HttpRequestConfig,
    );

    return config.headers;
}

describe("useChatEntries", () => {
    beforeEach(() => {
        requestHandlers.splice(0);
    });

    it("shows what others add below as arriving, never the entries a chat opens with or an older page", async () => {
        const chat = used(list([entry(3), entry(4)], { previousPosition: "p2" }));

        chat.props.entries = list([entry(1), entry(2), ...chat.props.entries.items], { isAtEnd: false });
        await nextTick();
        chat.props.newestEntries = changes([entry(5), { ...entry(6), isByViewer: true }], ["e4", "e5", "e6"], {
            previousPosition: "p3",
        });
        await nextTick();

        expect([...chat.arrivedIds.value]).toEqual(["e5"]);
    });

    it("adds an older page above and what arrives below, without starting the scrolling again", async () => {
        const chat = used(list([entry(3), entry(4)], { previousPosition: "p2" }));

        chat.props.entries = list([entry(1), entry(2), ...chat.props.entries.items], { isAtEnd: false });
        await nextTick();
        chat.props.newestEntries = changes([entry(5)], ["e4", "e5"], { previousPosition: "p3" });
        await nextTick();

        expect(chat.ids()).toEqual(["e1", "e2", "e3", "e4", "e5"]);
        expect(chat.generation.value).toBe(0);
    });

    it("asks for the newest entries of a reader who is further back only on coming to the end", async () => {
        const chat = used(list([entry(1), entry(2)], { isAtEnd: false }), null);
        await nextTick();

        expect(replaceProp).toHaveBeenCalledWith("newestEntries", undefined);
        chat.props.newestEntries = undefined;
        await nextTick();
        expect(reload).not.toHaveBeenCalled();

        chat.props.entries = list([...chat.props.entries.items, entry(3)]);
        await nextTick();

        expect(reload).toHaveBeenCalledWith({ only: ["newestEntries"], preserveErrors: true });
    });

    it("starts again from a page that does not join the ones shown", async () => {
        const chat = used(list([entry(1), entry(2)]));

        chat.props.entries = list([entry(8), entry(9)], { previousPosition: "p7" });
        await nextTick();

        expect(chat.ids()).toEqual(["e8", "e9"]);
        expect(chat.generation.value).toBe(1);
    });

    it("shows another chat from its own entries, and ignores the newest ones of the chat before", async () => {
        const chat = used(list([entry(1)]));

        chat.props.entries = list([entry(5)], { chatKey: "c2" });
        chat.props.newestEntries = changes([entry(2)], ["e1", "e2"], { chatKey: "c1" });
        await nextTick();

        expect(chat.ids()).toEqual(["e5"]);
    });

    it("takes a changed entry in its place and drops one that is gone, keeping the others shown", async () => {
        const chat = used(list([entry(1), entry(2), entry(3)]));

        chat.props.newestEntries = changes([entry(2, "Changed")], ["e2", "e3"]);
        await nextTick();

        expect(chat.ids()).toEqual(["e2", "e3"]);
        expect(chat.entries.value[0].text).toBe("Changed");
    });

    it("starts again from a whole newest page that does not join the entries shown", async () => {
        const chat = used(list([entry(1), entry(2)]));

        chat.props.newestEntries = changes([entry(8), entry(9)], ["e8", "e9"], { previousPosition: "p7" });
        await nextTick();

        expect(chat.ids()).toEqual(["e8", "e9"]);
        expect(chat.generation.value).toBe(1);
    });

    it("reads the newest page whole when an entry it should hold never came with the changes", async () => {
        const chat = used(list([entry(1)]));
        reload.mockClear();

        chat.props.newestEntries = changes([entry(3)], ["e1", "e2", "e3"]);
        await nextTick();

        expect(reload).toHaveBeenCalledWith({ only: ["newestEntries"], preserveErrors: true });
        expect(headersOfRead("newestEntries")?.["Journal-Chat-Change-Cursor"]).toBeUndefined();

        reload.mockClear();
        chat.props.newestEntries = changes([entry(1), entry(2), entry(3)], ["e1", "e2", "e3"]);
        await nextTick();

        expect(chat.ids()).toEqual(["e1", "e2", "e3"]);
        expect(reload).not.toHaveBeenCalled();
    });

    it("sends its cursor with a read of the newest entries alone, the newer one once changes are joined", async () => {
        const chat = used(list([entry(1)]));

        expect(headersOfRead("newestEntries")?.["Journal-Chat-Change-Cursor"]).toBe("first");
        expect(headersOfRead("agentBar")?.["Journal-Chat-Change-Cursor"]).toBeUndefined();

        chat.props.newestEntries = changes([entry(2)], ["e1", "e2"]);
        await nextTick();

        expect(headersOfRead("newestEntries")?.["Journal-Chat-Change-Cursor"]).toBe("next");

        chat.scope.stop();

        expect(headersOfRead("newestEntries")?.["Journal-Chat-Change-Cursor"]).toBeUndefined();
    });
});
