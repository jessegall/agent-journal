// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import type { PublicationReviewData } from "@/generated/types/core";
import { pageAction } from "@shared/testing/made";

const visit = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
    router: { visit, reload: vi.fn(), replaceProp: vi.fn() },
    usePage: () => ({ url: "/skills", props: {} }),
}));

vi.mock("@components/dialog/OpenedDialog.vue", () => ({
    default: defineComponent({
        setup:
            (_, { slots }) =>
            () =>
                h("div", [slots.default?.(), slots.actions?.()]),
    }),
}));

const { providePageActions } = await import("@shared/usePageActions");
const { default: PublicationReviewDialog } = await import("./PublicationReviewDialog.vue");

const content: PublicationReviewData = {
    agents: [],
    upToDate: "Every agent has the newest instructions and skills.",
    publish: pageAction({ label: "Publish to 1 agent", href: "/publications", only: ["review"] }),
} as PublicationReviewData;

describe("the review of what publishing changes", () => {
    it("publishes with one press", async () => {
        const view = mount(
            defineComponent(() => {
                providePageActions();

                return () => h(PublicationReviewDialog, { content });
            }),
        );

        await view.get("button").trigger("click");

        expect(visit).toHaveBeenCalledTimes(1);
        expect(visit).toHaveBeenCalledWith("/publications", expect.objectContaining({ method: "post" }));
    });
});
