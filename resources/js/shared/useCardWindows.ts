import { ref, type Ref } from "vue";
import type { WindowPosition } from "@components/layout/FloatingWindow.vue";
import { keepStoredJson, readStoredJson } from "@shared/browserStorage";

/** A card this browser tab shows as a window, and where it stood last. */
type CardWindow = { isOpen: boolean; position: WindowPosition };

const STORAGE_KEY = "child-card-windows";
const EDGE = 16;
const FIRST_SIZE = { width: 400, height: 480 };
const GAP = 8;

const windows: Ref<Record<string, CardWindow>> = ref(readStoredJson("session", STORAGE_KEY, windowsOf) ?? {});

/**
 * The cards open as a window, kept for this browser tab: one stays open while the viewer goes to another chat, and comes
 * back where it stood.
 */
export function useCardWindows() {
    return { isOpen, positionOf, setOpen, move };
}

function isOpen(key: string): boolean {
    return windows.value[key]?.isOpen === true;
}

function positionOf(key: string): WindowPosition {
    return windows.value[key]?.position ?? firstPositionOf(key);
}

function setOpen(key: string, isNowOpen: boolean): void {
    keep(key, { isOpen: isNowOpen, position: positionOf(key) });
}

function move(key: string, position: WindowPosition): void {
    keep(key, { isOpen: isOpen(key), position });
}

function keep(key: string, changed: CardWindow): void {
    windows.value = { ...windows.value, [key]: changed };
    keepStoredJson("session", STORAGE_KEY, windows.value);
}

/** Under its button at the right end of the bar, also when a notice above moves the bar down. */
function firstPositionOf(key: string): WindowPosition {
    const button = document.querySelector(`[data-child-card="${key}"]`);
    const bottom = button?.getBoundingClientRect().bottom ?? EDGE;

    return { ...FIRST_SIZE, left: window.innerWidth - FIRST_SIZE.width - EDGE, top: bottom + GAP };
}

function windowsOf(decoded: unknown): Record<string, CardWindow> | null {
    return typeof decoded === "object" ? (decoded as Record<string, CardWindow> | null) : null;
}
