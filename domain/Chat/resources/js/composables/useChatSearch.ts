import { usePage } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, type ComputedRef, type Ref } from "vue";
import { reloadProps } from "@shared/partialReloads";
import { useShortcuts } from "@shared/shortcuts";
import { translate } from "@shared/translate";
import type { ChatMessageHitData, ChatMessageSearchData } from "@generated/types/chat";

const SEARCH = "messageSearch";
const MARK = "chat-search";

/** Whether the menu of the chat asked for the search, which the open chat answers. */
export const isSearchAsked = ref(false);

/** A find of its own takes the keys while the focus stands in it, such as that of code or of a terminal. */
const OWN_FIND = ".cm-editor, .xterm";

/**
 * The search in the open chat: Command and F on an Apple machine, Control and F elsewhere, opens it, and each result
 * is shown in the chat with the words marked. A second press with the search open is left to the browser.
 */
export function useChatSearch(showMessage: (id: string) => void): {
    isOpen: Ref<boolean>;
    words: Ref<string>;
    at: Ref<number>;
    hits: ComputedRef<readonly ChatMessageHitData[]>;
    isCut: ComputedRef<boolean>;
    isAnswered: ComputedRef<boolean>;
    search: (typed: string) => void;
    step: (by: 1 | -1) => void;
    close: () => void;
} {
    useShortcuts(translate("core.frontend.shared.shortcuts.this_page"), [
        { keys: ["Ctrl", "F"], does: translate("chat.frontend.find.label") },
    ]);

    const page = usePage<{ messageSearch?: ChatMessageSearchData }>();
    const isOpen = ref(false);
    const words = ref("");
    const at = ref(0);

    // Only the answer for the words typed now counts, so an older one that comes late changes nothing.
    const answer = computed(() => (page.props.messageSearch?.words === words.value ? page.props.messageSearch : null));
    const hits = computed(() => answer.value?.hits ?? []);
    const isCut = computed(() => answer.value?.isCut ?? false);
    const isAnswered = computed(() => words.value !== "" && answer.value !== null);

    function search(typed: string): void {
        words.value = typed.trim();
        at.value = 0;
        unmark();

        if (words.value === "") return;

        reloadProps({
            only: [SEARCH],
            data: { find: words.value },
            preserveUrl: true,
            onSuccess: () => show(0),
        });
    }

    function step(by: 1 | -1): void {
        if (hits.value.length === 0) return;

        show((at.value + by + hits.value.length) % hits.value.length);
    }

    function show(index: number): void {
        const hit = hits.value[index];

        if (!hit) return;

        at.value = index;
        showMessage(hit.id);
        markWhenShown(hit.id, words.value);
    }

    function close(): void {
        isOpen.value = false;
        words.value = "";
        unmark();
    }

    function press(event: KeyboardEvent): void {
        const isApple = /Macintosh|iPhone|iPad/.test(navigator.userAgent);
        const isHeld = isApple ? event.metaKey && !event.ctrlKey : event.ctrlKey && !event.metaKey;

        if (!isHeld || event.altKey || event.shiftKey || event.key.toLowerCase() !== "f") return;

        if (isOpen.value || (event.target as Element | null)?.closest?.(OWN_FIND)) return;

        event.preventDefault();
        isOpen.value = true;
    }

    window.addEventListener("keydown", press);
    onBeforeUnmount(() => {
        window.removeEventListener("keydown", press);
        unmark();
    });

    return { isOpen, words, at, hits, isCut, isAnswered, search, step, close };
}

/** Marks the words in the message once it stands in the page, which an older one does only after it is read. */
function markWhenShown(id: string, words: string, tries = 40): void {
    const message = document.getElementById(`message-${id}`);

    if (message) mark(message, words);
    else if (tries > 0) window.requestAnimationFrame(() => markWhenShown(id, words, tries - 1));
}

/** Marks every place of the words in the element, where the browser can mark text without changing the page. */
function mark(element: Element, words: string): void {
    if (typeof Highlight === "undefined" || !CSS.highlights) return;

    const wanted = words.toLowerCase();
    const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT);
    const ranges: Range[] = [];

    for (let node = walker.nextNode(); node; node = walker.nextNode()) {
        const text = (node.textContent ?? "").toLowerCase();

        for (let from = text.indexOf(wanted); from !== -1; from = text.indexOf(wanted, from + wanted.length)) {
            const range = document.createRange();
            range.setStart(node, from);
            range.setEnd(node, from + wanted.length);
            ranges.push(range);
        }
    }

    CSS.highlights.set(MARK, new Highlight(...ranges));
}

function unmark(): void {
    if (typeof CSS !== "undefined") CSS.highlights?.delete(MARK);
}
