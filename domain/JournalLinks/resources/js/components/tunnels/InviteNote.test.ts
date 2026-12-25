// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { rememberInvite } from "../../composables/waitingInvite";

vi.mock("@inertiajs/vue3", async () => (await import("@shared/testing/inertiaPage")).standInInertia({}));

const { default: InviteNote } = await import("./InviteNote.vue");

describe("the way back to an invite", () => {
    beforeEach(() => sessionStorage.clear());

    it("is not there for somebody who came from no invite", () => {
        expect(
            mount(InviteNote, { props: { isReady: true } })
                .find("[data-invite-note]")
                .exists(),
        ).toBe(false);
    });

    it("leads back once the address is ready, and only once", async () => {
        window.history.replaceState({}, "", "/chats/abc");
        rememberInvite();

        const view = mount(InviteNote, { props: { isReady: false } });

        expect(view.find("[data-back-to-chat]").exists()).toBe(false);

        await view.setProps({ isReady: true });

        expect(view.get("[data-back-to-chat]").attributes("href")).toBe("/chats/abc");

        await view.get("[data-back-to-chat]").trigger("click");

        expect(
            mount(InviteNote, { props: { isReady: true } })
                .find("[data-invite-note]")
                .exists(),
        ).toBe(false);
    });
});
