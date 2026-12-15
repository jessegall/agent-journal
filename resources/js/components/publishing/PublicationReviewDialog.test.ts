// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { describe, expect, it, vi } from "vitest";

const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    router: { reload: (...options: unknown[]) => reload(...options) },
}));

const { default: PublicationReviewDialog } = await import("./PublicationReviewDialog.vue");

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
});
