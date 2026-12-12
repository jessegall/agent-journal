// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";

vi.mock("@inertiajs/vue3", () => ({
    Link: defineComponent({
        props: ["href"],
        setup:
            (props, { slots }) =>
            () =>
                h("a", { href: props.href }, slots),
    }),
}));

const Body = defineComponent({
    props: ["card"],
    emits: ["changed"],
    setup:
        (props, { emit }) =>
        () =>
            h("button", { onClick: () => emit("changed") }, props.card.title.length),
});
vi.mock("@layouts/pageComponents", () => ({ pageComponent: () => Body }));

const { default: RecordCard } = await import("./RecordCard.vue");

const card = {
    label: "Note 7",
    title: "Write the tests",
    icon: "file" as const,
    badge: { label: "Started", tone: "busy" as const },
    status: "open" as const,
    href: "/notes/7",
};

describe("RecordCard", () => {
    it("shows what the record is called, its title and its status, and leads to its page", () => {
        const shown = mount(RecordCard, { props: { card } });

        expect(shown.text()).toContain("Write the tests");
        expect(shown.get("[data-state-badge]").text()).toBe("Started");
        expect(shown.get("a").attributes("href")).toBe("/notes/7");
        expect(shown.find("button").exists()).toBe(false);
    });

    it("draws the part of its domain and passes on that it changed the record", async () => {
        const body = { owner: "Notes", path: "exports/NoteCardBody" };
        const shown = mount(RecordCard, { props: { card: { ...card, body } } });

        await shown.get("button").trigger("click");

        expect(shown.emitted("changed")).toHaveLength(1);
    });
});
