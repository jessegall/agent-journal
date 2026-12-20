import { ref } from "vue";
import type { RouterHandlers, RouterMiddleware } from "./routerMiddleware";

/**
 * How long a page that holds typed text waits before it looks again whether it can be loaded anew, in milliseconds.
 */
const RETRY_MILLISECONDS = 1000;

type TextField = HTMLInputElement | HTMLTextAreaElement;

/**
 * Loads the open page anew once the server runs another version. Inertia does so for a pressed link alone and drops the
 * answer of a background reload, so an open page would show its last values forever. A page with text someone typed
 * waits until that text is sent or cleared.
 */
export class VersionReloader implements RouterMiddleware {
    /**
     * Whether the page waits with loading the new version for the text typed in it.
     */
    readonly isWaiting = ref(false);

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

    private noteTyped({ target }: Event): void {
        if (target instanceof HTMLElement) this.typedFields.add(target);
    }

    private noteLocation(isVersionChange: boolean): void {
        if (isVersionChange && !this.isWaiting.value) this.reloadWhenUntyped();
    }

    private reloadWhenUntyped(): void {
        this.isWaiting.value = this.hasTypedText();

        if (this.isWaiting.value) {
            window.setTimeout(() => this.reloadWhenUntyped(), RETRY_MILLISECONDS);
        } else {
            this.reload();
        }
    }

    private hasTypedText(): boolean {
        return [...this.typedFields].some((field) => field.isConnected && textOf(field).trim() !== "");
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
