import { shallowRef, watch, type ShallowRef } from "vue";
import { keepStoredJson, readStoredJson } from "@shared/browserStorage";
import { firstLayout, layoutFrom, type EditorLayout, type PanelStart } from "../editorLayout";

const STORAGE_KEY = "code-layout";

/**
 * Where the panels of the editor stand, kept in the browser for every project together, and what puts them back. The one
 * place that keeps it.
 */
export function useEditorLayout(starts: PanelStart[]): { layout: ShallowRef<EditorLayout>; reset: () => void } {
    const kept = readStoredJson("local", STORAGE_KEY, (decoded) => layoutFrom(decoded, starts, window.innerWidth));
    const layout = shallowRef(kept ?? firstLayout(starts, window.innerWidth));

    watch(layout, (changed) => keepStoredJson("local", STORAGE_KEY, changed));

    return { layout, reset: () => (layout.value = firstLayout(starts)) };
}
