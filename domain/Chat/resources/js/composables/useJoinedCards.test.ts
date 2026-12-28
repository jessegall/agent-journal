// @vitest-environment happy-dom
import { expect, it, vi } from "vitest";
import type { ChatCardEntryData } from "@generated/types/chat";
import { useJoinedCards } from "./useJoinedCards";

const heights = new Map<string, number>();

vi.mock("./useListSight", () => ({
    seenHeight: (place: HTMLElement) => heights.get(place.dataset.cardPlaces ?? "") ?? 0,
}));

function card(id: string, status: "done" | "running"): ChatCardEntryData {
    return { id, type: "card", card: { status: status === "done" ? "ended" : "running" } } as ChatCardEntryData;
}

/** A list with the groups in it, each under the id of its first card, and how often it was searched. */
function listOf(groups: ChatCardEntryData[][]) {
    const view = document.createElement("div");

    view.innerHTML = groups.map(([{ id }]) => `<div data-card-places="${id}"></div>`).join("");

    const one = vi.spyOn(view, "querySelector");
    const all = vi.spyOn(view, "querySelectorAll");

    return { view, searches: () => one.mock.calls.length + all.mock.calls.length };
}

it("searches the list once for all its groups, and not at all while none has cards to join", () => {
    const running = Array.from({ length: 50 }, (_, index) => [card(`a${index}`, "running"), card(`b${index}`, "done")]);
    const { view, searches } = listOf(running);
    const cards = useJoinedCards({ cards: () => new Map(), isEmpty: () => false });

    heights.set("a0", 40);
    cards.joinDone(running);
    cards.joinOffScreen(view);

    expect(searches()).toBe(0);

    cards.joinDone(running.map(([{ id }, other]) => [card(id, "done"), other]));
    cards.joinOffScreen(view);

    expect(searches()).toBe(1);
    expect(cards.joinedIds.value.has("a0")).toBe(false);
    expect(cards.joinedIds.value.size).toBe(98);
});
