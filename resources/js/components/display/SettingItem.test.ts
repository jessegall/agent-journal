// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import SettingItem from "./SettingItem.vue";

it("marks a changed setting beside its title", async () => {
    const row = mount(SettingItem, { props: { title: "Model", changeLabel: "Changed" } });

    expect(row.get("p").text()).toContain("Changed");
    expect(row.classes()).toContain("bg-tone-warn/10");

    await row.setProps({ changeLabel: undefined });

    expect(row.get("p").text()).toBe("Model");
    expect(row.classes()).not.toContain("bg-tone-warn/10");
});
