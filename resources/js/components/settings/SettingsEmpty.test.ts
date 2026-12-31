// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import SettingsEmpty from "./SettingsEmpty.vue";

it("says what is missing and offers what adds one", () => {
    const part = mount(SettingsEmpty, {
        props: { title: "No machines yet", line: "Connect one" },
        slots: { default: "Add machine" },
    });

    expect(part.text()).toContain("No machines yet");
    expect(part.text()).toContain("Connect one");
    expect(part.get("[data-settings-end]").text()).toBe("Add machine");
});
