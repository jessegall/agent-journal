// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import SettingsHeading from "./SettingsHeading.vue";

it("shows its title with its line, and what can be done with the page", async () => {
    const heading = mount(SettingsHeading, { props: { title: "Tunnels", line: "Public address" } });

    expect(heading.get("h2").text()).toBe("Tunnels");
    expect(heading.get("[data-settings-section-line]").text()).toBe("Public address");
    expect(heading.find("[data-settings-end]").exists()).toBe(false);
});
