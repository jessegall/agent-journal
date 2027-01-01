// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import type { UseExampleData } from "@generated/types/automation";

const posts = vi.hoisted(() => [] as { href: string; values: Record<string, unknown> }[]);

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
    useForm: () => {
        let read = (): Record<string, unknown> => ({});

        const form = {
            processing: false,
            errors: {},
            transform: (given: typeof read) => {
                read = given;

                return form;
            },
            post: (href: string) => posts.push({ href, values: read() }),
        };

        return form;
    },
}));

vi.mock("@components/dialog/OpenedDialog.vue", () => ({
    default: defineComponent({
        setup:
            (_props, { slots }) =>
            () =>
                h("div", [slots.default?.({}), slots.secondary?.(), slots.actions?.()]),
    }),
}));

const { default: UseExampleDialog } = await import("./UseExampleDialog.vue");

const CONTENT = {
    examples: ["tests", "plan", "notes"].map((key) => ({ key, name: key, when: "Fridays", action: "Send a message" })),
    obstacles: { tests: "Needs a project" },
    places: [{ place: "inbox:1", label: "Homepage" }],
    place: "inbox:1",
    createHref: "/actions/CreateExampleAutomationsCommand",
} as unknown as UseExampleData;

beforeEach(() => void posts.splice(0));

it("ticks every example but the one that lacks something, and says what that is", () => {
    const view = mount(UseExampleDialog, { props: { content: CONTENT } });
    const ticks = view.findAll<HTMLInputElement>("input[type=checkbox]").map(({ element }) => element);

    expect(ticks.map(({ checked }) => checked)).toEqual([false, true, true]);
    expect(ticks.map(({ disabled }) => disabled)).toEqual([true, false, false]);
    expect(view.get("[data-example-obstacle]").text()).toBe("Needs a project");
    expect(view.get("[data-create-examples]").text()).toBe("Create 2");
});

it("sends only what is still ticked, for the chosen chat", async () => {
    const view = mount(UseExampleDialog, { props: { content: CONTENT } });

    await view.get('[data-example-choice="plan"] input').setValue(false);
    await view.get("[data-create-examples]").trigger("click");

    expect(posts).toHaveLength(1);
    expect(posts[0].href).toBe(CONTENT.createHref);
    expect(posts[0].values).toMatchObject({ place: "inbox:1", examples: ["notes"] });
});

it("cannot create without a chat or a tick", async () => {
    const view = mount(UseExampleDialog, { props: { content: { ...CONTENT, place: null } } });

    expect(view.get("[data-create-examples]").attributes("disabled")).toBeDefined();
});
