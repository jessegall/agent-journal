// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import type { TextBlockData } from "@/generated/types/core";

vi.mock("@inertiajs/vue3", async () => (await import("@shared/testing/inertiaPage")).standInInertia());

const { default: TextBlocks } = await import("./TextBlocks.vue");

function codeOf(code: string): TextBlockData {
    return { html: null, code: { key: "code 1", language: "diagram", code, menu: { key: "code", groups: [] } } };
}

it("draws a diagram, and shows one it cannot read as its code", () => {
    const view = mount(TextBlocks, { props: { blocks: [codeOf("Call -> Book")] } });

    expect(view.findAll("[data-diagram-step]")).toHaveLength(2);
    expect(view.find("[data-code-block]").exists()).toBe(false);

    const wrong = mount(TextBlocks, { props: { blocks: [codeOf("Call then Book")] } });

    expect(wrong.find("[data-flow-diagram]").exists()).toBe(false);
    expect(wrong.find("[data-code-block]").text()).toContain("Call then Book");
});

it("draws a diagram of a text that still grows once something follows it", async () => {
    const view = mount(TextBlocks, { props: { blocks: [codeOf("Call -> Book")], isGrowing: true } });

    expect(view.find("[data-flow-diagram]").exists()).toBe(false);

    await view.setProps({ blocks: [codeOf("Call -> Book"), { html: "<p>So it goes.</p>", code: null }] });

    expect(view.find("[data-flow-diagram]").exists()).toBe(true);
});
