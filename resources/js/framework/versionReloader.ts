import { ref } from "vue";
import type { RouterHandlers, RouterMiddleware } from "./routerMiddleware";

/**
 * How long a page that holds typed text waits before it looks again whether it can be loaded anew, in milliseconds.
 */
const RETRY_MILLISECONDS = 1000;

/**
 * How long after the last key a page is loaded anew, so nobody loses the caret in the middle of a word, in milliseconds.
 */
const TYPING_MILLISECONDS = 5000;

/**
 * A field whose words the page puts back after a reload, such as the message box of a chat.
 */
const KEPT_DRAFT = "[data-draft-kept]";

/**
 * What a reload would lose besides typed text, such as a file that was added to a message.
 */
const UNSAVED = "[data-unsaved]";

type TextField = HTMLInputElement | HTMLTextAreaElement;

/**
 * Loads the open page anew once the server runs another version. Inertia does so for a pressed link alone and drops the
 * answer of a background reload, so an open page would show its last values forever. A page with something a reload
 * loses, such as text typed in a form, waits until that is sent or cleared.
 */
export class VersionReloader implements RouterMiddleware {
    /**
     * Whether the page waits with loading the new version for what a reload would lose.
     */
    readonly isWaiting = ref(false);

    private isPlanned = false;

    private lastTypedAt = 0;

    private readonly typedFields = new Set<HTMLElement>();

    handlers(): RouterHandlers {
        return { location: ({ versionChange }) => this.noteLocation(versionChange) };
    }

    /**
     * Notes each field someone types in, so the page knows what would be lost.
     */
    watchTyping(): void {
        document.addEventListener("input", (event) => this.noteTyped(event), { capture: true });
    }

    /**
     * Loads the page anew at once, also when text was typed in it.
     */
    reload(): void {
        window.location.reload();
    }

    /**
     * Whether the page holds something that leaving it would lose, such as a comment someone is writing.
     */
    holdsUnsaved(): boolean {
        return this.hasTypedText() || document.querySelector(UNSAVED) !== null;
    }

    private noteTyped({ target }: Event): void {
        if (target instanceof HTMLElement) this.typedFields.add(target);

        this.lastTypedAt = Date.now();
    }

    private noteLocation(isVersionChange: boolean): void {
        if (!isVersionChange || this.isPlanned) return;

        this.isPlanned = true;
        this.reloadOnceNothingIsLost();
    }

    private reloadOnceNothingIsLost(): void {
        this.isWaiting.value = this.holdsUnsaved();

        if (this.isWaiting.value || this.isTyping()) {
            window.setTimeout(() => this.reloadOnceNothingIsLost(), RETRY_MILLISECONDS);
        } else {
            this.isPlanned = false;
            this.reload();
        }
    }

    private isTyping(): boolean {
        return Date.now() - this.lastTypedAt < TYPING_MILLISECONDS;
    }

    private hasTypedText(): boolean {
        return [...this.typedFields].some(
            (field) => field.isConnected && field.closest(KEPT_DRAFT) === null && textOf(field).trim() !== "",
        );
    }
}

/**
 * The text a field holds: its value, or what was written in an editable element.
 */
function textOf(field: HTMLElement): string {
    return isTextField(field) ? field.value : (field.textContent ?? "");
}

function isTextField(field: HTMLElement): field is TextField {
    return field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement;
}

/**
 * The page's way to the server's new version.
 */
export const versionReloader = new VersionReloader();
