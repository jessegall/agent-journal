import { ref, type Ref } from "vue";
import { keepStoredJson, readStoredJson } from "@shared/browserStorage";
import { onPurge } from "@shared/protectedView";
import type { WindowPosition } from "@components/layout/FloatingWindow.vue";

/** A docked card this tab shows as a window: its key and its position, never its content. */
export type FloatingDockItem = {
    key: string;
    position: WindowPosition;
};

const STORAGE_KEY = "chat.floating-dock-items";

const MOST_WINDOWS = 6;

const FIRST_POSITION: WindowPosition = { left: 96, top: 96, width: 360, height: 260 };

const POSITION_STEP = 24;

const floating: Ref<FloatingDockItem[]> = ref(storedItems());

const lastUndocked: Ref<string | null> = ref(null);

onPurge(forgetAll);

/**
 * The docked cards this tab floats as windows, kept for this tab only and at most six: undock one, dock it back, and
 * move it.
 */
export function useFloatingDockItems() {
    return {
        floating,
        lastUndocked,
        keepOnly,
        isFloating,
        canUndock,
        undock,
        dockBack,
        move,
    };
}

function isFloating(key: string): boolean {
    return floating.value.some((item) => item.key === key);
}

function canUndock(): boolean {
    return floating.value.length < MOST_WINDOWS;
}

function undock(key: string): void {
    if (isFloating(key) || !canUndock()) return;

    const offset = floating.value.length * POSITION_STEP;
    const position = { ...FIRST_POSITION, left: FIRST_POSITION.left + offset, top: FIRST_POSITION.top + offset };

    lastUndocked.value = key;
    keep([...floating.value, { key, position }]);
}

function dockBack(key: string): void {
    keep(floating.value.filter((item) => item.key !== key));
}

function move(key: string, position: WindowPosition): void {
    keep(floating.value.map((item) => (item.key === key ? { key, position } : item)));
}

function keepOnly(keys: readonly string[]): void {
    keep(floating.value.filter((item) => keys.includes(item.key)));
}

function forgetAll(): void {
    keep([]);
}

function keep(items: FloatingDockItem[]): void {
    floating.value = items;
    keepStoredJson("session", STORAGE_KEY, items);
}

function storedItems(): FloatingDockItem[] {
    return readStoredJson("session", STORAGE_KEY, itemsOf) ?? [];
}

function itemsOf(decoded: unknown): FloatingDockItem[] | null {
    return Array.isArray(decoded) ? (decoded as FloatingDockItem[]).slice(0, MOST_WINDOWS) : null;
}
