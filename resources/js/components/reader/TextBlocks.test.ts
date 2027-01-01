// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import type { TextBlockData } from "@/generated/types/core";

vi.mock("@inertiajs/vue3", async () => (await import("@shared/testing/inertiaPage")).standInInertia());

const { default: TextBlocks } = await import("./TextBlocks.vue");

/** A code block stands in a page with menus, which none of these need. */
const global = { stubs: { CodeBlock: { props: ["block"], template: "<pre>{{ block.code }}</pre>" } } };

function codeOf(code: string): TextBlockData {
    const menu = { key: "code", subject: "code", groups: [], forms: [] };

    return { html: null, code: { key: "code 1", language: "diagram", firstLine: null, code, menu } };
}

it("draws a diagram, and shows one it cannot read as its code", () => {
    const view = mount(TextBlocks, { props: { blocks: [codeOf("Call -> Book")] }, global });

    expect(view.findAll("[data-diagram-step]")).toHaveLength(2);
    expect(view.find("pre").exists()).toBe(false);

    const wrong = mount(TextBlocks, { props: { blocks: [codeOf("Call then Book")] }, global });

    expect(wrong.find("[data-flow-diagram]").exists()).toBe(false);
    expect(wrong.find("pre").text()).toContain("Call then Book");
});

it("draws a diagram of a text that still grows once something follows it", async () => {
    const view = mount(TextBlocks, { props: { blocks: [codeOf("Call -> Book")], isGrowing: true }, global });

    expect(view.find("[data-flow-diagram]").exists()).toBe(false);

    await view.setProps({ blocks: [codeOf("Call -> Book"), { html: "<p>So it goes.</p>", code: null }] });

    expect(view.find("[data-flow-diagram]").exists()).toBe(true);
});

it("draws a chart, and a grey frame while a growing text is still writing it", async () => {
    const chart = {
        html: null,
        code: {
            key: "code 1",
            language: "chart",
            firstLine: null,
            code: "lines: T\nA | B\n1 | 2\n2 | 3",
            menu: null as never,
        },
    };
    const view = mount(TextBlocks, { props: { blocks: [chart], isGrowing: true } });

    expect(view.find("[data-chart-skeleton]").exists()).toBe(true);

    await view.setProps({ isGrowing: false });

    expect(view.find("[data-chart]").exists()).toBe(true);
    expect(view.find("[data-chart-skeleton]").exists()).toBe(false);
});
