// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import TerminalBlock from "@components/display/TerminalBlock.vue";

describe("TerminalBlock", () => {
    it("names its stream above its lines, with rounded corners unless it sits flush", () => {
        const rounded = mount(TerminalBlock, { props: { language: "stdout" }, slots: { default: "1\n2" } });
        const flush = mount(TerminalBlock, {
            props: { language: "stderr", flush: true },
            slots: { default: "failed" },
        });

        expect(rounded.text()).toContain("stdout");
        expect(rounded.get("[data-terminal-block]").classes()).toContain("rounded-field");
        expect(flush.get("[data-terminal-block]").classes()).not.toContain("rounded-field");
        expect(flush.text()).toContain("failed");
    });
});
