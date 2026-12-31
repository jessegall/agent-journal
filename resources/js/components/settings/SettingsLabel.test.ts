// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import SettingsLabel from "./SettingsLabel.vue";

it("shows its title with the count, its line, and at the right what can be done", async () => {
    const label = mount(SettingsLabel, {
        props: { title: "Installed", count: 3, line: "Extensions of this journal" },
        slots: { actions: "Add" },
    });

    expect(label.get("h3").text()).toMatch(/^Installed\s+3$/);
    expect(label.get("p").text()).toBe("Extensions of this journal");
    expect(label.get("[data-settings-end]").text()).toBe("Add");

    await label.setProps({ count: 0 });

    expect(label.get("h3").text()).toBe("Installed");
});
