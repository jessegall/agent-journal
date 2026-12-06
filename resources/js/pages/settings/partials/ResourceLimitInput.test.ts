// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ResourceLimitInput from "./ResourceLimitInput.vue";

describe("ResourceLimitInput", () => {
    it("moves through normal, warning and excessive shares as a value is entered", async () => {
        const view = mount(ResourceLimitInput, {
            props: {
                item: {
                    key: "agent_memory", label: "Memory", description: "Memory one agent may use at most",
                    text: "4", isEditable: true, isChanged: false, editor: "text", options: [],
                },
                cores: 10,
                memory: 32,
            },
        });
        const input = view.get("input");
        const meter = view.get('[role="meter"]');

        expect(meter.attributes("aria-valuetext")).toBe("13%");
        await input.setValue("28");
        expect(meter.find(".bg-tone-warn").exists()).toBe(true);
        expect(view.emitted("save")).toEqual([["28"]]);

        await input.setValue("48");
        expect(meter.find(".bg-danger").exists()).toBe(true);
        expect(meter.attributes("aria-valuetext")).toBe("150%");
        expect(input.attributes("aria-invalid")).toBe("true");
        expect(view.text()).toContain("More than this computer has");
        expect(view.emitted("save")).toEqual([["28"]]);
    });
});
