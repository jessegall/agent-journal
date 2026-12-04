// @vitest-environment happy-dom
import { enableAutoUnmount, flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import RemoveChatDialog from "./RemoveChatDialog.vue";

const { visit } = vi.hoisted(() => ({ visit: vi.fn() }));

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    usePage: () => ({ props: { viewer: { id: "owner" } } }),
    router: { visit },
}));

enableAutoUnmount(afterEach);

describe("RemoveChatDialog", () => {
    it("opens on Cancel, closes on it without removing, and removes the chosen inbox only when confirmed", async () => {
        const dialog = mount(RemoveChatDialog, {
            attachTo: document.body,
            props: { inboxId: "chat-to-remove", agentIds: ["agent"] },
        });
        await flushPromises();

        const cancel = document.querySelector<HTMLButtonElement>("[data-cancel-chat-removal]");
        expect(document.activeElement).toBe(cancel);
        cancel?.click();
        await flushPromises();
        expect(visit).not.toHaveBeenCalled();
        expect(dialog.emitted("close")).toHaveLength(1);

        document.querySelector<HTMLButtonElement>("[data-confirm-chat-removal]")?.click();

        expect(visit).toHaveBeenCalledWith(
            { url: "/chat/chats/remove", method: "post" },
            expect.objectContaining({ data: { inboxId: "chat-to-remove" } }),
        );
    });
});
