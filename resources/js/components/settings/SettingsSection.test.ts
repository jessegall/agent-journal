// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import SettingsSection from "./SettingsSection.vue";

it("shows its title with how many it holds, and its actions beside it", () => {
    const part = mount(SettingsSection, {
        props: { title: "Installed", count: 3, line: "Extensions of this journal" },
        slots: { default: "Recipes", actions: "Add" },
    });

    expect(part.get("h3").text()).toMatch(/^Installed\s+3$/);
    expect(part.get("[data-settings-label]").text()).toContain("Extensions of this journal");
    expect(part.get("[data-settings-end]").text()).toBe("Add");
    expect(part.text()).toContain("Recipes");
});

it("shows only what it holds without a title, and no count of nothing", async () => {
    const part = mount(SettingsSection, { props: { count: 0 }, slots: { default: "Recipes" } });

    expect(part.text()).toBe("Recipes");

    await part.setProps({ title: "Installed" });

    expect(part.get("h3").text()).toBe("Installed");
});
