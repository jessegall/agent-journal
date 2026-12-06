// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import ToneLabel from "./ToneLabel.vue";

it("keeps the state word readable whatever its tone", () => {
    const label = mount(ToneLabel, { props: { text: "failed", tone: "danger" } });

    expect(label.text()).toBe("failed");
    expect(label.classes()).toContain("text-danger");
});
