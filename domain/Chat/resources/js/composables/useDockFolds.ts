import { computed, ref, type Ref, type WritableComputedRef } from "vue";
import { keepStoredJson, readStoredJson } from "@shared/browserStorage";
import type { DockItemData } from "@generated/types/chat";
import { waitsForViewer } from "../components/dock/dockCards";

const CARDS_KEY = "chat.dock.open-cards";

const DOCKS_KEY = "chat.dock.collapsed-docks";

const WINDOWS_KEY = "chat.dock.open-in-windows";

const MOST_KEPT = 200;

const openCards: Ref<string[]> = ref(readStoredJson("local", CARDS_KEY, keysOf) ?? []);

const foldedRows: Ref<Record<string, FoldedRow>> = ref(readStoredJson("local", DOCKS_KEY, rowsOf) ?? {});

const openWindowDocks: Ref<string[]> = ref(readStoredJson("local", WINDOWS_KEY, keysOf) ?? []);

/**
 * What the viewer folded away: the cards shown up to then, those folded one by one since with the time each was shown,
 * and the folded cards that wait for the viewer.
 */
interface FoldedRow {
    at: string;
    cards: Record<string, string>;
    asking: string[];
}

window.addEventListener("storage", followOtherTab);

/**
 * For each chat, the cards the viewer folded into the dock's row in this browser: a card shown since then, or one that
 * asks for the viewer since then, stands outside the row.
 */
export function useDockFolds() {
    return {
        isInRow,
        foldDock,
        foldCard,
        openDock,
        forgetAnswered,
    };
}

/**
 * The same for a chat in a window over a page, which has little room: its dock starts folded, takes each new card into
 * its row, and is open only in the chats where it was opened.
 */
export function useWindowDockFolds() {
    return {
        isInRow: (chatKey: string): boolean => !openWindowDocks.value.includes(chatKey),
        foldDock: (chatKey: string): void => setWindowDockOpen(chatKey, false),
        foldCard: (): void => undefined,
        openDock: (chatKey: string): void => setWindowDockOpen(chatKey, true),
        forgetAnswered: (): void => undefined,
    };
}

/**
 * The folds of the dock where it is shown: in a window over a page, or in the page itself.
 */
export function useHostDockFolds(isWindow: boolean) {
    return isWindow ? useWindowDockFolds() : useDockFolds();
}

/**
 * Whether the docked card is open in this browser, which setting it opens or collapses; every card starts collapsed.
 */
export function useDockCardOpen(key: () => string): WritableComputedRef<boolean> {
    return computed({
        get: () => openCards.value.includes(key()),
        set: (isOpen: boolean) => setCardOpen(key(), isOpen),
    });
}

/** Opens the docked card in this browser. */
export function openDockCard(key: string): void {
    setCardOpen(key, true);
}

function setWindowDockOpen(chatKey: string, isOpen: boolean): void {
    const others = openWindowDocks.value.filter((kept) => kept !== chatKey);
    const docks = isOpen ? [...others, chatKey] : others;

    openWindowDocks.value = docks.slice(-MOST_KEPT);
    keepStoredJson("local", WINDOWS_KEY, openWindowDocks.value);
}

function setCardOpen(key: string, isOpen: boolean): void {
    const others = openCards.value.filter((kept) => kept !== key);
    const cards = isOpen ? [...others, key] : others;

    openCards.value = cards.slice(-MOST_KEPT);
    keepStoredJson("local", CARDS_KEY, openCards.value);
}

function isInRow(chatKey: string, item: DockItemData): boolean {
    const row = foldedRows.value[chatKey];

    if (!row) return false;

    if (waitsForViewer(item) && !row.asking.includes(item.key)) return false;

    return item.shownAt <= (row.cards[item.key] ?? row.at);
}

function foldDock(chatKey: string, items: readonly DockItemData[]): void {
    const at = items.map((item) => item.shownAt).reduce((newest, shownAt) => (shownAt > newest ? shownAt : newest), "");
    const asking = items.filter(waitsForViewer).map((item) => item.key);

    keepRows({ ...foldedRows.value, [chatKey]: { at, cards: {}, asking } });
}

function foldCard(chatKey: string, item: DockItemData): void {
    const row = foldedRows.value[chatKey];

    if (!row) return;

    const others = row.asking.filter((key) => key !== item.key);
    const asking = waitsForViewer(item) ? [...others, item.key] : others;
    const cards = { ...row.cards, [item.key]: item.shownAt };

    keepRows({ ...foldedRows.value, [chatKey]: { ...row, cards, asking } });
}

function forgetAnswered(chatKey: string, items: readonly DockItemData[]): void {
    const row = foldedRows.value[chatKey];
    const answered = items.filter((item) => !waitsForViewer(item)).map((item) => item.key);

    if (!row?.asking.some((key) => answered.includes(key))) return;

    const asking = row.asking.filter((key) => !answered.includes(key));

    keepRows({ ...foldedRows.value, [chatKey]: { ...row, asking } });
}

function openDock(chatKey: string): void {
    keepRows(Object.fromEntries(Object.entries(foldedRows.value).filter(([kept]) => kept !== chatKey)));
}

function keepRows(rows: Record<string, FoldedRow>): void {
    foldedRows.value = rows;
    keepStoredJson("local", DOCKS_KEY, rows);
}

function followOtherTab({ key }: StorageEvent): void {
    if (key === DOCKS_KEY) foldedRows.value = readStoredJson("local", DOCKS_KEY, rowsOf) ?? {};

    if (key === CARDS_KEY) openCards.value = readStoredJson("local", CARDS_KEY, keysOf) ?? [];
}

function keysOf(decoded: unknown): string[] | null {
    return Array.isArray(decoded) ? decoded.filter((key): key is string => typeof key === "string") : null;
}

function rowsOf(decoded: unknown): Record<string, FoldedRow> | null {
    if (typeof decoded !== "object" || decoded === null) return null;

    return Object.fromEntries(Object.entries(decoded).filter(([, row]) => isFoldedRow(row)));
}

function isFoldedRow(row: unknown): row is FoldedRow {
    return typeof row === "object" && row !== null && "at" in row && "cards" in row && "asking" in row;
}
