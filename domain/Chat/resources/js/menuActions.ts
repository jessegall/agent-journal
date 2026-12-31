import { isSearchAsked } from "./composables/useChatSearch";
import { router, usePage } from "@inertiajs/vue3";
import type {
    ChatLayoutData,
    ChatTabData,
    CopyMessageMenuActionData,
    DeleteMessageMenuActionData,
    EditMessageMenuActionData,
    NewChatMenuActionData,
    OpenChatMenuActionData,
    OpenConversationData,
    OpenPinMenuActionData,
    SetExpandedMenuActionData,
    ShowInWindowMenuActionData,
    QuoteMessageMenuActionData,
    ReactToMessageMenuActionData,
    ReplyToMessageMenuActionData,
    SetChatTabPinActionData,
} from "@generated/types/chat";
import { expandable, menuCapability, type Execution } from "@shared/menuActions";
import { offerNewChatDraft } from "./composables/useNewChat";
import { useOpenChats } from "./composables/useOpenChats";

/** What a message lends to its menu: writing a reply to it, quoting it, changing it and giving it a reaction, in its own chat. */
export type ChatMessageControls = {
    reply: () => void;
    quote: () => void;
    edit: () => void;
    copy: () => void;
    react: (reaction: string) => void;
    /** The name by which the page reads a value of the conversation the message stands in. */
    nameOf: (value: keyof OpenConversationData) => string;
};

/** The capability a mounted message lends to its menu. */
export const chatMessage = menuCapability<ChatMessageControls>("chat message");

/** What a pin at the top of a chat lends to its menu: opening it as a press on it does. */
export const chatPin = menuCapability<{ open: () => void }>("chat pin");

/** What a docked card lends to its menu: showing it in a window of its own. */
export const dockedCard = menuCapability<{ showInWindow: () => void }>("docked card");

/** The controls of the message the menu is bound to. */
function controlsOf(context: Execution): ChatMessageControls {
    return context.binding.require(chatMessage);
}

/** Shows all or fewer lines of the bound component, only when it does not show them so already. */
function setExpanded(action: SetExpandedMenuActionData, context: Execution): void {
    context.binding.requireSubject(action.subject);

    const controls = context.binding.require(expandable);

    if (controls.isExpanded !== action.isExpanded) controls.toggle();
}

/** Deletes the message once confirmed, reading again only what its conversation holds. */
function deleteMessage({ page }: DeleteMessageMenuActionData, context: Execution): void {
    const { nameOf } = controlsOf(context);
    const only = page.only.map((value) => nameOf(value as keyof OpenConversationData));

    context.pageActions.choose({ ...page, only }, context.forms);
}

/** Opens a new chat with the typed words in its box, not sent yet. */
function newChat({ href }: NewChatMenuActionData, context: Execution): void {
    if (context.selectedText !== "") offerNewChatDraft(context.selectedText);

    router.visit(href);
}

/** Opens the chat over the page, or the list to choose one from. */
function openChat(action: OpenChatMenuActionData): void {
    const { undock, isChooserOpen } = useOpenChats();

    if (action.chat === null) isChooserOpen.value = true;
    else undock(action.chat);
}

/** Updates the visible tab at once and lets Inertia restore it if the change is refused. */
function setChatTabPin(action: SetChatTabPinActionData, context: Execution): void {
    const { subject } = context.binding;
    const { href } = action.page;
    const { layout } = usePage<{ layout?: ChatLayoutData }>().props;

    if (!href || !layout?.tabs?.some((tab) => tab.key === subject)) {
        context.pageActions.choose(action.page, context.forms);
        return;
    }

    router
        .optimistic(({ layout }: { layout: ChatLayoutData }) => ({
            layout: {
                ...layout,
                tabs: layout.tabs
                    .map((tab) => (tab.key === subject ? { ...tab, isPinned: action.isPinned } : tab))
                    .toSorted(compareChatTabOrder),
            },
        }))
        .post(href, {}, { only: ["layout"], preserveScroll: true, preserveState: true });
}

/** Keeps the new chat last and each group in its saved tab order. */
function compareChatTabOrder(one: ChatTabData, other: ChatTabData): number {
    const group = Number(other.isPinned) - Number(one.isPinned);
    const onePosition = one.position ?? Infinity;
    const otherPosition = other.position ?? Infinity;

    return group || onePosition - otherPosition;
}

export default {
    "chat.new-chat": { execute: newChat },
    "chat.set-tab-pin": { execute: setChatTabPin },
    "chat.open-chat": { execute: (action: OpenChatMenuActionData) => openChat(action) },
    "chat.search": { execute: () => (isSearchAsked.value = true) },
    "chat.reply": {
        execute: (action: ReplyToMessageMenuActionData, context: Execution) => controlsOf(context).reply(),
    },
    "chat.quote": {
        execute: (action: QuoteMessageMenuActionData, context: Execution) => controlsOf(context).quote(),
    },
    "chat.edit": {
        execute: (action: EditMessageMenuActionData, context: Execution) => controlsOf(context).edit(),
    },
    "chat.delete": { execute: deleteMessage },
    "chat.copy": {
        execute: (action: CopyMessageMenuActionData, context: Execution) => controlsOf(context).copy(),
    },
    "chat.react": {
        execute: (action: ReactToMessageMenuActionData, context: Execution) =>
            controlsOf(context).react(action.reaction),
    },
    "chat.open-pin": {
        execute: (action: OpenPinMenuActionData, context: Execution) => context.binding.require(chatPin).open(),
    },
    "chat.show-in-window": {
        execute: (action: ShowInWindowMenuActionData, context: Execution) =>
            context.binding.require(dockedCard).showInWindow(),
    },
    "chat.set-expanded": {
        execute: (action: SetExpandedMenuActionData, context: Execution) => setExpanded(action, context),
    },
};
