import type {
    QuoteMessageMenuActionData,
    ReactToMessageMenuActionData,
    ReplyToMessageMenuActionData,
} from "@generated/types/chat";
import { menuCapability, type Execution } from "@shared/menuActions";

/** What a message lends to its menu: writing a reply to it, quoting it and giving it a reaction, in its own chat. */
export type ChatMessageControls = {
    reply: () => void;
    quote: () => void;
    react: (reaction: string) => void;
};

/** The capability a mounted message lends to its menu. */
export const chatMessage = menuCapability<ChatMessageControls>("chat message");

/** The controls of the message the menu was opened on, refused for another message. */
function controlsOf(messageId: string, context: Execution): ChatMessageControls {
    context.binding.requireSubject(messageId);

    return context.binding.require(chatMessage);
}

export default {
    "chat.reply": {
        execute: (action: ReplyToMessageMenuActionData, context: Execution) =>
            controlsOf(action.messageId, context).reply(),
    },
    "chat.quote": {
        execute: (action: QuoteMessageMenuActionData, context: Execution) =>
            controlsOf(action.messageId, context).quote(),
    },
    "chat.react": {
        execute: (action: ReactToMessageMenuActionData, context: Execution) =>
            controlsOf(action.messageId, context).react(action.reaction),
    },
};
