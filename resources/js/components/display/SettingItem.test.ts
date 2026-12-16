// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import SettingItem from "./SettingItem.vue";

it("marks a changed setting with a dot in its margin that names the change", async () => {
    const row = mount(SettingItem, { props: { title: "Model", changeLabel: "Changed" } });

    expect(row.get("[data-setting-changed]").text()).toBe("Changed");
    expect(row.get("p").text()).toBe("Model");

    await row.setProps({ changeLabel: undefined });

    expect(row.find("[data-setting-changed]").exists()).toBe(false);
});

it("marks the words searched for in its title and hint", () => {
    const row = mount(SettingItem, { props: { title: "Steps before", hint: "How many steps", marked: "steps" } });

    expect(row.findAll("[data-highlight]").map((hit) => hit.text())).toEqual(["Steps", "steps"]);
});
