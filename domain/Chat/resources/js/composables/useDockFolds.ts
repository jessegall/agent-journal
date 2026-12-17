import { computed, ref, type Ref, type WritableComputedRef } from "vue";
import { keepStoredJson, readStoredJson } from "@shared/browserStorage";
import { onPurge } from "@shared/protectedView";

const CARDS_KEY = "chat.dock.collapsed-cards";

const DOCKS_KEY = "chat.dock.collapsed-docks";

const MOST_KEPT = 200;

const collapsedCards: Ref<string[]> = ref(readStoredJson("local", CARDS_KEY, keysOf) ?? []);

const collapsedDocks: Ref<Record<string, string[]>> = ref(readStoredJson("local", DOCKS_KEY, docksOf) ?? {});

onPurge(forgetAll);

/**
 * Which docked cards are collapsed in this browser, and, for each chat whose dock is collapsed, the cards it was
 * collapsed with: a card docked since then opens the dock again.
 */
export function useDockFolds() {
    return {
        isCardCollapsed,
        setCardCollapsed,
        isDockCollapsed,
        collapseDock,
        openDock,
    };
}

/**
 * Whether the docked card is open in this browser, which setting it collapses or opens.
 */
export function useDockCardOpen(key: () => string): WritableComputedRef<boolean> {
    return computed({
        get: () => !isCardCollapsed(key()),
        set: (isOpen: boolean) => setCardCollapsed(key(), !isOpen),
    });
}

function isCardCollapsed(key: string): boolean {
    return collapsedCards.value.includes(key);
}

function setCardCollapsed(key: string, isCollapsed: boolean): void {
    const others = collapsedCards.value.filter((kept) => kept !== key);
    const cards = isCollapsed ? [...others, key] : others;

    collapsedCards.value = cards.slice(-MOST_KEPT);
    keepStoredJson("local", CARDS_KEY, collapsedCards.value);
}

function isDockCollapsed(chatKey: string, itemKeys: readonly string[]): boolean {
    const collapsedWith = collapsedDocks.value[chatKey];

    return collapsedWith !== undefined && itemKeys.every((key) => collapsedWith.includes(key));
}

function collapseDock(chatKey: string, itemKeys: readonly string[]): void {
    keepDocks({ ...collapsedDocks.value, [chatKey]: [...itemKeys] });
}

function openDock(chatKey: string): void {
    keepDocks(Object.fromEntries(Object.entries(collapsedDocks.value).filter(([kept]) => kept !== chatKey)));
}

function forgetAll(): void {
    collapsedCards.value = [];
    keepDocks({});
    keepStoredJson("local", CARDS_KEY, []);
}

function keepDocks(docks: Record<string, string[]>): void {
    collapsedDocks.value = docks;
    keepStoredJson("local", DOCKS_KEY, docks);
}

function keysOf(decoded: unknown): string[] | null {
    return Array.isArray(decoded) ? decoded.filter((key): key is string => typeof key === "string") : null;
}

function docksOf(decoded: unknown): Record<string, string[]> | null {
    return typeof decoded === "object" && decoded !== null && !Array.isArray(decoded)
        ? (decoded as Record<string, string[]>)
        : null;
}
