// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import { h } from "vue";
import CodeBlock from "@components/Text/CodeBlock.vue";

describe("CodeBlock", () => {
    it("preserves selection markup and text offsets while framing the source", () => {
        const view = mount(CodeBlock, {
            props: { framed: true },
            slots: { default: () => h("span", { "data-line": 7 }, "  exact text") },
        });

        expect(view.get("pre").classes()).toContain("bg-code-bg");
        expect(view.get('code [data-line="7"]').element.textContent).toBe("  exact text");
    });
});
