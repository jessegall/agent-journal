// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import SettingsName from "./SettingsName.vue";

it("marks a changed setting with a dot in its margin that names the change", async () => {
    const name = mount(SettingsName, { props: { title: "Model", changeLabel: "Changed" } });

    expect(name.get("[data-setting-changed]").text()).toBe("Changed");
    expect(name.get("[data-settings-name]").text()).toBe("Model");

    await name.setProps({ changeLabel: undefined });

    expect(name.find("[data-setting-changed]").exists()).toBe(false);
});

it("is a link with an address, a button that is pressed, and otherwise only words", async () => {
    const name = mount(SettingsName, { props: { title: "Recipes", href: "/settings/recipes" } });

    expect(name.get("a").attributes("href")).toBe("/settings/recipes");

    await name.setProps({ href: null, isButton: true });
    await name.get("button").trigger("click");

    expect(name.emitted("press")).toHaveLength(1);

    await name.setProps({ isButton: false });

    expect(name.find("a, button").exists()).toBe(false);
    expect(name.text()).toBe("Recipes");
});
