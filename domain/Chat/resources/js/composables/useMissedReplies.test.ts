// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, ref } from "vue";
import type { MissedReplyData } from "@generated/types/chat";
import type { ChatEntry } from "../chatEntries";

const CHAT = "01JAAAAAAAAAAAAAAAAAAAAAAA";
const LIST_HEIGHT = 500;
const post = vi.fn();
const tops: Record<string, number> = {};

vi.mock("@inertiajs/vue3", () => ({
    http: { onRequest: () => () => undefined },
    useHttp: (data: { messages: string[] }) => ({
        ...data,
        post(url: string) {
            return post(url, this.messages) ?? Promise.resolve();
        },
    }),
}));

const shown = new Map<string, (payload: unknown) => void>();
const showDelivery = (payload: { messageId: string; isReadByViewer: boolean }) =>
    shown.get(".ChatDeliveryShown")?.(payload);
const showMessage = (inboxId: string, missedReply: MissedReplyData | null) =>
    shown.get(".ChatMessageShown")?.({ inboxId, entry: {}, missedReply });

vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (event: string, listener: (payload: unknown) => void) => shown.set(event, listener),
}));

const { useMissedReplies } = await import("./useMissedReplies");

function reply(id: string): MissedReplyData {
    return { id, position: id, at: "2026-12-23T12:00:00Z", text: `Reply ${id}` };
}

/** A chat whose list shows the first 500 pixels; each message stands where `tops` says. */
function chatWith(entryIds: string[], missedIds: string[]) {
    const entries = ref(entryIds.map((id) => ({ id, position: id }) as ChatEntry));
    const missedReplies = ref(missedIds.map(reply));
    const list = ref<HTMLElement | null>(null);
    let replies!: ReturnType<typeof useMissedReplies>;

    const view = mount(
        defineComponent({
            setup() {
                replies = useMissedReplies({
                    chatKey: () => CHAT,
                    entries: () => entries.value,
                    missedReplies: () => missedReplies.value,
                    list,
                });

                return () =>
                    h(
                        "div",
                        { ref: list, id: "list" },
                        entries.value.map(({ id }) => h("p", { id: `message-${id}` })),
                    );
            },
        }),
        { attachTo: document.body },
    );

    return { view, entries, missedReplies, replies };
}

beforeEach(() => {
    vi.useFakeTimers();
    post.mockReset();
    vi.spyOn(HTMLElement.prototype, "getBoundingClientRect").mockImplementation(function (this: HTMLElement) {
        if (this.id === "list") return new DOMRect(0, 0, 400, LIST_HEIGHT);

        return new DOMRect(0, tops[this.id.slice("message-".length)] ?? 0, 400, 100);
    });
});

afterEach(() => {
    vi.useRealTimers();
    vi.restoreAllMocks();
    document.body.innerHTML = "";
});

describe("useMissedReplies", () => {
    it("says that an older reply stands above when the first line on the page is no message", async () => {
        const { entries, missedReplies, replies, view } = chatWith([], []);

        entries.value = [{ id: "01A-process", position: "2026-12-23 14:00" } as ChatEntry];
        missedReplies.value = [{ ...reply("01B"), position: "2026-12-23 12:00" }];

        await nextTick();

        expect(replies.missed.value.map(({ id, place }) => [id, place])).toEqual([["01B", "above"]]);

        view.unmount();
    });

    it("places each missed reply above or below what the list shows, also one that is not loaded", async () => {
        Object.assign(tops, { c: -300, d: 900 });
        const { replies } = chatWith(["b", "c", "d"], ["a", "c", "d", "e"]);
        await nextTick();

        expect(replies.missed.value.map(({ id, place }) => [id, place])).toEqual([
            ["a", "above"],
            ["c", "above"],
            ["d", "below"],
            ["e", "below"],
        ]);
    });

    it("tells the replies that stood on the screen for a moment, together, and calls them new until the next", async () => {
        Object.assign(tops, { a: 100, b: 250, c: 900 });
        const { replies } = chatWith(["a", "b", "c"], ["a", "b", "c"]);
        await nextTick();

        vi.advanceTimersByTime(1000);

        expect(post).toHaveBeenCalledOnce();
        expect(post.mock.calls[0]?.[0]).toContain(`/chats/${CHAT}/read`);
        expect(post.mock.calls[0]?.[1]).toEqual(["a", "b"]);
        await nextTick();
        expect(replies.missed.value.map(({ id }) => id)).toEqual(["c"]);
        expect(replies.newIds.value).toEqual(new Set(["a", "b", "c"]));
    });

    it("adds a reply that comes with its message, once, and none of another chat", async () => {
        const { missedReplies, replies } = chatWith([], ["a"]);
        await nextTick();

        showMessage(CHAT, reply("b"));
        showMessage(CHAT, { ...reply("b"), text: "Longer" });
        showMessage(CHAT, null);
        showMessage("other", reply("c"));
        await nextTick();

        expect(replies.missed.value.map(({ id, text }) => [id, text])).toEqual([
            ["a", "Reply a"],
            ["b", "Longer"],
        ]);

        missedReplies.value = [reply("a"), reply("b")];
        await nextTick();

        expect(replies.missed.value.map(({ id }) => id)).toEqual(["a", "b"]);
    });

    it("lets go of a reply the viewer read elsewhere, and keeps one that somebody else read", async () => {
        const { replies } = chatWith([], ["a", "b"]);

        showDelivery({ messageId: "a", isReadByViewer: true });
        showDelivery({ messageId: "b", isReadByViewer: false });
        await nextTick();

        expect(replies.missed.value.map(({ id }) => id)).toEqual(["b"]);
        expect(post).not.toHaveBeenCalled();
    });

    it("tells nothing of a reply that only passed by", async () => {
        Object.assign(tops, { a: 100 });
        const { view } = chatWith(["a"], ["a"]);
        await nextTick();

        vi.advanceTimersByTime(200);
        tops.a = -900;
        view.element.dispatchEvent(new Event("scroll"));
        vi.advanceTimersByTime(1000);

        expect(post).not.toHaveBeenCalled();
    });

    it("tells nothing of the replies a list scrolls over, only of the one it comes to rest at", async () => {
        Object.assign(tops, { a: 100, b: 700, c: 1300 });
        const { view } = chatWith(["a", "b", "c"], ["a", "b", "c"]);
        await nextTick();

        for (let step = 0; step < 4; step++) {
            vi.advanceTimersByTime(200);
            for (const id of ["a", "b", "c"]) tops[id] = (tops[id] ?? 0) - 300;
            view.element.dispatchEvent(new Event("scroll"));
        }

        expect(post).not.toHaveBeenCalled();

        vi.advanceTimersByTime(1000);

        expect(post).toHaveBeenCalledOnce();
        expect(post.mock.calls[0]?.[1]).toEqual(["c"]);
    });

    it("tells of a reply that moves slowly up while the one below it grows", async () => {
        Object.assign(tops, { a: 300 });
        const { view } = chatWith(["a"], ["a"]);
        await nextTick();

        for (let step = 0; step < 4; step++) {
            vi.advanceTimersByTime(200);
            tops.a = (tops.a ?? 0) - 20;
            view.element.dispatchEvent(new Event("scroll"));
        }

        expect(post).toHaveBeenCalledOnce();
    });

    it("keeps a reply missed whose start stands above the list, also when its end is on the screen", async () => {
        Object.assign(tops, { a: -60 });
        const { replies } = chatWith(["a"], ["a"]);
        await nextTick();

        vi.advanceTimersByTime(1000);

        expect(post).not.toHaveBeenCalled();
        expect(replies.missed.value.map(({ place }) => place)).toEqual(["above"]);
    });

    it("tells of a long reply that came in while the reader watched, though its start is above the list", async () => {
        Object.assign(tops, { a: 100, b: -50 });
        const { entries, missedReplies } = chatWith(["a"], []);
        await nextTick();

        entries.value = [...entries.value, { id: "b" } as ChatEntry];
        missedReplies.value = [reply("b")];
        await nextTick();
        await nextTick();
        vi.advanceTimersByTime(1000);

        expect(post.mock.calls[0]?.[1]).toEqual(["b"]);
    });

    it("waits until the page is visible", async () => {
        Object.assign(tops, { a: 100 });
        const visibility = vi.spyOn(document, "visibilityState", "get").mockReturnValue("hidden");
        chatWith(["a"], ["a"]);
        await nextTick();

        vi.advanceTimersByTime(1000);
        expect(post).not.toHaveBeenCalled();

        visibility.mockReturnValue("visible");
        document.dispatchEvent(new Event("visibilitychange"));
        vi.advanceTimersByTime(1000);

        expect(post).toHaveBeenCalledOnce();
    });

    it("notes a reply that arrives below", async () => {
        Object.assign(tops, { a: -300, b: 900 });
        const { replies, entries, missedReplies } = chatWith(["a"], ["a"]);
        await nextTick();

        expect(replies.hasArrived.value).toBe(false);

        entries.value = [...entries.value, { id: "b" } as ChatEntry];
        missedReplies.value = [...missedReplies.value, reply("b")];
        await nextTick();
        await nextTick();

        expect(replies.hasArrived.value).toBe(true);
    });

    it("reads all of them at once, and asks only once when that fails", async () => {
        Object.assign(tops, { a: -300, b: -100 });
        post.mockReturnValueOnce(Promise.reject(new Error("offline")));
        const { replies } = chatWith(["a", "b"], ["a", "b"]);
        await nextTick();

        replies.readAll();
        await nextTick();
        expect(post.mock.calls[0]?.[1]).toEqual(["a", "b"]);

        await vi.advanceTimersByTimeAsync(5000);
        expect(post).toHaveBeenCalledOnce();
        expect(replies.missed.value).toHaveLength(0);
    });
});
