// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import { nextTick } from "vue";
import { translate } from "@shared/translate";
import AddEntry from "./AddEntry.vue";

const FIELDS = [
    { label: "Name", placeholder: "Name" },
    { label: "Command", placeholder: "Command" },
];

describe("a line that adds an entry in place", () => {
    it("gives what is written once every field is filled, and keeps it until it is closed", async () => {
        const view = mount(AddEntry, { props: { label: "Add check", fields: FIELDS } });

        await view.get("[data-add-entry-open]").trigger("click");
        const [name, command] = view.findAll("input");

        await name!.setValue("Tests");
        await name!.trigger("keydown", { key: "Enter" });
        expect(view.emitted("add")).toBeUndefined();

        await command!.setValue(" composer test ");
        await command!.trigger("keydown", { key: "Enter" });

        const [values, close] = view.emitted<[string[], () => void]>("add")![0]!;

        expect(values).toEqual(["Tests", "composer test"]);
        expect(view.findAll("input").map((input) => input.element.value)).toEqual(["Tests", "composer test"]);

        close();
        await nextTick();

        expect(view.find("[data-add-entry]").exists()).toBe(false);
    });

    it("names each field that is empty and puts the cursor in the first", async () => {
        const view = mount(AddEntry, { props: { label: "Add check", fields: FIELDS }, attachTo: document.body });

        await view.get("[data-add-entry-open]").trigger("click");
        expect(view.find("[data-add-entry-missing]").exists()).toBe(false);

        const [name, command] = view.findAll("input");

        await name!.setValue("Tests");
        await name!.trigger("keydown", { key: "Enter" });
        await flushPromises();

        expect(view.findAll("[data-add-entry-missing]").map((note) => note.text())).toEqual([
            translate("core.frontend.add_entry.missing", { field: "Command" }),
        ]);
        expect(document.activeElement).toBe(command!.element);

        view.unmount();
    });

    it("closes on Escape without giving anything", async () => {
        const view = mount(AddEntry, { props: { label: "Add folder", fields: [FIELDS[0]!] } });

        await view.get("[data-add-entry-open]").trigger("click");
        await view.get("[data-add-entry]").trigger("keydown", { key: "Escape" });

        expect(view.find("[data-add-entry]").exists()).toBe(false);
        expect(view.emitted("add")).toBeUndefined();
    });
});
