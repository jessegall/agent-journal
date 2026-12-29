// @vitest-environment happy-dom
import { describe, expect, it, vi } from "vitest";
import { MenuBinding, provideMenuCapability } from "@shared/menuActions";
import executors, { chatMessage, dockedCard } from "./menuActions";

describe("the message actions", () => {
    it("run on the message the menu is bound to, with the reaction the action holds", () => {
        const nameOf = (value: string) => value;
        const controls = { reply: vi.fn(), quote: vi.fn(), edit: vi.fn(), copy: vi.fn(), react: vi.fn(), nameOf };
        const binding = new MenuBinding({
            key: "chat.message",
            subject: "m1",
            capabilities: [provideMenuCapability(chatMessage, controls)],
        });
        const context = { binding } as never;

        executors["chat.reply"].execute({ type: "chat.reply" } as never, context);
        executors["chat.quote"].execute({ type: "chat.quote" } as never, context);
        executors["chat.copy"].execute({ type: "chat.copy" } as never, context);
        executors["chat.react"].execute({ type: "chat.react", reaction: "🎉" } as never, context);

        expect(controls.reply).toHaveBeenCalledOnce();
        expect(controls.quote).toHaveBeenCalledOnce();
        expect(controls.copy).toHaveBeenCalledOnce();
        expect(controls.react).toHaveBeenCalledWith("🎉");
    });
});

describe("deleting a message", () => {
    it("reads again only the values of the conversation the message stands in", () => {
        const nameOf = (value: string) => `openConversations.chat.${value}`;
        const controls = { reply: vi.fn(), quote: vi.fn(), edit: vi.fn(), copy: vi.fn(), react: vi.fn(), nameOf };
        const choose = vi.fn();
        const binding = new MenuBinding({
            key: "chat.message",
            subject: "m1",
            capabilities: [provideMenuCapability(chatMessage, controls)],
        });
        const context = { binding, pageActions: { choose }, forms: [] } as never;
        const page = { href: "/delete", only: ["newestEntries"] };

        executors["chat.delete"].execute({ type: "chat.delete", page } as never, context);

        expect(choose).toHaveBeenCalledWith({ ...page, only: ["openConversations.chat.newestEntries"] }, []);
    });
});

describe("the action of a docked card", () => {
    it("shows the card the menu is bound to in a window", () => {
        const showInWindow = vi.fn();
        const binding = new MenuBinding({
            key: "chat.dock-card",
            subject: "d1",
            capabilities: [provideMenuCapability(dockedCard, { showInWindow })],
        });

        executors["chat.show-in-window"].execute({ type: "chat.show-in-window" } as never, { binding } as never);

        expect(showInWindow).toHaveBeenCalledOnce();
    });
});
