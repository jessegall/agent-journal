import { router } from "@inertiajs/vue3";
import { nextTick, onBeforeUnmount, onMounted, ref, type Ref } from "vue";
import { reloadProps } from "@shared/partialReloads";
import { PHONE_WIDTH } from "@/composables/useSidebar";
import { show as chatPage } from "@generated/routes/chats";
import { useConversationHost } from "../conversationHost";

const PARAMETER = "message";
const LIT_FOR = 1600;

/** Puts the message in the middle of the chat: false when the page does not hold it. */
type ScrollTo = (id: string) => boolean;

/**
 * Shows one message of the chat: scrolls to it, reads the part of the chat it stands in first when that is not there,
 * and lights it up for a moment. A link to a message of the open chat, wherever it stands on the page, does the same and
 * leaves the rest of the page as it is; on a phone the page beside the chat covers it, so there the link goes to the chat.
 * A chat in a window follows only the links inside it, and leaves the address to the page under it.
 */
export function useShownMessage(
    chat: () => string,
    scrollTo: ScrollTo,
): {
    litId: Ref<string | null>;
    showMessage: (id: string) => void;
    showNamed: () => boolean;
    forgetNamed: (then: () => void) => void;
} {
    const { isWindow, nameOf, holds } = useConversationHost();
    const litId = ref<string | null>(null);
    let timer: number | undefined;

    onMounted(() => window.addEventListener("click", followLink, true));

    onBeforeUnmount(() => {
        window.removeEventListener("click", followLink, true);
        window.clearTimeout(timer);
    });

    function showMessage(id: string): void {
        if (showLoaded(id)) return;

        reloadProps({
            only: [nameOf("entries")],
            reset: [nameOf("entries")],
            data: { [PARAMETER]: id },
            preserveUrl: true,
            onSuccess: () => void nextTick(() => showLoaded(id)),
        });
    }

    function showLoaded(id: string): boolean {
        if (!scrollTo(id)) return false;

        window.clearTimeout(timer);
        litId.value = null;
        void nextTick(() => (litId.value = id));
        timer = window.setTimeout(() => (litId.value = null), LIT_FOR);

        return true;
    }

    /** The message the address names; false when it names none the page holds. */
    function showNamed(): boolean {
        const id = isWindow ? null : namedId();

        return id !== null && showLoaded(id);
    }

    /** Takes the message out of the address, so what is read next is the chat as it goes on. */
    function forgetNamed(then: () => void): void {
        if (isWindow || namedId() === null) then();
        else name(null, then);
    }

    function followLink(event: MouseEvent): void {
        const id = linkedId(event);

        if (id === null) return;

        event.preventDefault();
        event.stopPropagation();

        if (isWindow) {
            showMessage(id);
        } else if (window.matchMedia(PHONE_WIDTH).matches) {
            router.visit(chatPage(chat(), { query: { [PARAMETER]: id } }), {
                preserveState: true,
                onSuccess: () => void nextTick(() => showMessage(id)),
            });
        } else {
            name(id, () => showMessage(id));
        }
    }

    /** The message of this chat a plain press on a link goes to; a press that opens a new tab is left alone. */
    function linkedId(event: MouseEvent): string | null {
        const link = (event.target as Element).closest<HTMLAnchorElement>("a[href]");
        const opensElsewhere = event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey;

        if (link === null || opensElsewhere || link.target === "_blank" || !holds(link)) return null;

        const address = new URL(link.href, window.location.href);
        const chatAddress = new URL(chatPage(chat()).url, window.location.href);

        if (address.origin !== chatAddress.origin || address.pathname !== chatAddress.pathname) return null;

        return address.searchParams.get(PARAMETER);
    }

    return { litId, showMessage, showNamed, forgetNamed };
}

function namedId(): string | null {
    return new URLSearchParams(window.location.search).get(PARAMETER);
}

function name(id: string | null, then: () => void): void {
    const address = new URL(window.location.href);

    if (id === null) address.searchParams.delete(PARAMETER);
    else address.searchParams.set(PARAMETER, id);

    router.replace({
        url: `${address.pathname}${address.search}${address.hash}`,
        preserveScroll: true,
        preserveState: true,
        onSuccess: then,
    });
}
