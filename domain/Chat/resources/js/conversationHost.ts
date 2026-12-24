import { inject, type InjectionKey } from "vue";
import type { OpenConversationData } from "@generated/types/chat";

/**
 * Where a conversation stands: on the page of its chat, or in a window over any page. Whatever reads a value of it again
 * gets the name of that value here, as a page holds the conversations of several windows beside its own.
 */
export type ConversationHost = {
    /** Whether it stands over another page, which a change in the conversation leaves as it is. */
    isWindow: boolean;

    /** The name by which the page reads a value of the conversation. */
    nameOf: (value: keyof OpenConversationData) => string;

    /** Whether a press on the element is for this conversation to answer. */
    holds: (element: Element) => boolean;
};

export const conversationHost: InjectionKey<ConversationHost> = Symbol("conversationHost");

/** The key of the chat a part of its conversation belongs to. */
export const conversationKey: InjectionKey<() => string> = Symbol("conversationKey");

/** The page of the chat itself, which holds each value by its own name and answers every link to the chat. */
const CHAT_PAGE: ConversationHost = {
    isWindow: false,
    nameOf: (value) => value,
    holds: () => true,
};

/**
 * Where the conversation around the component stands.
 */
export function useConversationHost(): ConversationHost {
    return inject(conversationHost, CHAT_PAGE);
}
