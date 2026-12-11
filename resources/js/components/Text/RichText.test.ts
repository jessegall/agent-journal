// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import RichText from "@components/Text/RichText.vue";

describe("rendered Markdown", () => {
    it("shows the safe HTML it is given in the document text styles", () => {
        const view = mount(RichText, { props: { html: "<h2>Purpose</h2><p>Run <code>ls</code>.</p>" } });

        expect(view.classes()).toContain("rich-text");
        expect(view.get("h2").text()).toBe("Purpose");
        expect(view.get("code").text()).toBe("ls");
    });
});
