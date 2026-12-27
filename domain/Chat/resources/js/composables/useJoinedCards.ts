import { shallowRef } from "vue";
import type { ChatCardEntryData, RecordCardData } from "@generated/types/chat";
import { cardOf, isDone } from "../cardPlaces";
import { seenHeight } from "./useListSight";

type JoinedCardOptions = {
    cards: () => ReadonlyMap<string, RecordCardData>;
    isEmpty: (entryId: string) => boolean;
};

/**
 * Which cards that are done share one line with the others of their group, and which are open. Cards join only off the
 * screen or when their group is new to the page, so nothing moves in front of the reader.
 */
export function useJoinedCards({ cards, isEmpty }: JoinedCardOptions) {
    const joinedIds = shallowRef<ReadonlySet<string>>(new Set());
    const openIds = shallowRef<ReadonlySet<string>>(new Set());
    const groupedIds = new Set<string>();
    let groups: readonly ChatCardEntryData[][] = [];

    function joinDone(given: readonly ChatCardEntryData[][]): void {
        const added = given.filter((group) => !group.some(({ id }) => groupedIds.has(id)));

        groups = given;
        given.flat().forEach(({ id }) => groupedIds.add(id));
        joinGroups(added);
    }

    function joinOffScreen(view: HTMLElement): void {
        joinGroups(
            groups.filter(([first]) => {
                const group = view.querySelector<HTMLElement>(`[data-card-places="${first.id}"]`);

                return group !== null && seenHeight(group, view) <= 0;
            }),
        );
    }

    function joinGroups(joining: readonly ChatCardEntryData[][]): void {
        const ids = joining.map((group) => group.filter(canJoin).map(({ id }) => id));
        const joined = new Set([...joinedIds.value, ...ids.filter((done) => done.length > 1).flat()]);

        if (joined.size > joinedIds.value.size) joinedIds.value = joined;
    }

    function canJoin(entry: ChatCardEntryData): boolean {
        return isDone(cardOf(entry, cards())) && !isEmpty(entry.id) && !openIds.value.has(entry.id);
    }

    function toggleCard(entryId: string): void {
        const others = [...openIds.value].filter((id) => id !== entryId);

        openIds.value = new Set(openIds.value.has(entryId) ? others : [...others, entryId]);
    }

    return { joinedIds, openIds, joinDone, joinOffScreen, toggleCard };
}
