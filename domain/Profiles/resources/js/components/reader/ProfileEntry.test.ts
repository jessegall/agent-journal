// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ProfileEntry from "./ProfileEntry.vue";

const FIELDS = [
    { label: "Name", placeholder: "Name" },
    { label: "Command", placeholder: "Command" },
];

describe("a line that adds to a profile in place", () => {
    it("gives what is written once every field is filled, and closes", async () => {
        const view = mount(ProfileEntry, { props: { label: "Add check", fields: FIELDS } });

        await view.get("[data-profile-entry-open]").trigger("click");
        const [name, command] = view.findAll("input");

        await name!.setValue("Tests");
        await name!.trigger("keydown", { key: "Enter" });
        expect(view.emitted("add")).toBeUndefined();

        await command!.setValue(" composer test ");
        await command!.trigger("keydown", { key: "Enter" });

        expect(view.emitted("add")).toEqual([[["Tests", "composer test"]]]);
        expect(view.find("[data-profile-entry]").exists()).toBe(false);
    });

    it("closes on Escape without giving anything", async () => {
        const view = mount(ProfileEntry, { props: { label: "Add folder", fields: [FIELDS[0]!] } });

        await view.get("[data-profile-entry-open]").trigger("click");
        await view.get("[data-profile-entry]").trigger("keydown", { key: "Escape" });

        expect(view.find("[data-profile-entry]").exists()).toBe(false);
        expect(view.emitted("add")).toBeUndefined();
    });
});
