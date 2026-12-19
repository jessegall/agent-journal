import type { TextEdit } from "@/generated/types/core";
import { showToast } from "@shared/toasts";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";

/** A field whose text and selection the page reads and changes itself. */
type TextControl = HTMLInputElement | HTMLTextAreaElement;

/** Whether the element is a field whose text and selection can be read and changed. */
function isTextControl(element: HTMLElement): element is TextControl {
    return element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement;
}

/** The text selected in the field, or the selected text the menu opened on. */
function selectionOf(element: HTMLElement, selectedText: string): string {
    if (!isTextControl(element)) return selectedText || (window.getSelection()?.toString() ?? "");

    return element.value.slice(element.selectionStart ?? 0, element.selectionEnd ?? 0);
}

/** Puts the text in place of the field's selection, as typing would, so what listens to the field gets it. */
function replaceSelection(element: HTMLElement, text: string): void {
    element.focus();

    if (!isTextControl(element)) {
        document.execCommand("insertText", false, text);

        return;
    }

    element.setRangeText(text, element.selectionStart ?? 0, element.selectionEnd ?? 0, "end");
    element.dispatchEvent(new Event("input", { bubbles: true }));
}

/** Selects all the text of the field. */
function selectAll(element: HTMLElement): void {
    element.focus();

    if (isTextControl(element)) return element.select();

    document.execCommand("selectAll");
}

/** Pastes the clipboard's text in the field, or names the keys where the browser does not let a page read it. */
async function paste(element: HTMLElement): Promise<void> {
    try {
        replaceSelection(element, await navigator.clipboard.readText());
    } catch {
        element.focus();
        showToast(translate("core.frontend.shared.text_edits.paste_refused"), "danger");
    }
}

/** Cuts, copies, pastes or selects the text of a field, or copies the text selected when the menu opened. */
export async function editText(edit: TextEdit, element: HTMLElement, selectedText: string): Promise<void> {
    const selected = selectionOf(element, selectedText);

    if (edit === "copy") return useCopy().copy(selected);
    if (edit === "select-all") return selectAll(element);

    if (edit === "cut") {
        await useCopy().copy(selected);

        return replaceSelection(element, "");
    }

    await paste(element);
}
