import { http, router } from "@inertiajs/vue3";
import {
    computed,
    onScopeDispose,
    ref,
    shallowRef,
    toRaw,
    watch,
    type ComputedRef,
    type Ref,
    type ShallowRef,
} from "vue";
import type { HttpRequestConfig } from "@inertiajs/core";
import { CHANGES } from "@shared/actionChanges";
import { isBeingDeleted, isDeletionAsked } from "@shared/askedActions";
import { reloadAutomatically, requestedNames } from "@shared/automaticRequests";
import { liveReloads } from "@shared/liveReloadQueue";
import { useViewerEvent } from "@shared/useViewerEvent";
import {
    joinChanges,
    joinEntries,
    joinReceiver,
    joinStep,
    joinSteps,
    lackedIds,
    type SavedEntry,
    type ShownReceiver,
} from "../chatEntries";
import { useConversationHost } from "../conversationHost";
import { DELIVERY_SHOWN, type DeliveryShown } from "../deliveryShown";
import { MESSAGE_SHOWN, type MessageShown } from "../messageShown";
import { readEntriesAround } from "./readEntriesAround";
import { useReadLines } from "./useReadLines";
import type { ChatEntryChangesData, ChatEntryListData, ChatMessageEntryData } from "@generated/types/chat";

/** What a page of a chat sends of its entries: the pages read so far, and what changed among the newest ones. */
interface ChatEntryProps {
    entries: ChatEntryListData;
    newestEntries?: ChatEntryChangesData | null;
}

/**
 * The header in which a read of the newest entries says how far the page holds them, so only what changed comes. A read
 * for several chats holds one for each, as each names its chat.
 */
export const CHANGE_CURSOR_HEADER = "Journal-Chat-Change-Cursor";

const STEP_SHOWN = ".ChatStepShown";

const RECEIVER_SHOWN = ".BulkReceiverShown";

/** A line that came by itself, such as a step an agent took; one too big to send is named by its id alone. */
type StepShown = { inboxId: string; entry?: SavedEntry; entryId?: string };

/**
 * The entries of one chat: the pages the reader scrolled to, joined with what changed since among the newest ones. The
 * generation goes up when a page replaced the others, the arrived ids are what others added since the chat was opened.
 */
export function useChatEntries(props: ChatEntryProps): {
    shownEntries: ComputedRef<SavedEntry[]>;
    generation: Ref<number>;
    arrivedIds: ShallowRef<ReadonlySet<string>>;
    isAtEnd: Ref<boolean>;
    changeMessage: (id: string, changed: Partial<ChatMessageEntryData>) => void;
} {
    const { isWindow, nameOf } = useConversationHost();
    const newestName = nameOf("newestEntries");
    const entries = shallowRef<SavedEntry[]>([]);
    const shownEntries = computed(() =>
        isDeletionAsked() ? entries.value.filter((entry) => !isBeingDeleted(entry.id)) : entries.value,
    );
    const generation = ref(0);
    const arrivedIds = shallowRef<ReadonlySet<string>>(new Set());
    let isOpen = false;
    let chatKey: string | null = null;
    const isAtEnd = ref(false);
    let isWaiting = false;
    let readItems: ReadonlySet<SavedEntry> = new Set();
    // How far the entries shown hold the chat; a page joined later never moves it on, as it holds only its own part.
    let changeCursor: string | null = null;
    // The steps that came by themselves since the newest entries were last asked for, which that read may not know.
    let newSteps: SavedEntry[] = [];
    // The agents that got, read or answered a message to several since then, which that read may not know either.
    let newReceivers: ShownReceiver[] = [];
    const noteRead = useReadLines(() => chatKey);
    // One that a whole read did not bring either has nothing to show, so it is never asked for again.
    const askedIds = new Set<string>();

    function startWith(items: readonly SavedEntry[], reachesEnd: boolean, cursor: string): void {
        arrivedIds.value = new Set();
        entries.value = [...items];
        isAtEnd.value = reachesEnd;
        changeCursor = cursor;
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
            newSteps = [];
            startWith(items, list.isAtEnd, list.changeCursor);

            return;
        }

        entries.value = joined;
        isAtEnd.value ||= list.isAtEnd;
    }

    // When entries are missing between the shown ones and the changes, the server sent the whole newest page.
    function takeNewest(changes: ChatEntryChangesData): void {
        if (changes.chatKey !== chatKey || !isAtEnd.value) return;

        const joined = joinChanges(entries.value, changes);

        if (joined !== null) {
            showWithArrivals(withArrived(joined, changes));
            changeCursor = changes.changeCursor;

            readLacked(changes);

            return;
        }

        generation.value += 1;
        startWith(withArrived(changes.items, changes), true, changes.changeCursor);
    }

    // The entries that were read, with what came by itself while the read was on its way.
    function withArrived(read: readonly SavedEntry[], { previousPosition }: ChatEntryChangesData): SavedEntry[] {
        return newReceivers.reduce(joinReceiver, joinSteps(read, newSteps, previousPosition));
    }

    function showWithArrivals(joined: SavedEntry[]): void {
        const arrivals = arrivalsIn(joined);

        if (arrivals.length > 0) arrivedIds.value = new Set([...arrivedIds.value, ...arrivals]);

        entries.value = joined;
    }

    // A card the page holds changes wherever it stands; any other line counts only at the end of the chat.
    function takeStep({ inboxId, entry, entryId }: StepShown): void {
        if (inboxId !== chatKey) return;

        const id = entry?.id ?? entryId;
        const held = entries.value.find((shown) => shown.id === id);

        if (entry === undefined) {
            if (held?.type === "card") readEntriesAround(nameOf("entries"), held.position);
            else if (isAtEnd.value) liveReloads.gather([newestName]);

            return;
        }

        if (held === undefined && (!isAtEnd.value || isBeforeShown(entry))) return;

        newSteps = joinStep(newSteps, entry);
        showWithArrivals(joinStep(entries.value, entry));
    }

    // Joining an entry above those read would leave a gap, so the page takes it when it scrolls there.
    function isBeforeShown({ position }: SavedEntry): boolean {
        const first = entries.value[0];

        return first !== undefined && position < first.position;
    }

    // A reply the viewer missed counts as read once it stood on the screen; any other line once it is here.
    function takeMessage(shown: MessageShown): void {
        takeStep(shown);

        if (!shown.entry || shown.entry.isMissed) return;

        if (entries.value.includes(shown.entry)) noteRead(shown.entry.id);
    }

    // Without a cursor the server sends the whole newest page.
    function readLacked(changes: ChatEntryChangesData): void {
        const ids = lackedIds(entries.value, changes).filter((id) => !askedIds.has(id));

        if (ids.length === 0) return;

        ids.forEach((id) => askedIds.add(id));
        changeCursor = null;
        reloadAutomatically({ only: [newestName] });
    }

    // The answer to an action holds the newest entries of the page when it changed them.
    function readsNewest(config: HttpRequestConfig): boolean {
        const names = requestedNames(config);

        return names.includes(newestName) || (!isWindow && names.includes(CHANGES));
    }

    function withChangeCursor(config: HttpRequestConfig): HttpRequestConfig {
        if (!readsNewest(config)) return config;

        newSteps = [];
        newReceivers = [];

        if (changeCursor === null) return config;

        const cursors = [config.headers?.[CHANGE_CURSOR_HEADER], changeCursor].filter(Boolean).join(",");

        return { ...config, headers: { ...config.headers, [CHANGE_CURSOR_HEADER]: cursors } };
    }

    function changeMessage(id: string, changed: Partial<ChatMessageEntryData>): void {
        entries.value = entries.value.map((entry) =>
            entry.type === "message" && entry.id === id ? { ...entry, ...changed } : entry,
        );
    }

    function takeDelivery({ inboxId, messageId, delivery, isReadByViewer }: DeliveryShown): void {
        if (inboxId === chatKey)
            changeMessage(messageId, isReadByViewer ? { delivery, isMissed: false } : { delivery });
    }

    function takeReceiver({ inboxId, ...shown }: ShownReceiver & { inboxId: string }): void {
        if (inboxId !== chatKey) return;

        newReceivers = [...newReceivers, shown];
        entries.value = joinReceiver(entries.value, shown);
    }

    // Inertia reads a live prop again only while the page holds it.
    function followEnd(): void {
        if (!isAtEnd.value && props.newestEntries !== undefined) {
            isWaiting = true;
            router.replaceProp(newestName, undefined);
        } else if (isAtEnd.value && isWaiting) {
            isWaiting = false;
            router.reload({ only: [newestName], preserveErrors: true });
        }
    }

    // What others added below the newest entry shown; your own message replaces the one shown while it was sent.
    function arrivalsIn(joined: SavedEntry[]): string[] {
        const newestShown = entries.value.at(-1);

        if (!isOpen || newestShown === undefined) return [];

        const below = joined.slice(joined.findLastIndex((entry) => entry.id === newestShown.id) + 1);

        return below.filter((entry) => !entry.isByViewer).map((entry) => entry.id);
    }

    onScopeDispose(http.onRequest(withChangeCursor));
    useViewerEvent<StepShown>(STEP_SHOWN, takeStep);
    useViewerEvent<MessageShown>(MESSAGE_SHOWN, takeMessage);
    useViewerEvent<DeliveryShown>(DELIVERY_SHOWN, takeDelivery);
    useViewerEvent<ShownReceiver & { inboxId: string }>(RECEIVER_SHOWN, takeReceiver);

    watch(() => props.entries, takePage, { immediate: true });
    watch(
        () => props.newestEntries,
        (list) => {
            if (list) takeNewest(list);
        },
        { immediate: true },
    );

    watch([isAtEnd, () => props.newestEntries], followEnd, { immediate: true, flush: "post" });

    isOpen = true;

    return { shownEntries, generation, arrivedIds, isAtEnd, changeMessage };
}
