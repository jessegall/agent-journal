import type {
    CopyMessageMenuActionData,
    SetExpandedMenuActionData,
    WindowMenuActionData,
    QuoteMessageMenuActionData,
    ReactToMessageMenuActionData,
    ReplyToMessageMenuActionData,
} from "@generated/types/chat";
import { expandable, menuCapability, type Execution } from "@shared/menuActions";

/** What a message lends to its menu: writing a reply to it, quoting it and giving it a reaction, in its own chat. */
export type ChatMessageControls = {
    reply: () => void;
    quote: () => void;
    copy: () => void;
    react: (reaction: string) => void;
};

/** The capability a mounted message lends to its menu. */
export const chatMessage = menuCapability<ChatMessageControls>("chat message");

/** What a docked card or its window lends to its menu: each operation it can do to the card in this tab. */
export type DockWindowControls = {
    apply: (operation: WindowMenuActionData["operation"]) => void;
};

/** The capability a docked card or its window lends to its menu. */
export const dockWindow = menuCapability<DockWindowControls>("dock window");

/** The controls of the message the menu is bound to. */
function controlsOf(context: Execution): ChatMessageControls {
    return context.binding.require(chatMessage);
}

/** The window controls of the card the menu was opened on, refused for another card. */
function windowOf(cardId: string, context: Execution): DockWindowControls {
    context.binding.requireSubject(cardId);

    return context.binding.require(dockWindow);
}

/** Shows all or fewer lines of the bound component, only when it does not show them so already. */
function setExpanded(action: SetExpandedMenuActionData, context: Execution): void {
    context.binding.requireSubject(action.subject);

    const controls = context.binding.require(expandable);

    if (controls.isExpanded !== action.isExpanded) controls.toggle();
}

export default {
    "chat.reply": {
        execute: (action: ReplyToMessageMenuActionData, context: Execution) => controlsOf(context).reply(),
    },
    "chat.quote": {
        execute: (action: QuoteMessageMenuActionData, context: Execution) => controlsOf(context).quote(),
    },
    "chat.copy": {
        execute: (action: CopyMessageMenuActionData, context: Execution) => controlsOf(context).copy(),
    },
    "chat.react": {
        execute: (action: ReactToMessageMenuActionData, context: Execution) =>
            controlsOf(context).react(action.reaction),
    },
    "chat.window": {
        execute: (action: WindowMenuActionData, context: Execution) =>
            windowOf(action.cardId, context).apply(action.operation),
    },
    "chat.set-expanded": {
        execute: (action: SetExpandedMenuActionData, context: Execution) => setExpanded(action, context),
    },
};
