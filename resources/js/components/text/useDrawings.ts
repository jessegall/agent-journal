import { onMounted, shallowRef, watch, type ShallowRef } from "vue";
import { drawnCodeOf, type DrawnCode } from "@components/reading/drawnCode";

/** A drawing of a text with the element it is drawn in. */
type PlacedDrawing = DrawnCode & { place: HTMLElement };

const CODE = 'pre > code[class*="language-"]';
const LANGUAGE = "language-";

/**
 * The drawings among the code blocks within the element, each with a place of its own where its code stood; again whenever
 * the source of its text changes.
 */
export function useDrawings(root: () => HTMLElement | null, source: () => unknown): ShallowRef<PlacedDrawing[]> {
    const drawings = shallowRef<PlacedDrawing[]>([]);

    function find(): void {
        const codes = [...(root()?.querySelectorAll<HTMLElement>(CODE) ?? [])];

        drawings.value = codes.flatMap(placed);
    }

    onMounted(find);
    watch(source, find, { flush: "post" });

    return drawings;
}

/** The drawing in place of its code; none for a code that is not drawn. */
function placed(code: HTMLElement): PlacedDrawing[] {
    const name = [...code.classList].find((one) => one.startsWith(LANGUAGE)) ?? "";
    const drawn = drawnCodeOf(name.slice(LANGUAGE.length), code.textContent ?? "");
    const block = code.parentElement;

    if (drawn === null || block === null) return [];

    const place = document.createElement("div");

    place.className = "mt-9 mb-3";
    block.replaceWith(place);

    return [{ ...drawn, place }];
}
