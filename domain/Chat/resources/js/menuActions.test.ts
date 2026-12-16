// @vitest-environment happy-dom
import { describe, expect, it, vi } from "vitest";
import { MenuBinding, provideMenuCapability, MenuSubjectChanged } from "@shared/menuActions";
import executors, { chatMessage, dockWindow } from "./menuActions";

describe("chat.window", () => {
    it("hands each operation to the card or window the menu was opened on, and refuses another card", () => {
        const apply = vi.fn();
        const binding = new MenuBinding({
            key: "chat.dock-card",
            subject: "card-1",
            capabilities: [provideMenuCapability(dockWindow, { apply })],
        });
        const context = { binding } as never;

        for (const operation of ["fold", "expand", "undock", "dock-back", "move", "resize"] as const) {
            executors["chat.window"].execute({ type: "chat.window", cardId: "card-1", operation } as never, context);
        }

        expect(apply.mock.calls.map((call) => call[0])).toEqual([
            "fold",
            "expand",
            "undock",
            "dock-back",
            "move",
            "resize",
        ]);
        expect(() =>
            executors["chat.window"].execute(
                { type: "chat.window", cardId: "card-2", operation: "fold" } as never,
                context,
            ),
        ).toThrow(MenuSubjectChanged);
    });
});

describe("the message actions", () => {
    it("run on the message the menu is bound to, with the reaction the action holds", () => {
        const controls = { reply: vi.fn(), quote: vi.fn(), copy: vi.fn(), react: vi.fn() };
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
