// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import DriverMark from "@components/icon/DriverMark.vue";

const mark = { label: "Claude", markUrl: "/claude.svg", hasBrandColours: true };

describe("DriverMark", () => {
    it("names the driver, and its agent's state when it has one", () => {
        const plain = mount(DriverMark, { props: { mark } });
        const working = mount(DriverMark, { props: { mark, state: "working" as const } });

        expect(plain.get("[role='img']").attributes("aria-label")).toBe("Claude");
        expect(working.get("[role='img']").attributes("title")).toBe("Claude · Working");
        expect(working.get("[role='img']").attributes("data-agent-state")).toBe("working");
    });

    it("marks an agent that failed with a badge", () => {
        const failed = mount(DriverMark, { props: { mark, state: "failed" as const } });

        expect(failed.find("[data-icon-corner]").exists()).toBe(true);
    });
});
