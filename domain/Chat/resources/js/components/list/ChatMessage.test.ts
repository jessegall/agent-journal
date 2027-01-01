// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import type { ChatConversationData, ChatMessageEntryData } from "@generated/types/chat";
import { shell } from "@shared/testing/shellTesting";
import { translate } from "@shared/translate";

type MenuItemData = ChatConversationData["messageControls"][number];

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    usePage: () => ({ props: { shell: { ...shell, menuOwners: ["Chat"] } } }),
    useProp: () => ({ value: { value: null } }),
    router: { reload: () => undefined, visit: () => undefined, on: () => () => undefined },
}));

const { default: ChatMessage } = await import("./ChatMessage.vue");
const { default: ChatBubble } = await import("../display/ChatBubble.vue");
const { messageTime } = await import("@shared/format");
const { hosted } = await import("@shared/testing/pageActionHost");
const { provideMenuHost } = await import("@shared/useContextMenu");

/** One control of the toolbar, as the conversation sends it. */
function control(key: string, items: MenuItemData[] = [], action: object | null = null): MenuItemData {
    return {
        key,
        label: key,
        icon: null,
        action: action as MenuItemData["action"],
        items,
        disabledReason: null,
        dangerous: false,
        shortcut: null,
        display: null,
    };
}

const CONTROLS = [
    control("reply", [], { type: "chat.reply" }),
    control("quote", [], { type: "chat.quote" }),
    control("copy", [], { type: "chat.copy" }),
    control("react", [
        control("👍", [], { type: "chat.react", reaction: "👍" }),
        control("🎉", [], { type: "chat.react", reaction: "🎉" }),
    ]),
];

/** The message under the hosts of the shell, with the toolbar's controls. */
function draw(props: Record<string, unknown>) {
    return mount(hosted(ChatMessage), {
        attachTo: document.body,
        props: { controls: CONTROLS, ...props },
    }).findComponent(ChatMessage);
}

const agentMessage: ChatMessageEntryData = {
    id: "01JAAAAAAAAAAAAAAAAAAAAAAA",
    type: "message",
    contextMenu: { mark: "chat.message/m1" },
    actorId: "01JBBBBBBBBBBBBBBBBBBBBBBB",
    author: {
        name: "Ada",
        initials: "A",
        mark: { label: "Claude", markUrl: "/claude.svg", hasBrandColours: true },
        isPerson: false,
        journalName: null,
    },
    isByViewer: false,
    text: "**Done**",
    html: "<p><strong>Done</strong></p>",
    at: "2026-12-11T05:00:00+00:00",
    replyTo: null,
    delivery: { state: "delivered", label: "Delivered", isRead: false },
    attachments: [],
    position: "2026-12-11T10:00:00.000000Z,01JAAAAAAAAAAAAAAAAAAAAAAA",
    reactions: [],
    isEdited: false,
    isImportant: false,
    isMissed: false,
    isNarration: false,
    requestsAnswer: false,
    writtenFor: null,
    records: [],
    textBlocks: [],
    places: [],
};

describe("ChatMessage", () => {
    it("links to what was made of it", () => {
        const record = { label: "Task 24", title: "Fix the socket", icon: "todos" as const, href: "/chats/a/tasks/b" };
        const message = draw({ message: { ...agentMessage, records: [record] }, showsName: false });

        expect(message.get("[data-chat-record]").attributes("href")).toBe("/chats/a/tasks/b");
        expect(message.get("[data-chat-record]").text()).toContain("Fix the socket");
    });

    it("says quietly that its writer changed it", () => {
        const plain = draw({ message: agentMessage, showsName: false });
        const changed = draw({ message: { ...agentMessage, isByViewer: true, isEdited: true }, showsName: false });

        expect(plain.find("[data-chat-edited]").exists()).toBe(false);
        expect(changed.get("[data-chat-edited]").text()).toBe("Edited");
    });

    it("marks what its writer called important", () => {
        const plain = draw({ message: agentMessage, showsName: false });
        const important = draw({ message: { ...agentMessage, isImportant: true }, showsName: false });

        expect(plain.find("[data-chat-important]").exists()).toBe(false);
        expect(important.get("[data-chat-important]").text()).toBe("Important");
    });

    it("marks the messages that request an answer", () => {
        const plain = draw({ message: agentMessage, showsName: false });
        const request = draw({ message: { ...agentMessage, requestsAnswer: true }, showsName: false });

        expect(plain.find("[data-answer-requested]").exists()).toBe(false);
        expect(request.get("[data-answer-requested]").text()).toBe("Reply requested");
    });

    it("draws another's message from its Markdown on the page, and your own as typed in its bubble", () => {
        const theirs = draw({ message: agentMessage, showsName: false });
        const yours = draw({ message: { ...agentMessage, isByViewer: true }, showsName: false });

        expect(theirs.find("strong").text()).toBe("Done");
        expect(theirs.getComponent(ChatBubble).props()).toMatchObject({ isOwn: false, isPerson: false });
        expect(yours.text()).toContain("**Done**");
        expect(yours.getComponent(ChatBubble).props("isOwn")).toBe(true);
    });

    it("puts a person's words in a bubble, and leaves an agent's on the page", () => {
        const person = { name: "Robin Baker", initials: "RB", mark: null, isPerson: true };
        const agent = draw({ message: agentMessage, showsName: true });
        const other = draw({ message: { ...agentMessage, author: person }, showsName: true });
        const own = draw({ message: { ...agentMessage, author: person, isByViewer: true }, showsName: false });

        expect(agent.getComponent(ChatBubble).props()).toMatchObject({ isOwn: false, isPerson: false });
        expect(other.getComponent(ChatBubble).props()).toMatchObject({ isOwn: false, isPerson: true });
        expect(own.getComponent(ChatBubble).props("isOwn")).toBe(true);
        expect(other.get("[data-chat-author]").text()).toContain("Robin Baker");
    });

    it("names its author only where the page asks for it", () => {
        const named = draw({ message: agentMessage, showsName: true });
        const unnamed = draw({ message: agentMessage, showsName: false });

        expect(named.get("[data-chat-author]").text()).toContain("Ada");
        expect(unnamed.find("[data-chat-author]").exists()).toBe(false);
    });

    it("shows its time in the line below it and in its name, never in its text", () => {
        const message = draw({ message: agentMessage, showsName: true });
        const time = messageTime(agentMessage.at, new Date());
        const actions = message.get("[data-chat-message-actions]");

        expect(actions.get("[data-chat-time]").text()).toBe(time);
        expect(message.attributes("aria-label")).toContain(time);
        expect(message.get("[data-chat-author]").text()).not.toContain(time);
    });

    it("hides its controls until it is pointed at, and always shows those of the newest message", () => {
        const older = draw({ message: agentMessage, showsName: false }).get("[data-chat-message-actions]");
        const newest = draw({ message: agentMessage, showsName: false, isNewest: true });

        expect(older.classes()).toContain("opacity-0");
        expect(newest.get("[data-chat-message-actions]").classes()).toContain("opacity-100");
    });

    it("marks an answer to the viewer, with the start of the message it answers", () => {
        const replyTo = {
            id: "01JCCCCCCCCCCCCCCCCCCCCCCC",
            authorName: "Grace",
            text: "Run the tests",
            isByViewer: true,
        };
        const answer = { ...agentMessage, replyTo };
        const shown = draw({ message: answer, showsName: false });
        const picture = draw({ message: { ...answer, replyTo: { ...replyTo, text: "" } }, showsName: false });

        expect(shown.get("[data-to-viewer]").text()).toBe("Reply to you");
        expect(shown.get("[data-chat-reply-to]").text()).toContain("Run the tests");
        expect(picture.get("[data-chat-reply-to]").text()).toContain(
            translate("chat.frontend.conversation.answer.picture"),
        );
    });

    it("shows the message it answers above its text, and asks to reply or quote from its actions", async () => {
        const reply = {
            ...agentMessage,
            replyTo: {
                id: "01JCCCCCCCCCCCCCCCCCCCCCCC",
                authorName: "Grace",
                text: "Run the tests",
                isByViewer: false,
            },
        };
        const message = draw({ message: reply, showsName: false });

        expect(message.get("[data-chat-reply-to]").text()).toContain("Reply to Grace");
        expect(message.find("[data-to-viewer]").exists()).toBe(false);
        expect(message.get("[data-chat-reply-to]").text()).toContain("Run the tests");

        await message.get("[data-chat-control='reply']").trigger("click");
        await message.get("[data-chat-control='quote']").trigger("click");
        await flushPromises();

        expect(message.emitted("reply")).toHaveLength(1);
        expect(message.emitted("quote")).toHaveLength(1);
    });

    it.each([
        ["waiting", "Waiting for the agent", 1],
        ["delivered", "Delivered", 1],
        ["read", "Read", 2],
        ["replied", "Answered", 2],
    ])("says in its controls how far your own message has come: %s", (state, label, signs) => {
        const message = draw({
            message: { ...agentMessage, isByViewer: true, delivery: { state, label, isRead: signs === 2 } },
            showsName: false,
        });
        const delivery = message.get("[data-chat-message-actions] [data-chat-delivery]");

        expect(delivery.attributes("data-chat-delivery")).toBe(state);
        expect(delivery.attributes("aria-label")).toBe(label);
        expect(delivery.findAll("svg")).toHaveLength(signs);
    });

    it("lists the files given with it, each a download with dots named after it", () => {
        const attachment = {
            id: "01JDDDDDDDDDDDDDDDDDDDDDDD",
            name: "notes.txt",
            size: "12 B",
            href: "/chats/c1/uploads/u1",
            contextMenu: { mark: "chat.file/01JDDDDDDDDDDDDDDDDDDDDDDD" },
            isImage: false,
        };
        const message = draw({ message: { ...agentMessage, attachments: [attachment] }, showsName: false });
        const link = message.get("[data-chat-attachment]");

        expect(link.text()).toContain("notes.txt");
        expect(link.attributes("href")).toBe("/chats/c1/uploads/u1");
        expect(link.attributes("download")).toBeDefined();
        expect(message.get("[data-chat-attachments] [data-item-menu]").attributes("data-context-menu")).toBe(
            attachment.contextMenu!.mark,
        );
    });

    it("shows an image it was given as the image, opening it whole when pressed", () => {
        const image = {
            id: "01JDDDDDDDDDDDDDDDDDDDDDDE",
            name: "screen.png",
            size: "40 KB",
            href: "/chats/c1/uploads/u2",
            contextMenu: { mark: "chat.file/01JDDDDDDDDDDDDDDDDDDDDDDE" },
            isImage: true,
        };
        const message = draw({ message: { ...agentMessage, attachments: [image] }, showsName: false });

        expect(message.get("[data-chat-attachment-image] img").attributes("src")).toBe(image.href);
        expect(message.find("[data-chat-attachment]").exists()).toBe(false);
    });

    it("shows its reactions and asks to react from its picker", async () => {
        const reacted = { ...agentMessage, reactions: [{ reaction: "👍", count: 2, isViewers: true }] };
        const message = draw({ message: reacted, showsName: false });

        expect(message.get("[data-chat-reaction='👍']").text()).toContain("2");
        await message.get("[data-chat-control='react']").trigger("click");
        await message.get("[data-chat-reaction-choice='🎉']").trigger("click");
        await flushPromises();

        expect(message.emitted("react")).toEqual([["🎉"]]);
    });

    it("puts its controls back at a press beside its picker and at Escape", async () => {
        const message = draw({ message: agentMessage, showsName: false });
        const open = () => message.get("[data-chat-control='react']").trigger("click");

        await open();
        await message.get("[data-chat-reaction-choice='👍']").trigger("pointerdown");
        expect(message.find("[data-chat-reaction-choice]").exists()).toBe(true);

        document.body.dispatchEvent(new PointerEvent("pointerdown", { bubbles: true }));
        await flushPromises();
        expect(message.find("[data-chat-reaction-choice]").exists()).toBe(false);

        await open();
        window.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }));
        await flushPromises();
        expect(message.find("[data-chat-reaction-choice]").exists()).toBe(false);
        expect(document.activeElement).toBe(message.get("[data-chat-control='react']").element);
    });

    it("runs the same handlers from its menu as from its toolbar, in the one mounted message the menu opened on", async () => {
        let host: ReturnType<typeof provideMenuHost> | null = null;
        const TwoViews = defineComponent({
            setup: () => {
                host = provideMenuHost();

                return () => [
                    h(ChatMessage, { message: agentMessage, showsName: false, controls: CONTROLS, id: "page" }),
                    h(ChatMessage, { message: agentMessage, showsName: false, controls: CONTROLS, id: "panel" }),
                ];
            },
        });
        const view = mount(hosted(TwoViews), { attachTo: document.body });
        const [page, panel] = view.findAllComponents(ChatMessage);
        const panelElement = panel!.element as HTMLElement;
        const reply = {
            ...control("reply"),
            action: { type: "chat.reply" },
        } as MenuItemData;
        const menu = {
            key: "chat.message",
            subject: agentMessage.id,
            forms: [],
            groups: [{ key: "message", items: [reply] }],
        };

        host!.open(
            { mark: panelElement.dataset.contextMenu!, element: panelElement, opener: panelElement },
            { left: 0, top: 0 },
            menu,
        );
        host!.choose(reply, { choose: () => undefined });
        await flushPromises();

        expect(panelElement.dataset.contextMenu).not.toBe((page!.element as HTMLElement).dataset.contextMenu);
        expect(panel!.emitted("reply")).toHaveLength(1);
        expect(page!.emitted("reply")).toBeUndefined();
    });

    it("says which agent its words were written for", () => {
        const message = { ...agentMessage, writtenFor: { ...agentMessage.author, name: "Best Homie Claude" } };

        const line = draw({ message, showsName: false }).find("[data-chat-written-for]");

        expect(line.text()).toContain("Best Homie Claude");
    });
});
