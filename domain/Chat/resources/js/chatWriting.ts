import { computed, inject, type ComputedRef, type InjectionKey } from "vue";
import type { RecordCardData } from "@generated/types/chat";

/** Whether the reader may write in the chat around the component, and not only reads along. */
export const mayWriteInChat: InjectionKey<ComputedRef<boolean>> = Symbol("mayWriteInChat");

/** Starts a message in the chat around the component that quotes the text. */
export const quoteInChat: InjectionKey<(text: string) => void> = Symbol("quoteInChat");

/**
 * What the reader can do on the line of the card: nothing that is for writers alone in a chat they only read along in.
 */
export function useCardAction(card: () => RecordCardData) {
    const mayWrite = inject(mayWriteInChat, null);

    return computed(() => {
        const isHidden = card().isActionForWriters && mayWrite?.value === false;

        return isHidden ? null : card().action;
    });
}
