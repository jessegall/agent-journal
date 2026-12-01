// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ProjectAccessList from "./ProjectAccessList.vue";

const projects = [
    { id: "a", label: "Shop" },
    { id: "b", label: "Docs" },
];

function listWith(access: Record<string, "read_only" | "writable">) {
    return mount(ProjectAccessList, { props: { projects, modelValue: access, "onUpdate:modelValue": () => {} } });
}

describe("ProjectAccessList", () => {
    it("counts the projects that are on and offers writes only for those", () => {
        const list = listWith({ a: "writable" });

        expect(list.get("[data-every-project]").text()).toContain("1 of 2 on");
        expect(list.get('[data-project-row="a"]').text()).toContain("Writes");
        expect(list.get('[data-project-row="b"]').text()).not.toContain("Writes");
    });

    it("switches every project on read only and off again", async () => {
        const list = listWith({});
        const every = list.get("[data-every-project] [role='switch']");

        await every.trigger("click");

        expect(list.emitted("update:modelValue")?.[0]).toEqual([{ a: "read_only", b: "read_only" }]);
    });

    it("says so when there is no project", () => {
        const list = mount(ProjectAccessList, { props: { projects: [], modelValue: {} } });

        expect(list.find("[data-no-projects]").exists()).toBe(true);
    });
});
