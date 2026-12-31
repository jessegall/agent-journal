// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import SettingsFact from "./SettingsFact.vue";

it("shows its term with the value beside it", () => {
    const fact = mount(SettingsFact, { props: { term: "Version" }, slots: { default: "48" } });

    expect(fact.get("dt").text()).toBe("Version");
    expect(fact.get("dd").text()).toBe("48");
});
