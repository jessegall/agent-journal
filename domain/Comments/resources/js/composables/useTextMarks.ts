import { isActivationKey } from "@shared/isActivationKey";
import { onBeforeUnmount, onMounted, watch } from "vue";
import { findQuote, type QuotedWords } from "@shared/quotedWords";
import { quotedWordsOf } from "../commentQuotes";
import type { CommentTalk } from "../commentTalks";
import { NEW_TALK, placedKeys } from "../openComment";
import { clearMarks, drawMarks, keysAt, marksOf, readText, showOpened, type TextMark } from "../textMarks";

type TextMarkOptions = {
    text: () => HTMLElement | null;
    source: () => string | undefined;
    talks: () => readonly CommentTalk[];
    written: () => QuotedWords | null;
    openedKey: () => string | null;
    isHeld: () => boolean;
    onDrawn: () => void;
    onPressed: (key: string, event: Event) => void;
};

/**
 * The marks of the talks on their words in the text, drawn again when the text, the talks or the words of a new one
 * change, but not while isHeld. A press or a key on a mark gives the talk it belongs to.
 */
export function useTextMarks(options: TextMarkOptions) {
    let markedKeys: ReadonlySet<string> = new Set();

    watch([options.talks, options.written, options.text, options.source], markText, { flush: "post" });
    watch(options.text, listenTo, { immediate: true });
    onMounted(markText);

    onBeforeUnmount(() => {
        const text = options.text();

        listenTo(null, text);
        if (text !== null) clearMarks(text);

        keepKeys([]);
    });

    function listenTo(text: HTMLElement | null, before: HTMLElement | null | undefined): void {
        before?.removeEventListener("click", pressWords);
        before?.removeEventListener("keydown", pressWordsWithKeys);
        text?.addEventListener("click", pressWords);
        text?.addEventListener("keydown", pressWordsWithKeys);
    }

    function markText(): void {
        const text = options.text();

        if (text === null || options.isHeld()) return;

        const focusedKey = keysAt(document.activeElement).at(0);

        clearMarks(text);

        const plain = readText(text);
        const marks = options.talks().flatMap((talk) => markOf(plain.text, talk.key, quotedWordsOf(talk.start)));

        marks.sort((one, other) => one.start - other.start || one.end - other.end);
        keepKeys(marks.map((mark) => mark.key));
        drawMarks(plain, [...marks, ...markOf(plain.text, NEW_TALK, options.written())]);
        showOpened(text, options.openedKey());

        if (focusedKey !== undefined) focusWords(focusedKey);
        options.onDrawn();
    }

    function markOf(text: string, key: string, quoted: QuotedWords | null): TextMark[] {
        const words = quoted === null ? null : findQuote(text, quoted);

        return words === null ? [] : [{ key, ...words }];
    }

    function keepKeys(keys: string[]): void {
        const others = placedKeys.value.filter((key) => !markedKeys.has(key));

        markedKeys = new Set(keys);
        placedKeys.value = [...others, ...keys];
    }

    function showMarks(key: string | null): void {
        const text = options.text();

        if (text !== null) showOpened(text, key);
    }

    function wordRects(key: string | null): DOMRect[] {
        const text = options.text();

        if (text === null || key === null) return [];

        return marksOf(text, key).flatMap((mark) => [...mark.getClientRects()]);
    }

    function focusWords(key: string): void {
        const text = options.text();

        if (text === null) return;

        const marks = marksOf(text, key);

        (marks.find((mark) => mark.tabIndex === 0) ?? marks.at(0))?.focus({ preventScroll: true });
    }

    function pressWords(event: MouseEvent): void {
        const hasChoice = window.getSelection()?.isCollapsed === false;
        const isLink = event.target instanceof Element && event.target.closest("a") !== null;

        if (!hasChoice && !isLink) pressMark(event);
    }

    function pressWordsWithKeys(event: KeyboardEvent): void {
        if (isActivationKey(event)) pressMark(event);
    }

    function pressMark(event: Event): void {
        const key = keysAt(event.target).find((candidate) => candidate !== NEW_TALK);

        if (key !== undefined) options.onPressed(key, event);
    }

    return { markText, showMarks, wordRects, focusWords };
}
