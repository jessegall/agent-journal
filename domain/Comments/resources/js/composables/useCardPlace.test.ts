// @vitest-environment happy-dom
import { afterEach, describe, expect, it, vi } from "vitest";
import { useCardPlace } from "./useCardPlace";

/** A reader from 100 to 800 px on the screen, with the text of one message in it from 600 to 760 px. */
function frameInReader(): HTMLElement {
    document.body.innerHTML = "<div data-reader-scroll><div></div></div>";

    const reader = document.body.firstElementChild as HTMLElement;
    const frame = reader.firstElementChild as HTMLElement;

    vi.spyOn(reader, "getBoundingClientRect").mockReturnValue(new DOMRect(0, 100, 900, 700));
    vi.spyOn(reader, "clientHeight", "get").mockReturnValue(700);
    vi.spyOn(frame, "getBoundingClientRect").mockReturnValue(new DOMRect(0, 600, 800, 160));

    return frame;
}

afterEach(() => vi.restoreAllMocks());

describe("useCardPlace", () => {
    it("puts a card under the words, and above them once it grows past the bottom of the reader", () => {
        const { place, placeCard } = useCardPlace(frameInReader);
        const words = [new DOMRect(40, 660, 120, 20)];

        placeCard(words, 100);

        expect(place.value).toEqual({ left: "40px", top: "86px" });

        placeCard(words, 140);

        expect(place.value).toEqual({ left: "40px", bottom: "106px" });
    });
});
