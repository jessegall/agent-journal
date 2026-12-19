// @vitest-environment happy-dom
import { effectScope, nextTick, reactive } from "vue";
import { describe, expect, it, vi } from "vitest";
import type { ChatEntryData, ChatEntryListData } from "@generated/types/chat";

const reload = vi.fn();
const replaceProp = vi.fn();

vi.mock("@inertiajs/vue3", () => ({ router: { reload, replaceProp } }));

const { useChatEntries } = await import("./useChatEntries");

function entry(number: number, text = `Entry ${number}`): ChatEntryData {
    return { id: `e${number}`, position: `p${number}`, text } as ChatEntryData;
}

function list(items: ChatEntryData[], given: Partial<ChatEntryListData> = {}): ChatEntryListData {
    return { chatKey: "c1", items, previousPosition: null, isAtEnd: true, firstUnreadKey: null, ...given };
}

function used(entries: ChatEntryListData, newestEntries?: null) {
    const props = reactive<{ entries: ChatEntryListData; newestEntries?: ChatEntryListData | null }>({
        entries,
        newestEntries,
    });
    const made = effectScope().run(() => useChatEntries(props))!;

    return { props, ids: () => made.entries.value.map((shown) => shown.id), ...made };
}

describe("useChatEntries", () => {
    it("shows what others add below as arriving, never the entries a chat opens with or an older page", async () => {
        const chat = used(list([entry(3), entry(4)], { previousPosition: "p2" }));

        chat.props.entries = list([entry(1), entry(2), ...chat.props.entries.items], { isAtEnd: false });
        await nextTick();
        chat.props.newestEntries = list([entry(4), entry(5), { ...entry(6), isByViewer: true }], {
            previousPosition: "p3",
        });
        await nextTick();

        expect([...chat.arrivedIds.value]).toEqual(["e5"]);
    });

    it("adds an older page above and what arrives below, without starting the scrolling again", async () => {
        const chat = used(list([entry(3), entry(4)], { previousPosition: "p2" }));

        chat.props.entries = list([entry(1), entry(2), ...chat.props.entries.items], { isAtEnd: false });
        await nextTick();
        chat.props.newestEntries = list([entry(4), entry(5)], { previousPosition: "p3" });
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
        chat.props.newestEntries = list([entry(2)], { chatKey: "c1" });
        await nextTick();

        expect(chat.ids()).toEqual(["e5"]);
    });
});
