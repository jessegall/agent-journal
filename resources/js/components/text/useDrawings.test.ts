// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", async () => (await import("@shared/testing/inertiaPage")).standInInertia());

const { default: RichText } = await import("./RichText.vue");

it("draws a chart in place of its code, and leaves other code as it is", async () => {
    const chart = '<pre><code class="language-chart">lines: T\nA | B\n1 | 2\n2 | 3</code></pre>';
    const other = '<pre><code class="language-php">$a = 1;</code></pre>';
    const view = mount(RichText, { props: { html: chart + other }, attachTo: document.body });

    await nextTick();

    expect(view.findAll("[data-chart]")).toHaveLength(1);
    expect(view.findAll("pre")).toHaveLength(1);
    view.unmount();
});
