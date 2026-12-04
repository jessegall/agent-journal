// @vitest-environment happy-dom
import { enableAutoUnmount, flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import RemoveChatButton from "./RemoveChatButton.vue";

const { visit } = vi.hoisted(() => ({ visit: vi.fn() }));

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    usePage: () => ({ props: { viewer: { id: "owner" } } }),
    router: { visit },
}));

enableAutoUnmount(afterEach);

describe("RemoveChatButton", () => {
    it("requires a confirmation and sends the selected inbox only after it", async () => {
        const button = mount(RemoveChatButton, {
            attachTo: document.body,
            props: { inboxId: "chat-to-remove", agentIds: ["agent"] },
        });

        await button.get("[data-remove-chat]").trigger("click");
        await flushPromises();
        expect(visit).not.toHaveBeenCalled();
        const cancel = document.querySelector<HTMLButtonElement>("[data-cancel-chat-removal]");
        expect(document.activeElement).toBe(cancel);
        cancel?.click();
        await flushPromises();
        expect(visit).not.toHaveBeenCalled();

        await button.get("[data-remove-chat]").trigger("click");
        await flushPromises();
        document.querySelector<HTMLButtonElement>("[data-confirm-chat-removal]")?.click();

        expect(visit).toHaveBeenCalledWith(
            { url: "/chat/chats/remove", method: "post" },
            expect.objectContaining({ data: { inboxId: "chat-to-remove" } }),
        );
    });
});
