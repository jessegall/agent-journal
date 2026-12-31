// @vitest-environment happy-dom
import { createApp, effectScope, nextTick, reactive } from "vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { HttpRequestConfig } from "@inertiajs/core";
import { CHANGES } from "@shared/actionChanges";
import type { ChatEntryChangesData, ChatEntryListData } from "@generated/types/chat";
import type { SavedEntry } from "../chatEntries";
import type { ConversationHost } from "../conversationHost";

const reload = vi.fn();
const replaceProp = vi.fn();
const channel = vi.hoisted(() => ({
    take: (_: unknown): void => undefined,
    takeDelivery: (_: unknown): void => undefined,
    takeReceiver: (_: unknown): void => undefined,
    takeMessage: (_: unknown): void => undefined,
    join: (): void => undefined,
    noteRead: vi.fn(),
    gather: vi.fn(),
    isLoading: vi.fn(() => false),
}));
const requestHandlers: ((config: HttpRequestConfig) => HttpRequestConfig)[] = [];

vi.mock("@inertiajs/vue3", () => ({
    router: {
        reload,
        replaceProp,
        on: (name: string, listener: EventListener) => {
            document.addEventListener(`inertia:${name}`, listener);

            return () => document.removeEventListener(`inertia:${name}`, listener);
        },
    },
    http: {
        onRequest: (handler: (config: HttpRequestConfig) => HttpRequestConfig) => {
            requestHandlers.push(handler);

            return () => requestHandlers.splice(requestHandlers.indexOf(handler), 1);
        },
    },
}));

vi.mock("@shared/liveReloadQueue", () => ({ liveReloads: { gather: channel.gather, isLoading: channel.isLoading } }));
vi.mock("@shared/useViewerEvent", () => ({
    useViewerEvent: (event: string, listener: (payload: unknown) => void) => {
        if (event === ".ChatDeliveryShown") channel.takeDelivery = listener;
        else if (event === ".BulkReceiverShown") channel.takeReceiver = listener;
        else if (event === ".ChatMessageShown") channel.takeMessage = listener;
        else if (event === ".pusher:subscription_succeeded") channel.join = () => listener({});
        else channel.take = listener;
    },
}));

vi.mock("./useReadLines", () => ({ useReadLines: () => channel.noteRead }));

const { CHANGE_CURSOR_HEADER, useChatEntries } = await import("./useChatEntries");
const { conversationHost } = await import("../conversationHost");
const { turnsOf } = await import("../components/conversation/chatTurns");

function entry(number: number, text = `Entry ${number}`): SavedEntry {
    return { id: `e${number}`, position: `p${number}`, text } as SavedEntry;
}

function list(items: SavedEntry[], given: Partial<ChatEntryListData> = {}): ChatEntryListData {
    return {
        chatKey: "c1",
        items,
        previousPosition: null,
        isAtEnd: true,
        changeCursor: "first",
        openedAtKey: null,
        ...given,
    };
}

function changes(
    items: SavedEntry[],
    keptIds: string[],
    given: Partial<ChatEntryChangesData> = {},
): ChatEntryChangesData {
    return { chatKey: "c1", items, keptIds, previousPosition: null, changeCursor: "next", ...given };
}

/** The place of a chat in a window over a page. */
function windowOf(chat: string): ConversationHost {
    return { isWindow: true, nameOf: (value) => `openConversations.${chat}.${value}`, holds: () => true };
}

function used(entries: ChatEntryListData, newestEntries?: null, place?: ConversationHost) {
    const props = reactive<{ entries: ChatEntryListData; newestEntries?: ChatEntryChangesData | null }>({
        entries,
        newestEntries,
    });
    const scope = effectScope();
    const app = createApp({});

    if (place !== undefined) app.provide(conversationHost, place);

    const made = app.runWithContext(() => scope.run(() => useChatEntries(props)))!;

    return { props, scope, ids: () => made.shownEntries.value.map((shown) => shown.id), ...made };
}

function headersOfRead(only: string): Record<string, unknown> | undefined {
    const config = requestHandlers.reduce((sent, handler) => handler(sent), {
        url: "/chats/c1",
        method: "get",
        headers: { "X-Inertia": true, "X-Inertia-Partial-Data": only },
    } as HttpRequestConfig);

    return config.headers;
}

/** How many entries a page of the chat holds. */
const PAGE_SIZE = 25;

/** A chat as the server keeps it: it gives the page of a fresh visit, and what a read brings to an open one. */
class SavedChat {
    readonly entries: SavedEntry[] = [];

    write(groupLine: string | null = null): SavedEntry {
        const number = String(this.entries.length).padStart(4, "0");
        const written = {
            id: `e${number}`,
            position: `p${number}`,
            type: "mark",
            actorId: "agent",
            at: "2026-12-30T10:42:29Z",
            isBoundary: false,
            isInline: false,
            search: null,
            groupLine,
        } as unknown as SavedEntry;

        this.entries.push(written);

        return written;
    }

    writeSteps(count: number): void {
        for (let step = 0; step < count; step += 1) this.write();
    }

    visit(): ChatEntryListData {
        return list(this.newest(), {
            previousPosition: this.previousPosition(),
            changeCursor: String(this.entries.length),
        });
    }

    /** The answer to a read of the newest entries, which says as the page did how far that holds the chat. */
    read(): ChatEntryChangesData {
        const cursor = headersOfRead("newestEntries")?.[CHANGE_CURSOR_HEADER];
        const held = this.entries.slice(0, Number(cursor ?? 0)).map(({ id }) => id);
        const newest = this.newest();

        return changes(
            newest.filter(({ id }) => !held.includes(id)),
            newest.map(({ id }) => id),
            { previousPosition: this.previousPosition(), changeCursor: String(this.entries.length) },
        );
    }

    private newest(): SavedEntry[] {
        return this.entries.slice(-PAGE_SIZE);
    }

    private previousPosition(): string | null {
        return this.entries.at(-PAGE_SIZE - 1)?.position ?? null;
    }
}

/** The ids that stand together in each turn. */
function groupsIn(entries: readonly SavedEntry[]): string[][] {
    return turnsOf(entries, new Date("2026-12-30T10:45:00Z")).map(({ marks }) => marks.map(({ id }) => id));
}

/** Checks that the open page shows what a page loaded fresh shows, with nothing missing above it. */
function expectSameAsFresh(open: ReturnType<typeof used>, chat: SavedChat): void {
    const shown = open.shownEntries.value;
    const first = chat.entries.findIndex(({ id }) => id === shown[0].id);

    expect(groupsIn(shown.slice(-PAGE_SIZE))).toEqual(groupsIn(chat.visit().items));
    expect(open.ids()).toEqual(chat.entries.slice(first).map(({ id }) => id));
}

const CREATED = ":count tasks created";

describe("useChatEntries", () => {
    beforeEach(() => {
        requestHandlers.splice(0);
        channel.gather.mockReset();
        channel.isLoading.mockReset().mockReturnValue(false);
        channel.noteRead.mockReset();
        reload.mockReset();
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

    it("reads the chats of several windows apart, and says of each how far the page holds it", async () => {
        used(list([entry(1)], { changeCursor: "c1:1" }), undefined, windowOf("c1"));
        used(list([entry(2)], { chatKey: "c2", changeCursor: "c2:5" }), undefined, windowOf("c2"));

        const both = "openConversations.c1.newestEntries,openConversations.c2.newestEntries";

        expect(headersOfRead(both)?.[CHANGE_CURSOR_HEADER]).toBe("c1:1,c2:5");
        expect(headersOfRead("openConversations.c2.newestEntries")?.[CHANGE_CURSOR_HEADER]).toBe("c2:5");
        expect(headersOfRead("newestEntries")?.[CHANGE_CURSOR_HEADER]).toBeUndefined();
        expect(headersOfRead(CHANGES)?.[CHANGE_CURSOR_HEADER]).toBeUndefined();
    });

    it("says with an action how far the page holds the chat, as its answer brings only what changed", () => {
        used(list([entry(1)], { changeCursor: "c1:1" }));

        expect(headersOfRead(CHANGES)?.[CHANGE_CURSOR_HEADER]).toBe("c1:1");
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
        expect(chat.shownEntries.value[0].text).toBe("Changed");
    });

    it("shows how far a message came the moment somebody read it, and asks for nothing", () => {
        const chat = used(list([{ ...entry(1), type: "message", isMissed: true } as SavedEntry, entry(2)]));
        const delivery = { state: "read", label: "Read", isRead: true };
        reload.mockClear();

        channel.takeDelivery({ inboxId: "c1", messageId: "e1", delivery, isReadByViewer: false });
        expect(chat.shownEntries.value[0]).toMatchObject({ delivery, isMissed: true });

        channel.takeDelivery({ inboxId: "c1", messageId: "e1", delivery, isReadByViewer: true });
        expect(chat.shownEntries.value[0]).toMatchObject({ isMissed: false });

        channel.takeDelivery({ inboxId: "other", messageId: "e2", delivery, isReadByViewer: true });
        expect(chat.shownEntries.value[1]).not.toHaveProperty("delivery");
        expect(reload).not.toHaveBeenCalled();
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

        expect(reload.mock.calls[0][0]).toMatchObject({ only: ["newestEntries"], preserveErrors: true });
        expect(headersOfRead("newestEntries")?.["Journal-Chat-Change-Cursor"]).toBeUndefined();

        reload.mockClear();
        chat.props.newestEntries = changes([entry(1), entry(2), entry(3)], ["e1", "e2", "e3"]);
        await nextTick();

        expect(chat.ids()).toEqual(["e1", "e2", "e3"]);
        expect(reload).not.toHaveBeenCalled();
    });

    it("asks once for an entry that never comes, however often the server names it", async () => {
        const chat = used(list([entry(1)]));
        reload.mockClear();

        chat.props.newestEntries = changes([entry(1)], ["e1", "gone"]);
        await nextTick();
        chat.props.newestEntries = changes([entry(1)], ["e1", "gone"]);
        await nextTick();

        expect(reload).toHaveBeenCalledTimes(1);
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

    it("shows a step from its broadcast, in the place of how it looked before, without asking for anything", () => {
        const chat = used(list([entry(1)]));

        channel.take({ inboxId: "c1", entry: entry(2) });
        channel.take({ inboxId: "c1", entry: entry(2, "Changed") });
        channel.take({ inboxId: "other", entry: entry(3) });

        expect(chat.shownEntries.value.map(({ text }) => text)).toEqual(["Entry 1", "Changed"]);
        expect([...chat.arrivedIds.value]).toEqual(["e2"]);
        expect(channel.gather).not.toHaveBeenCalled();
        expect(reload).not.toHaveBeenCalled();
    });

    it("shows a message from its broadcast, and tells that it is read unless it is a reply the viewer may miss", () => {
        const chat = used(list([entry(1)]));

        channel.takeMessage({ inboxId: "c1", entry: { ...entry(2), type: "message", isMissed: false } });
        channel.takeMessage({ inboxId: "c1", entry: { ...entry(3), type: "message", isMissed: true } });
        channel.takeMessage({ inboxId: "other", entry: { ...entry(4), type: "message", isMissed: false } });

        expect(chat.ids()).toEqual(["e1", "e2", "e3"]);
        expect(channel.noteRead.mock.calls).toEqual([["e2"]]);
        expect(channel.gather).not.toHaveBeenCalled();

        channel.takeMessage({ inboxId: "c1" });

        expect(channel.gather).toHaveBeenCalledWith(["newestEntries"]);
    });

    it("shows the end of a turn below its words, also when their message comes after it", async () => {
        const chat = used(list([entry(1)]));
        const done = { ...entry(3), type: "mark", isBoundary: true } as SavedEntry;

        channel.take({ inboxId: "c1", entry: done });

        expect(chat.ids()).toEqual(["e1", "e3"]);

        chat.props.newestEntries = changes([entry(2)], ["e1", "e2"]);
        await nextTick();

        expect(chat.ids()).toEqual(["e1", "e2", "e3"]);
    });

    it("asks for the newest entries when a step was too big for its broadcast", () => {
        used(list([entry(1)]));

        channel.take({ inboxId: "c1" });

        expect(channel.gather).toHaveBeenCalledWith(["newestEntries"]);
    });

    it("keeps a step that came while a read was on its way, and follows the read that came after it", async () => {
        const chat = used(list([entry(1)]));

        headersOfRead("newestEntries");
        channel.take({ inboxId: "c1", entry: entry(3) });
        chat.props.newestEntries = changes([entry(2)], ["e1", "e2"]);
        await nextTick();

        expect(chat.ids()).toEqual(["e1", "e2", "e3"]);

        headersOfRead("newestEntries");
        chat.props.newestEntries = changes([], ["e1", "e2"], { changeCursor: "later" });
        await nextTick();

        expect(chat.ids()).toEqual(["e1", "e2"]);
    });

    it("keeps an agent that was added to a card while the read of that card was on its way", async () => {
        const card = (receivers: object[]) =>
            ({ ...entry(2), type: "bulk-message", bulkId: "b1", receivers }) as unknown as SavedEntry;
        const receiversIn = (chat: ReturnType<typeof used>) =>
            chat.shownEntries.value.flatMap((shown) =>
                shown.type === "bulk-message" ? shown.receivers.map(({ messageId }) => messageId) : [],
            );
        const chat = used(list([entry(1)]));

        headersOfRead("newestEntries");
        channel.takeReceiver({ inboxId: "c1", bulkId: "b1", receiver: { messageId: "m2" } });
        channel.takeReceiver({ inboxId: "other", bulkId: "b1", receiver: { messageId: "m3" } });
        chat.props.newestEntries = changes([card([{ messageId: "m1" }])], ["e1", "e2"]);
        await nextTick();

        expect(receiversIn(chat)).toEqual(["m1", "m2"]);
        expect(channel.gather).not.toHaveBeenCalled();
    });

    it("leaves a step to the read of the end while the reader is further back", () => {
        const chat = used(list([entry(1)], { isAtEnd: false }), null);

        channel.take({ inboxId: "c1", entry: entry(2) });

        expect(chat.ids()).toEqual(["e1"]);
    });

    it("changes a card it holds wherever it stands, and adds none above the entries read", () => {
        const chat = used(list([entry(3), entry(4)], { isAtEnd: false, previousPosition: "p2" }), null);

        channel.take({ inboxId: "c1", entry: entry(3, "Answered") });
        channel.take({ inboxId: "c1", entry: entry(1) });

        expect(chat.shownEntries.value.map(({ text }) => text)).toEqual(["Answered", "Entry 4"]);
    });

    it("reads around a card it holds that was too big for its broadcast", () => {
        used(list([{ ...entry(1), type: "card" } as SavedEntry]));

        channel.take({ inboxId: "c1", entryId: "e1" });

        expect(reload).toHaveBeenCalledWith(expect.objectContaining({ data: { entries: "around:p1" } }));
        expect(channel.gather).not.toHaveBeenCalled();
    });

    describe("beside a page loaded fresh", () => {
        function openedChat() {
            const chat = new SavedChat();

            chat.writeSteps(3);

            return { chat, open: used(chat.visit()) };
        }

        function send(entry: SavedEntry): void {
            channel.take({ inboxId: "c1", entry });
        }

        it("shows the same marks and groups after one, two and three marks", () => {
            const { chat, open } = openedChat();

            for (let mark = 0; mark < 3; mark += 1) {
                send(chat.write(CREATED));
                expectSameAsFresh(open, chat);
            }

            expect(groupsIn(open.shownEntries.value).at(-1)).toHaveLength(3);
        });

        it.each([1, 2, 3])(
            "shows %i marks missed while the connection was lost, a step before the read",
            async (count) => {
                const { chat, open } = openedChat();

                for (let mark = 0; mark < count; mark += 1) chat.write(CREATED);
                chat.writeSteps(PAGE_SIZE + 5);

                channel.join();
                send(chat.write());
                open.props.newestEntries = chat.read();
                await nextTick();

                expectSameAsFresh(open, chat);
            },
        );

        it.each([1, 2, 3])(
            "reads %i marks written after the read of a new connection, before it listens",
            async (count) => {
                const { chat, open } = openedChat();

                open.props.newestEntries = chat.read();
                await nextTick();
                for (let mark = 0; mark < count; mark += 1) chat.write(CREATED);
                channel.join();

                expect(channel.gather).toHaveBeenCalledWith(["newestEntries"]);
                open.props.newestEntries = chat.read();
                await nextTick();

                expectSameAsFresh(open, chat);
            },
        );

        it("keeps a mark that came during a read when an action starts before the answer", async () => {
            const { chat, open } = openedChat();
            const answer = chat.read();

            channel.isLoading.mockReturnValue(true);
            send(chat.write(CREATED));
            headersOfRead(CHANGES);
            open.props.newestEntries = answer;
            await nextTick();

            expectSameAsFresh(open, chat);
        });

        it("shows a line that only a read brings when many steps came while nobody looked at the page", async () => {
            const { chat, open } = openedChat();

            vi.spyOn(document, "hidden", "get").mockReturnValue(true);
            chat.write(CREATED);
            document.dispatchEvent(new CustomEvent("inertia:live", { detail: { props: ["newestEntries"] } }));
            for (let step = 0; step < PAGE_SIZE + 5; step += 1) send(chat.write());
            vi.restoreAllMocks();
            open.props.newestEntries = chat.read();
            await nextTick();

            expectSameAsFresh(open, chat);
        });

        it("keeps its place when only steps came since the last read, however many", async () => {
            const { chat, open } = openedChat();

            channel.join();
            open.props.newestEntries = chat.read();
            await nextTick();
            for (let step = 0; step < PAGE_SIZE + 5; step += 1) send(chat.write());
            open.props.newestEntries = chat.read();
            await nextTick();

            expect(open.generation.value).toBe(0);
            expectSameAsFresh(open, chat);
        });

        it("asks once for what the agent does too when it listens, also of a reader who is further back", () => {
            const values = ["agentBar", "agentTurn", "agentText", "agentUsage"];

            used(list([entry(1)], { isAtEnd: false }), null);
            channel.join();

            expect(channel.gather.mock.calls).toEqual([[values]]);
        });

        it.each([1, 2, 3])("shows %i marks sent while the page of another chat was on its way", async (count) => {
            const { chat, open } = openedChat();
            const other = new SavedChat();

            other.writeSteps(2);
            channel.take({ inboxId: "c2", entry: other.write() });
            const page = { ...other.visit(), chatKey: "c2" };

            for (let mark = 0; mark < count; mark += 1) channel.take({ inboxId: "c2", entry: other.write(CREATED) });
            channel.take({ inboxId: "c3", entry: chat.write() });
            open.props.entries = page;
            await nextTick();

            expectSameAsFresh(open, other);
            expect(channel.gather).not.toHaveBeenCalled();
            expect(reload).not.toHaveBeenCalled();
        });

        it("leaves out a line of another chat sent before its page was asked for, as it may be gone", async () => {
            const { open } = openedChat();

            channel.take({ inboxId: "c2", entry: entry(2) });
            headersOfRead("agentBar");
            headersOfRead("");
            open.props.entries = list([entry(1)], { chatKey: "c2" });
            await nextTick();

            expect(open.ids()).toEqual(["e1"]);
        });

        it("counts a message as read that was sent while its chat was opening", async () => {
            const { open } = openedChat();
            const message = { ...entry(2), type: "message", isMissed: false } as SavedEntry;

            channel.takeMessage({ inboxId: "c2", entry: message });
            open.props.entries = list([entry(1)], { chatKey: "c2" });
            await nextTick();

            expect(open.ids()).toEqual(["e1", "e2"]);
            expect(channel.noteRead.mock.calls).toEqual([["e2"]]);
        });
    });
});
