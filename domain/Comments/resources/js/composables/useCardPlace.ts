import { ref, type Ref } from "vue";
import { prefersReducedMotion } from "@shared/reducedMotion";
import { boxOfWords, WORDS_GAP } from "@shared/wordsBox";

const CARD_WIDTH = 360;

/** How far below the top of the reader words are put that were out of sight. */
const READING_LINE = 120;

/** How far below the top of the reader a card without words stands. */
const WITHOUT_WORDS = 160;

/** The room the facts of the record take at the top of the reader. */
const TOP_ROOM = 56;

/**
 * Places a card at words of a text: under their last line, or above them when there is no room below it. The text itself
 * stays as it is, and scrolls only to words that are out of sight.
 */
export function useCardPlace(frame: () => HTMLElement | null) {
    const place: Ref<Record<string, string>> = ref({});

    /** The height to keep free below the text, for a card that has room neither under the last words nor above them. */
    const roomBelow = ref(0);

    /**
     * Puts the card at the words, as they will stand once they are in sight, or in the middle of what is read for a
     * comment without words in the text.
     */
    function placeCard(rects: DOMRect[], height: number): void {
        const element = frame();
        const reader = readerOf(element);

        if (!element || !reader) return;

        const within = element.getBoundingClientRect();
        const box = boxOfWords(rects, within);
        const seenTop = reader.getBoundingClientRect().top - within.top + distanceTo(reader, rects, 0);

        roomBelow.value = 0;

        if (box === null) {
            place.value = { left: "0px", top: `${Math.max(0, seenTop + WITHOUT_WORDS)}px` };

            return;
        }

        const below = box.bottom + WORDS_GAP;
        const hasRoomBelow = below + height <= seenTop + reader.clientHeight;
        const hasRoomAbove = box.top - WORDS_GAP - height >= seenTop + TOP_ROOM;
        const left = `${Math.max(0, Math.min(box.left, within.width - CARD_WIDTH))}px`;

        if (!hasRoomBelow && hasRoomAbove) {
            place.value = { left, bottom: `${within.height - box.top + WORDS_GAP}px` };

            return;
        }

        if (!hasRoomBelow) roomBelow.value = Math.max(0, below + height - within.height);

        place.value = { left, top: `${below}px` };
    }

    /** Scrolls to the words when they are out of sight, or under what covers the lower part of the reader. */
    function showWords(rects: DOMRect[], coveredHeight: number): void {
        const reader = readerOf(frame());

        reader?.scrollBy({
            top: distanceTo(reader, rects, coveredHeight),
            behavior: prefersReducedMotion() ? "instant" : "smooth",
        });
    }

    /** How far the reader scrolls to show the words; nothing while they are in sight. */
    function distanceTo(reader: HTMLElement, rects: DOMRect[], coveredHeight: number): number {
        const first = rects.at(0);
        const last = rects.at(-1);

        if (!first || !last) return 0;

        const seen = reader.getBoundingClientRect();
        const isSeen = first.top >= seen.top + TOP_ROOM && last.bottom <= seen.bottom - coveredHeight;
        const wanted = first.top - seen.top - READING_LINE;
        const furthest = reader.scrollHeight - reader.clientHeight - reader.scrollTop;

        return isSeen ? 0 : Math.max(-reader.scrollTop, Math.min(wanted, furthest));
    }

    function readerOf(element: HTMLElement | null): HTMLElement | null {
        return element?.closest<HTMLElement>("[data-reader-scroll]") ?? null;
    }

    return { place, roomBelow, placeCard, showWords };
}
