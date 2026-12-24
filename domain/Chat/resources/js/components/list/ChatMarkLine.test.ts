// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { ChatMarkEntryData } from "@generated/types/chat";
import { shell } from "@shared/testing/shellTesting";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell } }),
    router: { reload: () => undefined },
}));

const { default: ChatMarkLine } = await import("./ChatMarkLine.vue");
const { provideMenuHost } = await import("@shared/useContextMenu");

const MARK = {
    id: "m1",
    type: "mark",
    contextMenu: { mark: "chat.mark/m1" },
    text: "Searched the notes",
    icon: "search",
    details: [],
} as unknown as ChatMarkEntryData;

/** The mark line under the shell's menu host. */
function draw() {
    return mount({
        components: { ChatMarkLine },
        setup: () => provideMenuHost(),
        template: '<ChatMarkLine :mark="mark" />',
        data: () => ({ mark: MARK }),
    });
}

describe("ChatMarkLine", () => {
    it("carries its menu's mark on the line itself, has dots named after it, and still opens its dialog on a click", async () => {
        const view = draw();
        const line = view.get("[data-chat-mark]");

        await line.trigger("click");

        expect(line.attributes("data-context-menu")).toBe("chat.mark/m1");
        expect(view.get("[data-item-menu]").attributes("aria-label")).toBe("More actions for Searched the notes");
        expect(view.findComponent(ChatMarkLine).emitted("open")).toHaveLength(1);
    });
});
