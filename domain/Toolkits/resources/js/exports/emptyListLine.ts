import { translate } from "@shared/translate";

/**
 * What a list of toolkits says when it shows none: that nothing has the words searched for, or that there is none to add.
 */
export function emptyListLine(words: string): string {
    if (words.trim()) {
        return translate("toolkits.frontend.editor.none", { words });
    }

    return translate("toolkits.frontend.editor.none_to_add");
}
