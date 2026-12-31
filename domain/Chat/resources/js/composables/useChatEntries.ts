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
import type { GlobalEvent, HttpRequestConfig } from "@inertiajs/core";
import { CHANGES } from "@shared/actionChanges";
import { isRemoved } from "@shared/askedActions";
import { reloadAutomatically, requestedNames } from "@shared/automaticRequests";
import { CHILD_PAGE } from "@shared/childPage";
import { liveReloads } from "@shared/liveReloadQueue";
import { useViewerEvent } from "@shared/useViewerEvent";
import {
    isMessage,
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

/** The values of the agent that a broadcast brings whole, so a page that missed one never gets it. */
const SENT_VALUES = ["agentBar", "agentTurn", "agentText", "agentUsage"] as const;

/** How many lines of other chats are kept for the page of one that is on its way. */
const LINES_ELSEWHERE_LIMIT = 100;

/** What the tab's channel gets each time it listens, the first time and after a lost connection. */
const LISTENING = ".pusher:subscription_succeeded";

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
        entries.value.filter((entry) => !isRemoved(entry.id)),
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
    // The last entry shown when one may have been missed, as steps that come after it hide what is lacking before them.
    let wholeUntil: string | undefined;
    // The steps that came by themselves since the newest entries were last asked for, which that read may not know.
    let newSteps: SavedEntry[] = [];
    // The agents that got, read or answered a message to several since then, which that read may not know either.
    let newReceivers: ShownReceiver[] = [];
    // The lines sent of other chats since a page was last asked for: it may be read before a line and shown after it.
    let linesElsewhere: Required<Pick<StepShown, "inboxId" | "entry">>[] = [];
    const noteRead = useReadLines(() => chatKey);
    // One that a whole read did not bring either has nothing to show, so it is never asked for again.
    const askedIds = new Set<string>();

    function startWith(items: readonly SavedEntry[], reachesEnd: boolean, cursor: string): void {
        arrivedIds.value = new Set();
        entries.value = [...items];
        isAtEnd.value = reachesEnd;
        changeCursor = cursor;
        wholeUntil = undefined;
    }

    // Inertia hands the pages read before along with a new one, so only what is new in them is joined.
    function takePage(list: ChatEntryListData): void {
        const items = list.items.map((entry) => toRaw(entry));
        const isDifferentChat = list.chatKey !== chatKey;
        const page = { ...list, items: items.filter((entry) => !readItems.has(entry)) };
        const joined = isDifferentChat ? null : joinEntries(entries.value, page, wholeUntil);

        chatKey = list.chatKey;
        readItems = new Set(items);

        if (joined === null) {
            if (!isDifferentChat) generation.value += 1;
            newSteps = [];
            startWith(items, list.isAtEnd, list.changeCursor);

            if (isDifferentChat) takeLinesSince(items.at(-1)?.position ?? "");

            return;
        }

        entries.value = joined;
        isAtEnd.value ||= list.isAtEnd;
    }

    // When entries are missing between the shown ones and the changes, the server sent the whole newest page.
    function takeNewest(changes: ChatEntryChangesData): void {
        if (changes.chatKey !== chatKey || !isAtEnd.value) return;

        const joined = joinChanges(entries.value, changes, wholeUntil);

        if (joined !== null) {
            showWithArrivals(withArrived(joined, changes));
            changeCursor = changes.changeCursor;
            wholeUntil = undefined;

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
        if (inboxId !== chatKey) {
            if (entry !== undefined && !isWindow) keepElsewhere({ inboxId, entry });

            return;
        }

        const id = entry?.id ?? entryId;
        const held = entries.value.find((shown) => shown.id === id);

        if (entry === undefined) {
            if (held?.type === "card") readEntriesAround(nameOf("entries"), held.position);
            else if (isAtEnd.value) readMissed();

            return;
        }

        if (held === undefined && (!isAtEnd.value || isBeforeShown(entry))) return;

        newSteps = joinStep(newSteps, entry);
        showWithArrivals(joinStep(entries.value, entry));
    }

    function keepElsewhere(line: (typeof linesElsewhere)[number]): void {
        linesElsewhere = [...linesElsewhere, line].slice(-LINES_ELSEWHERE_LIMIT);
    }

    // The page of another chat holds every line up to its last one; what was sent after that is added to it.
    function takeLinesSince(position: string): void {
        const lines = linesElsewhere.filter(({ inboxId, entry }) => inboxId === chatKey && entry.position > position);

        linesElsewhere = linesElsewhere.filter(({ inboxId }) => inboxId !== chatKey);
        lines.forEach(({ inboxId, entry }) =>
            isMessage(entry) ? takeMessage({ inboxId, entry }) : takeStep({ inboxId, entry }),
        );
    }

    function readMissed(): void {
        noteMissing();
        liveReloads.gather([newestName]);
    }

    function noteMissing(): void {
        wholeUntil ??= entries.value.at(-1)?.position;
    }

    // What was sent before the tab listened never came, and a step is sent only once.
    function takeListening(): void {
        liveReloads.gather(SENT_VALUES.map(nameOf));

        if (isAtEnd.value) readMissed();
    }

    // The read of a line that comes without its words waits until somebody looks, while the steps go on.
    function noteUnread({ detail }: GlobalEvent<"live">): void {
        if (document.hidden && detail.props.includes(newestName)) noteMissing();
    }

    // Joining an entry above those read would leave a gap, so the page takes it when it scrolls there.
    function isBeforeShown({ position }: SavedEntry): boolean {
        const first = entries.value[0];

        return first !== undefined && position < first.position;
    }

    // A reply the viewer missed counts as read once it stood on the screen; any other line once it is here.
    function takeMessage(shown: Pick<MessageShown, "inboxId" | "entry">): void {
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

    // The page that is asked for now holds every line sent before, but for those deleted since.
    function forgetElsewhere(config: HttpRequestConfig): HttpRequestConfig {
        const names = requestedNames(config);
        const opensPage = names.length === 0 ? Boolean(config.headers?.["X-Inertia"]) : names.includes(CHILD_PAGE);

        if (opensPage) linesElsewhere = [];

        return config;
    }

    function withChangeCursor(config: HttpRequestConfig): HttpRequestConfig {
        if (!readsNewest(config)) return config;

        // An action may start while a read is on its way, whose answer does not know those either.
        if (requestedNames(config).includes(newestName) || !liveReloads.isLoading(newestName)) {
            newSteps = [];
            newReceivers = [];
        }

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
    onScopeDispose(http.onRequest(forgetElsewhere));
    onScopeDispose(router.on("live", noteUnread));
    useViewerEvent(LISTENING, takeListening);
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
