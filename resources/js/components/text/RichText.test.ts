// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import RichText from "./RichText.vue";

describe("RichText", () => {
    it("colours its code and offers the colour scheme once a code block is hovered", async () => {
        const wrapper = mount(RichText, {
            props: { html: '<p>Run:</p><pre><code class="language-sql">SELECT 1</code></pre>' },
            attachTo: document.body,
        });

        await vi.waitFor(() => expect(wrapper.find("code .tok-keyword").exists()).toBe(true));
        await flushPromises();

        expect(wrapper.find(".rich-text").text()).toBe("Run:SELECT 1");
        expect(wrapper.findComponent({ name: "Select" }).exists()).toBe(false);

        await wrapper.find("code").trigger("pointerover");

        expect(wrapper.findComponent({ name: "Select" }).exists()).toBe(true);
        expect(wrapper.find(".rich-text").text()).toBe("Run:SELECT 1");

        wrapper.unmount();
    });

    it("draws a diagram in place of its code, and leaves one it cannot read as its text", async () => {
        const codeOf = (text: string) => `<pre><code class="language-mermaid">${text}</code></pre>`;
        const wrapper = mount(RichText, { props: { html: codeOf("flowchart LR\nA[Call] --&gt; B[Book]") } });

        await flushPromises();

        expect(wrapper.findAll("[data-diagram-step]").map((step) => step.text())).toEqual(["Call", "Book"]);
        expect(wrapper.find("pre").exists()).toBe(false);

        await wrapper.setProps({ html: codeOf("sequenceDiagram\nA-&gt;&gt;B: Hello") });
        await flushPromises();

        expect(wrapper.find("[data-flow-diagram]").exists()).toBe(false);
        expect(wrapper.find("pre").text()).toContain("sequenceDiagram");

        wrapper.unmount();
    });
});
