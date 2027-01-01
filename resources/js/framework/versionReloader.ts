import { ref } from "vue";
import { keepStored, readStored } from "@shared/browserStorage";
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
 * A field whose words only change what the page shows, such as a search or a filter.
 */
const SEARCH_FIELD = "[data-search-field], [data-menu-search], [type='search']";

/**
 * What a reload would lose besides typed text, such as a file the browser does not keep.
 */
const UNSAVED = "[data-unsaved]";

/**
 * Something that is being sent and would start again after a reload, such as the files of a message.
 */
const ON_ITS_WAY = "[data-on-its-way]";

/** A window over the page, which a reload would close. */
const DIALOG = "[role='dialog'], [role='alertdialog'], dialog[open]";

/** Where the tab keeps the update it last loaded anew for, so it does so once. */
const LOADED_FOR = "page-loaded-for-update";

type TextField = HTMLInputElement | HTMLTextAreaElement;

/**
 * Loads the open page anew once the server runs another version. Inertia does so for a pressed link alone and drops the
 * answer of a background reload, so an open page would show its last values forever. A page with something a reload
 * loses, such as text typed in a form, waits until that is sent or cleared.
 */
export class VersionReloader implements RouterMiddleware {
    /**
     * Whether the page waits with loading the new version, as a reload would lose something.
     */
    readonly unsaved = ref(false);

    private isPlanned = false;

    private update: string | null = null;

    private readonly backgroundAddresses = new Set<string>();

    private lastTypedAt = 0;

    private readonly typedFields = new Set<HTMLElement>();

    handlers(): RouterHandlers {
        return {
            before: ({ visit }) => this.noteVisit(visit),
            location: ({ url, versionChange }) => this.noteLocation(url, versionChange),
        };
    }

    /**
     * Notes each field someone types in, so the page knows what would be lost.
     */
    watchTyping(): void {
        document.addEventListener("input", (event) => this.noteTyped(event), { capture: true });
    }

    /**
     * Loads the page anew after an update of the journal, once for each update, as soon as nothing is lost by it.
     */
    reloadAfterUpdate(update: string): void {
        if (readStored("session", LOADED_FOR) === update) return;

        this.update = update;
        this.plan();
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
        return [...this.typedFields].some(isUnsaved) || document.querySelector(UNSAVED) !== null;
    }

    private noteTyped({ target }: Event): void {
        if (target instanceof HTMLElement) this.typedFields.add(target);

        this.lastTypedAt = Date.now();
    }

    /**
     * Notes which addresses are read in the background: nothing loads those anew when they find another version.
     */
    private noteVisit({ url, async, prefetch }: { url: URL; async: boolean; prefetch: boolean }): void {
        if (prefetch) return;

        if (async) this.backgroundAddresses.add(addressOf(url));
        else this.backgroundAddresses.delete(addressOf(url));
    }

    /**
     * A pressed link to another address loads it anew by itself; the open page is loaded again for everything else.
     */
    private noteLocation(url: URL, isVersionChange: boolean): void {
        if (!isVersionChange || this.isLeftToInertia(url)) return;

        this.plan();
    }

    private plan(): void {
        if (this.isPlanned) return;

        this.isPlanned = true;
        this.reloadOnceNothingIsLost();
    }

    private isLeftToInertia(url: URL): boolean {
        const address = addressOf(url);

        return address !== addressOf(new URL(window.location.href)) && !this.backgroundAddresses.has(address);
    }

    private reloadOnceNothingIsLost(): void {
        this.unsaved.value = this.holdsUnsaved();

        if (this.unsaved.value || this.isBusy()) {
            window.setTimeout(() => this.reloadOnceNothingIsLost(), RETRY_MILLISECONDS);
        } else {
            this.isPlanned = false;
            if (this.update !== null) keepStored("session", LOADED_FOR, this.update);
            this.reload();
        }
    }

    /**
     * Whether nobody looks at the page, or someone types, sends, selects or has a window open, which only takes a while
     * longer.
     */
    private isBusy(): boolean {
        const isTyping = Date.now() - this.lastTypedAt < TYPING_MILLISECONDS;

        const isSelecting = String(window.getSelection() ?? "") !== "";

        return (
            document.hidden || isTyping || isSelecting || document.querySelector(`${ON_ITS_WAY}, ${DIALOG}`) !== null
        );
    }
}

/**
 * The path and query of the address, the query in one order, as the server may give it back in another.
 */
function addressOf(url: URL): string {
    const fields = url.search.slice(1).split("&").filter(Boolean);
    const ordered = fields.toSorted((left, right) => {
        const key = queryKey(left);
        const other = queryKey(right);

        return key < other ? -1 : Number(key > other);
    });

    return `${url.pathname}?${ordered.join("&")}`;
}

/** The part of an encoded query field that determines its order, including for repeated fields. */
function queryKey(field: string): string {
    return field.split("=", 1)[0] ?? "";
}

/**
 * Whether a reload would lose what stands in the field.
 */
function isUnsaved(field: HTMLElement): boolean {
    const isKept = field.closest(`${KEPT_DRAFT}, ${SEARCH_FIELD}`) !== null;

    return field.isConnected && !isKept && textOf(field).trim() !== "";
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
