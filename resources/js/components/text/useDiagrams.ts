import { onMounted, shallowRef, watch, type ShallowRef } from "vue";
import { diagramIn, type FlowDiagram } from "@components/reading/flowDiagram";

/** A diagram of a text with the element it is drawn in. */
type PlacedDiagram = { place: HTMLElement; diagram: FlowDiagram };

const CODE = 'pre > code[class*="language-"]';
const LANGUAGE = "language-";

/**
 * The diagrams among the code blocks within the element, each with a place of its own where its code stood; again whenever
 * the source of its text changes.
 */
export function useDiagrams(root: () => HTMLElement | null, source: () => unknown): ShallowRef<PlacedDiagram[]> {
    const diagrams = shallowRef<PlacedDiagram[]>([]);

    function find(): void {
        const codes = [...(root()?.querySelectorAll<HTMLElement>(CODE) ?? [])];

        diagrams.value = codes.flatMap(placed);
    }

    onMounted(find);
    watch(source, find, { flush: "post" });

    return diagrams;
}

/** The diagram in place of its code; none for a code that is no diagram. */
function placed(code: HTMLElement): PlacedDiagram[] {
    const name = [...code.classList].find((one) => one.startsWith(LANGUAGE)) ?? "";
    const diagram = diagramIn(name.slice(LANGUAGE.length), code.textContent ?? "");
    const block = code.parentElement;

    if (diagram === null || block === null) return [];

    const place = document.createElement("div");

    place.className = "mt-9 mb-3";
    block.replaceWith(place);

    return [{ place, diagram }];
}
