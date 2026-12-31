// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import SettingsLoading from "./SettingsLoading.vue";

it("keeps the place of as many items as it is given", () => {
    const part = mount(SettingsLoading, { props: { count: 4 } });

    expect(part.attributes("aria-busy")).toBe("true");
    expect(part.findAll("[data-settings-band]")).toHaveLength(4);
});
