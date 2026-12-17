import { ref, shallowRef, toRaw, watch, type Ref, type ShallowRef } from "vue";
import { joinEntries } from "../chatEntries";
import type { ChatEntryData, ChatEntryListData } from "@generated/types/chat";

/** What a page of a chat sends of its entries: the pages read so far, and the newest ones once something happened. */
interface ChatEntryProps {
    entries: ChatEntryListData;
    newestEntries?: ChatEntryListData | null;
}

/**
 * The entries of one chat as they stand now. Inertia grows the pages as the reader scrolls, and can not keep a growing
 * list live; so the newest entries come beside them, read again by every event, and both are joined here by their place.
 * The generation goes up when a page replaced the others, so the scrolling starts again from that page. The arrived
 * ids are the entries others added below while the chat was open, which are shown arriving.
 */
export function useChatEntries(props: ChatEntryProps): {
    entries: ShallowRef<ChatEntryData[]>;
    generation: Ref<number>;
    arrivedIds: ShallowRef<ReadonlySet<string>>;
} {
    const entries = shallowRef<ChatEntryData[]>([]);
    const generation = ref(0);
    const arrivedIds = shallowRef<ReadonlySet<string>>(new Set());
    let isOpen = false;
    let chatKey: string | null = null;
    let isAtEnd = false;
    let readItems: ReadonlySet<ChatEntryData> = new Set();

    function startWith(list: ChatEntryListData): void {
        arrivedIds.value = new Set();
        entries.value = [...list.items];
        isAtEnd = list.isAtEnd;
    }

    // Inertia hands the pages read before along with a new one, so only what is new in them is joined.
    function takePage(list: ChatEntryListData): void {
        const items = list.items.map((entry) => toRaw(entry));
        const isDifferentChat = list.chatKey !== chatKey;
        const page = { ...list, items: items.filter((entry) => !readItems.has(entry)) };
        const joined = isDifferentChat ? null : joinEntries(entries.value, page);

        chatKey = list.chatKey;
        readItems = new Set(items);

        if (joined === null) {
            if (!isDifferentChat) generation.value += 1;
            startWith({ ...list, items });

            return;
        }

        entries.value = joined;
        isAtEnd ||= list.isAtEnd;
    }

    // A reader who has not come to the end yet reads the newest entries when the scrolling gets there.
    function takeNewest(list: ChatEntryListData): void {
        if (list.chatKey !== chatKey) return;

        const joined = isAtEnd ? joinEntries(entries.value, list) : changedOnly(list);

        if (joined !== null) {
            arrivedIds.value = new Set([...arrivedIds.value, ...arrivalsIn(joined)]);
            entries.value = joined;

            return;
        }

        generation.value += 1;
        startWith(list);
    }

    function changedOnly(list: ChatEntryListData): ChatEntryData[] {
        const newest = new Map(list.items.map((entry) => [entry.id, entry]));

        return entries.value.map((entry) => newest.get(entry.id) ?? entry);
    }

    // What others added below the newest entry shown; your own message replaces the one shown while it was sent.
    function arrivalsIn(joined: ChatEntryData[]): string[] {
        const newestShown = entries.value.at(-1);

        if (!isOpen || newestShown === undefined) return [];

        const below = joined.slice(joined.findIndex((entry) => entry.id === newestShown.id) + 1);

        return below.filter((entry) => !entry.isByViewer).map((entry) => entry.id);
    }

    watch(() => props.entries, takePage, { immediate: true });
    watch(
        () => props.newestEntries,
        (list) => {
            if (list) takeNewest(list);
        },
        { immediate: true },
    );

    isOpen = true;

    return { entries, generation, arrivedIds };
}
