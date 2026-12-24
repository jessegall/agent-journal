// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, nextTick, ref, shallowRef } from "vue";
import type { ChatCardEntryData, ChatDockData, DockItemData, RecordCardData } from "@generated/types/chat";
import { useCardPlaces } from "./useCardPlaces";

const BAR = 36;
const VIEW = 600;

/** Where the top of each place stands in the list, which is as high as VIEW, by the id of its entry. */
const tops: Record<string, number> = {};

function cardOf(status: RecordCardData["status"], iconStatus: RecordCardData["iconStatus"]): RecordCardData {
    return { status, iconStatus, badge: { label: "", tone: "busy" } } as RecordCardData;
}

const running = cardOf("open", "working");
const passed = cardOf("ended", "done");
const failed = cardOf("ended", "failed");

function itemOf(id: string, card: RecordCardData): DockItemData {
    const place = { entryId: id, position: id };

    return { key: `dock-${id}`, card, isPinned: false, isFinished: card === passed, place } as DockItemData;
}

function entryOf(id: string, card: RecordCardData): ChatCardEntryData {
    return { id, position: id, type: "card", card } as ChatCardEntryData;
}

function boxOf(top: number, height: number): DOMRect {
    return { top, bottom: top + height } as DOMRect;
}

/** A list of the places with the cards docked as given. */
function chatOf(cards: Record<string, RecordCardData>) {
    const items = shallowRef(Object.entries(cards).map(([id, card]) => itemOf(id, card)));
    const entries = shallowRef(Object.entries(cards).map(([id, card]) => entryOf(id, card)));
    const [seen, lost] = [vi.fn(), vi.fn()];
    let places!: ReturnType<typeof useCardPlaces>;

    const Chat = defineComponent({
        setup() {
            const [list, content] = [ref<HTMLElement | null>(null), ref<HTMLElement | null>(null)];

            places = useCardPlaces({
                list,
                content,
                dock: () => ({ items: items.value }) as ChatDockData,
                entries: () => entries.value,
                isAtEnd: ref(true),
                seen,
                lost,
            });

            return { list, content, entries };
        },
        template: `<div ref="list"><div><div ref="content">
            <div v-for="entry in entries" :key="entry.id" style="min-height: 36px" :data-card-place="entry.id" />
        </div></div></div>`,
    });

    const view = mount(Chat, { attachTo: document.body });

    places.startLooking();

    return {
        places,
        items,
        entries,
        seen,
        lost,
        docked: () => places.dock.value?.items.map(({ key }) => key),
        async scroll(moved: Record<string, number>, milliseconds = 200) {
            await nextTick();
            Object.assign(tops, moved);
            view.element.dispatchEvent(new Event("scroll"));
            await vi.advanceTimersByTimeAsync(milliseconds);
        },
    };
}

describe("useCardPlaces", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        Object.keys(tops).forEach((id) => delete tops[id]);

        vi.spyOn(HTMLElement.prototype, "clientHeight", "get").mockReturnValue(VIEW);
        vi.spyOn(HTMLElement.prototype, "getBoundingClientRect").mockImplementation(function (this: HTMLElement) {
            const id = this.dataset.cardPlace;

            return id === undefined ? boxOf(0, VIEW) : boxOf(tops[id] ?? 0, BAR);
        });
    });

    afterEach(() => {
        vi.restoreAllMocks();
        vi.useRealTimers();
        document.body.innerHTML = "";
    });

    it("docks a card once its whole place is off the screen for a moment, and takes it back when a bar shows", async () => {
        const chat = chatOf({ a: running });

        expect(chat.docked()).toEqual([]);

        await chat.scroll({ a: -BAR + 1 });

        expect(chat.docked()).toEqual([]);

        await chat.scroll({ a: -BAR }, 60);

        expect(chat.docked()).toEqual([]);

        await chat.scroll({}, 100);

        expect([chat.docked(), [...chat.places.places.value.emptyIds]]).toEqual([["dock-a"], ["a"]]);

        await chat.scroll({ a: -1 });

        expect(chat.docked()).toEqual(["dock-a"]);

        await chat.scroll({ a: 0 }, 0);

        expect([chat.docked(), chat.places.places.value.emptyIds.size]).toEqual([[], 0]);
    });

    it("leaves a card that only passed the edge where it is", async () => {
        const chat = chatOf({ a: running });

        await chat.scroll({ a: VIEW }, 60);
        await chat.scroll({ a: VIEW - BAR }, 500);

        expect(chat.docked()).toEqual([]);
    });

    it("docks a card that is off the screen when the chat opens at once", () => {
        tops.a = -400;

        expect(chatOf({ a: running }).docked()).toEqual(["dock-a"]);
    });

    it("does not dock a card that ended, but keeps one that was in the dock until it closes", async () => {
        const chat = chatOf({ a: passed, b: running });

        await chat.scroll({ a: -100, b: -50 });

        expect(chat.docked()).toEqual(["dock-b"]);

        chat.items.value = [itemOf("b", passed)];
        await nextTick();

        expect(chat.docked()).toEqual(["dock-b"]);
    });

    it("says that the end of a failed card was seen once it is on the screen, not in the dock", async () => {
        tops.a = -400;
        const chat = chatOf({ a: failed });

        await vi.advanceTimersByTimeAsync(1000);

        expect([chat.docked(), chat.seen.mock.calls.length]).toEqual([["dock-a"], 0]);

        await chat.scroll({ a: 0 }, 400);

        expect(chat.seen).not.toHaveBeenCalled();

        await chat.scroll({}, 200);

        expect(chat.seen).toHaveBeenCalledTimes(1);
    });

    it("joins the cards that are done into one line only while their place is off the screen", async () => {
        const chat = chatOf({ a: running, b: running, c: running });
        const joined = () => [...chat.places.joinedIds.value];

        chat.places.joinDone([chat.entries.value]);
        chat.items.value = [];
        chat.entries.value = [entryOf("a", passed), entryOf("b", failed), entryOf("c", passed)];
        chat.places.joinDone([chat.entries.value]);
        await nextTick();

        expect(joined()).toEqual([]);

        chat.places.joinDone([[entryOf("x", passed), entryOf("y", failed), entryOf("z", passed)]]);

        expect(joined()).toEqual(["x", "z"]);
    });

    it("reads the entry again of a card that left the dock before it said how it ended", async () => {
        const chat = chatOf({ a: running });

        chat.items.value = [];
        await nextTick();

        expect(chat.lost).toHaveBeenCalledWith(chat.entries.value[0]);
    });
});
