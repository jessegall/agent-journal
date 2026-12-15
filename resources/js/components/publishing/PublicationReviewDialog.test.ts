// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { describe, expect, it, vi } from "vitest";
import { hosted } from "@shared/testing/pageActionHost";

const reload = vi.fn();
const visit = vi.fn();

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<object>()),
    router: {
        reload: (...options: unknown[]) => reload(...options),
        visit: (...options: unknown[]) => visit(...options),
        on: () => () => undefined,
    },
}));

const { default: PublicationReviewDialog } = await import("./PublicationReviewDialog.vue");

const publish = {
    label: "Publish to 1 agent",
    icon: null,
    href: "/actions/publish",
    dialog: null,
    options: [],
    isDrafted: false,
    optionsLabel: null,
    only: [],
    method: "post",
    confirm: null,
    isDownload: false,
    isDangerous: false,
    disabledReason: null,
};

const agent = {
    actorId: "01JA",
    name: "Ada",
    files: [{ path: "skills/deploy/SKILL.md", change: "New", size: "1 KB", lines: "+ # Deploy" }],
    note: null,
    failure: null,
    retry: null,
};

describe("PublicationReviewDialog", () => {
    it("reads the review when it opens and draws each agent once it arrived", async () => {
        reload.mockClear();

        const view = mount(PublicationReviewDialog, { attachTo: document.body });
        const read = reload.mock.calls[0]?.[0];

        expect(read).toMatchObject({ only: ["review"] });
        expect(document.body.querySelector("[data-agent-changes]")).toBeNull();

        await view.setProps({ review: { agents: [agent], publish: null, upToDate: "Every agent is up to date." } });
        read.onSuccess();
        await nextTick();

        expect(document.body.querySelectorAll("[data-agent-changes]")).toHaveLength(1);
        view.unmount();
    });

    it("says every agent is up to date when none would get anything new", async () => {
        reload.mockClear();

        const view = mount(PublicationReviewDialog, { attachTo: document.body });

        await view.setProps({ review: { agents: [], publish: null, upToDate: "Every agent is up to date." } });
        reload.mock.calls[0]?.[0].onSuccess();
        await nextTick();

        expect(document.body.textContent).toContain("Every agent is up to date.");
        view.unmount();
    });

    it("closes once Publish is pressed, so the published changes do not stay on screen", async () => {
        reload.mockClear();

        const onClose = vi.fn();
        const review = { agents: [agent], publish, upToDate: "Every agent is up to date." };
        const view = mount(hosted(PublicationReviewDialog), { attachTo: document.body, props: { review, onClose } });

        reload.mock.calls[0]?.[0].onSuccess();
        await nextTick();

        const buttons = [...document.body.querySelectorAll<HTMLElement>("[role=dialog] button")];

        buttons.find((button) => button.textContent?.trim() === "Publish to 1 agent")?.click();

        expect(visit).toHaveBeenCalledWith("/actions/publish", expect.objectContaining({ method: "post" }));
        expect(onClose).toHaveBeenCalledOnce();
        view.unmount();
    });
});
