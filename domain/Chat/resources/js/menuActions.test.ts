// @vitest-environment happy-dom
import { describe, expect, it, vi } from "vitest";
import { MenuBinding, provideMenuCapability, MenuSubjectChanged } from "@shared/menuActions";
import executors, { dockWindow } from "./menuActions";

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
