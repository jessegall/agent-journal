import { readonly, ref } from "vue";
import { takesEscape } from "@shared/isCovered";
import { openPopovers } from "@shared/openPopovers";

/**
 * One part of the page filling the window, with the browser in full screen where it can be. Escape ends it once nothing
 * lies open over it, and so does the browser leaving full screen by itself or the page going to another address.
 */
const isFullScreen = ref(false);
const token = Symbol("full-screen");
let path = "";
let isAsked = false;

/** Whether a part of the page fills the window now, to leave out what stands around it. */
export function useFullScreen() {
    return { isFullScreen: readonly(isFullScreen), enterFullScreen, leaveFullScreen };
}

/** Turns the browser's full screen on, or off while it is on. */
export function toggleBrowserFullScreen(): void {
    if (document.fullscreenElement) void document.exitFullscreen();
    else void askBrowserFullScreen();
}

/** Asks the browser for full screen; a browser that can't or won't leaves the page as it is. */
async function askBrowserFullScreen(): Promise<void> {
    try {
        await document.documentElement.requestFullscreen?.();
    } catch {
        return;
    }
}

function enterFullScreen(): void {
    if (isFullScreen.value) return;

    isFullScreen.value = true;
    path = window.location.pathname;
    openPopovers.add(token);
    window.addEventListener("keydown", pressEscape, true);
    document.addEventListener("inertia:navigate", leaveWithPage);
    document.addEventListener("fullscreenchange", followBrowser);
    isAsked = !document.fullscreenElement;

    if (isAsked) void fillScreen();
}

async function fillScreen(): Promise<void> {
    await askBrowserFullScreen();

    // The browser may answer after full screen was left again.
    if (!isFullScreen.value && document.fullscreenElement) void document.exitFullscreen();
}

function leaveFullScreen(): void {
    if (!isFullScreen.value) return;

    isFullScreen.value = false;
    openPopovers.remove(token);
    window.removeEventListener("keydown", pressEscape, true);
    document.removeEventListener("inertia:navigate", leaveWithPage);
    document.removeEventListener("fullscreenchange", followBrowser);

    if (isAsked && document.fullscreenElement) void document.exitFullscreen();
}

/** Whether Escape from the element is for something opened after full screen, or for a dialog or menu. */
function isUnderneath(from: EventTarget | null): boolean {
    return !openPopovers.isTopmost(token) || takesEscape(from instanceof Element ? from : document.body);
}

function pressEscape(event: KeyboardEvent): void {
    if (event.key !== "Escape" || isUnderneath(event.target)) return;

    event.preventDefault();
    event.stopPropagation();
    leaveFullScreen();
}

/** The browser takes Escape for itself, so with something open over the page that stays filled until it is closed. */
function followBrowser(): void {
    if (!document.fullscreenElement && !isUnderneath(document.activeElement)) leaveFullScreen();
}

function leaveWithPage(): void {
    if (window.location.pathname !== path) leaveFullScreen();
}
