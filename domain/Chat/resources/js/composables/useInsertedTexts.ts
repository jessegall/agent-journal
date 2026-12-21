import { usePage } from "@inertiajs/vue3";
import { computed, type ComputedRef } from "vue";
import type { ComposerData } from "@generated/types/chat";
import { translate } from "@shared/translate";

export type TextPart = { text: string; isInserted: boolean };

/** What a button of the message field puts in a message: the type and the id of a record. */
const INSERTED = /(\[\[\w+:[0-9a-z]{26}\]\])/i;

/** The text in parts, with the name of each record a button put in it in the place of its token. */
export function useInsertedTexts(text: () => string): { parts: ComputedRef<TextPart[]>; names: ComputedRef<string[]> } {
    const page = usePage<{ composer?: ComposerData }>();

    const parts = computed(() =>
        text()
            .split(INSERTED)
            .map((part, index) => ({ text: index % 2 ? nameOf(part) : part, isInserted: index % 2 === 1 }))
            .filter((part) => part.text !== ""),
    );

    function nameOf(token: string): string {
        return page.props?.composer?.names?.[token] ?? translate("chat.frontend.display.inserted_text.gone");
    }

    return {
        parts,
        names: computed(() => parts.value.filter((part) => part.isInserted).map((part) => part.text)),
    };
}
