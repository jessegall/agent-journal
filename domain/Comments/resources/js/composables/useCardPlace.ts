import { ref, type Ref } from "vue";
import { prefersReducedMotion } from "@shared/reducedMotion";

/** Where words stand, measured from the top left corner of the text they stand in. */
type WordsBox = { top: number; bottom: number; left: number; right: number };

const GAP = 6;
const CARD_WIDTH = 360;
const OFFER_WIDTH = 100;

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

    function boxOf(rects: DOMRect[], within: DOMRect): WordsBox | null {
        const first = rects.at(0);
        const last = rects.at(-1);

        if (first === undefined || last === undefined) return null;

        return {
            top: first.top - within.top,
            bottom: last.bottom - within.top,
            left: last.left - within.left,
            right: last.right - within.left,
        };
    }

    /** Puts the button that offers a comment under the end of the chosen words. */
    function placeOffer(rects: DOMRect[]): void {
        const element = frame();
        const within = element?.getBoundingClientRect();
        const box = within === undefined ? null : boxOf(rects, within);

        if (box === null || within === undefined) return;

        const left = Math.max(0, Math.min(box.right - OFFER_WIDTH / 2, within.width - OFFER_WIDTH));

        place.value = { left: `${left}px`, top: `${box.bottom + GAP}px` };
    }

    /** Puts the card at the words, or in the middle of what is read for a comment without words in the text. */
    function placeCard(rects: DOMRect[], height: number): void {
        const element = frame();
        const reader = readerOf(element);

        if (!element || !reader) return;

        const within = element.getBoundingClientRect();
        const box = boxOf(rects, within);
        const seenTop = reader.getBoundingClientRect().top - within.top;

        if (box === null) {
            place.value = { left: "0px", top: `${Math.max(0, seenTop + WITHOUT_WORDS)}px` };

            return;
        }

        const seenBottom = seenTop + reader.clientHeight;
        const isSeen = box.top >= seenTop && box.bottom <= seenBottom;
        const hasRoomBelow = box.bottom + GAP + height <= seenBottom;
        const hasRoomAbove = box.top - GAP - height >= seenTop + TOP_ROOM;
        const left = `${Math.max(0, Math.min(box.left, within.width - CARD_WIDTH))}px`;

        place.value =
            isSeen && !hasRoomBelow && hasRoomAbove
                ? { left, bottom: `${within.height - box.top + GAP}px` }
                : { left, top: `${box.bottom + GAP}px` };
    }

    /** Scrolls to the words when they are out of sight, or under what covers the lower part of the reader. */
    function showWords(rects: DOMRect[], coveredHeight = 0): void {
        const reader = readerOf(frame());
        const first = rects.at(0);
        const last = rects.at(-1);

        if (!reader || !first || !last) return;

        const seen = reader.getBoundingClientRect();
        const isSeen = first.top >= seen.top + TOP_ROOM && last.bottom <= seen.bottom - coveredHeight;

        if (isSeen) return;

        reader.scrollBy({
            top: first.top - seen.top - READING_LINE,
            behavior: prefersReducedMotion() ? "instant" : "smooth",
        });
    }

    function readerOf(element: HTMLElement | null): HTMLElement | null {
        return element?.closest<HTMLElement>("[data-reader-scroll]") ?? null;
    }

    return { place, placeOffer, placeCard, showWords };
}
