import { router } from "@inertiajs/vue3";
import { computed, ref, type Ref } from "vue";
import { index, show } from "@generated/routes/chats";
import { keepStoredJson, readStoredJson } from "@shared/browserStorage";
import type { WindowPosition } from "@components/layout/FloatingWindow.vue";
import { freePosition } from "../components/open/windowPositions";

/** A chat this browser tab keeps open over every page, and how it stands; never a message of it. */
export type OpenChatWindow = {
    key: string;
    isMinimised: boolean;
    position: WindowPosition;
    /** The higher, the later it came to the front. */
    level: number;
};

const STORAGE_KEY = "chat.open-chats";

const MOST_OPEN = 3;

const windows: Ref<OpenChatWindow[]> = ref(readStoredJson("session", STORAGE_KEY, windowsOf) ?? []);

const isChooserOpen = ref(false);

/** The chat a panel of the page shows now, which no window shows beside it; null while none does. */
const panelKey = ref<string | null>(null);

/** The chat the viewer opened last, until its window took the focus. */
const justOpened = ref<string | null>(null);

const frontKey = computed(() => shownWindows().toSorted(byLevel).at(-1)?.key ?? null);

/**
 * The chats this browser tab keeps open over every page, at most three: opening a fourth closes the one that is longest
 * out of sight. They stand where they stood as the viewer goes on or loads the page again.
 */
export function useOpenChats() {
    return {
        windows,
        frontKey,
        panelKey,
        isChooserOpen,
        justOpened,
        isOpen,
        open,
        undock,
        minimise,
        close,
        move,
        bringToFront,
        holdInPanel,
    };
}

function isOpen(key: string): boolean {
    return windows.value.some((window) => window.key === key);
}

/** Says which chat a panel of the page shows, or with null that it shows none any more. */
function holdInPanel(key: string | null): void {
    panelKey.value = key;
}

/** Opens the chat, or brings it to the front when it stands open already. */
function open(key: string): void {
    justOpened.value = key;

    if (isOpen(key)) return change(key, { isMinimised: false, level: nextLevel() });

    const longestAway = windows.value.toSorted(byLevel).slice(0, Math.max(0, windows.value.length - MOST_OPEN + 1));
    const others = windows.value.filter((window) => !longestAway.includes(window));
    const position = freePosition(others.filter(isShown).map((window) => window.position));

    keep([...others, { key, isMinimised: false, position, level: nextLevel() }]);
}

/** Opens the chat over the page; from its own page, where no window of it shows, the viewer goes to the list of chats. */
function undock(key: string): void {
    open(key);

    if (window.location.pathname === show.url(key)) router.visit(index.url());
}

function minimise(key: string): void {
    change(key, { isMinimised: true });
}

function close(key: string): void {
    keep(windows.value.filter((window) => window.key !== key));
}

function move(key: string, position: WindowPosition): void {
    change(key, { position });
}

function bringToFront(key: string): void {
    if (frontKey.value !== key) change(key, { level: nextLevel() });
}

function change(key: string, changed: Partial<OpenChatWindow>): void {
    keep(windows.value.map((window) => (window.key === key ? { ...window, ...changed } : window)));
}

function keep(changed: OpenChatWindow[]): void {
    windows.value = changed;
    keepStoredJson("session", STORAGE_KEY, changed);
}

function nextLevel(): number {
    return Math.max(0, ...windows.value.map(({ level }) => level)) + 1;
}

function shownWindows(): OpenChatWindow[] {
    return windows.value.filter(isShown);
}

function isShown(window: OpenChatWindow): boolean {
    return !window.isMinimised;
}

function byLevel(one: OpenChatWindow, other: OpenChatWindow): number {
    return one.level - other.level;
}

function windowsOf(decoded: unknown): OpenChatWindow[] | null {
    return Array.isArray(decoded) ? (decoded as OpenChatWindow[]).slice(0, MOST_OPEN) : null;
}
