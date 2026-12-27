// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import ListItemIcon from "./ListItemIcon.vue";

it("uses the danger tile colours when asked", () => {
    const tile = mount(ListItemIcon, { props: { name: "refresh", tone: "danger" } });

    expect(tile.classes()).toEqual(expect.arrayContaining(["bg-danger-soft", "border-danger-line", "text-danger"]));
    expect(tile.classes()).not.toContain("bg-chip");
});

it("shows the image of a service in the place of the icon", () => {
    const tile = mount(ListItemIcon, { props: { name: "connections", image: "/integrations/icons/1" } });

    expect(tile.get("[data-site-icon] img").attributes("src")).toBe("/integrations/icons/1");
    expect(tile.find("svg").exists()).toBe(false);
});
