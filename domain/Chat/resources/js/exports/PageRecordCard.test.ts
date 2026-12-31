// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import { shell } from "@shared/testing/shellTesting";
import type { RecordCardData } from "@generated/types/chat";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell } }),
    router: { reload: () => undefined },
    Link: defineComponent({
        props: ["href"],
        setup:
            (props, { slots }) =>
            () =>
                h("a", { href: props.href }, slots),
    }),
}));

const Body = defineComponent({
    emits: ["changed"],
    setup:
        (_, { emit }) =>
        () =>
            h("button", { "data-body": "", onClick: () => emit("changed") }, "Answer"),
});
vi.mock("@layouts/pageComponents", () => ({ pageComponent: () => Body }));

const { default: PageRecordCard } = await import("./PageRecordCard.vue");
const { menuHosted } = await import("@shared/testing/pageActionHost");

const card: RecordCardData = {
    label: "Question 3",
    title: "Release it?",
    icon: "speech",
    badge: { label: "Open", tone: "waiting", href: null },
    status: "waiting",
    href: "/questions/3",
    body: { owner: "Questions", path: "exports/QuestionCardBody" },
    contextMenu: null,
    iconStatus: null,
    action: null,
    isActionForWriters: false,
};

describe("PageRecordCard", () => {
    it("draws the card with the part of its domain and none of the dock's controls, and says it changed", async () => {
        const shown = mount(menuHosted(PageRecordCard), { props: { card } });

        expect(shown.text()).toContain("Release it?");
        expect(shown.find("[data-dock-close]").exists()).toBe(false);
        expect(shown.find("[data-record-card-toggle]").exists()).toBe(false);

        await shown.get("[data-body]").trigger("click");

        expect(shown.findComponent(PageRecordCard).emitted("changed")).toHaveLength(1);
    });
});
