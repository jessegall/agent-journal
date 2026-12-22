// @vitest-environment happy-dom
import JsonTree from "@components/display/JsonTree.vue";
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";

vi.mock("@inertiajs/vue3", async (load) => ({
    ...(await load<object>()),
    usePage: () => ({ props: { shell } }),
}));

describe("JsonTree", () => {
    it("shows the top level open and folds a nested object open and shut", async () => {
        const tree = mount(JsonTree, {
            props: { heading: "Input", text: JSON.stringify({ command: "ls", options: { all: true, depth: 2 } }) },
        });

        expect(tree.text()).toContain('"command": "ls",');
        expect(tree.text()).toContain("true");

        const nested = tree.findAll("[data-json-branch] button")[1];
        await nested?.trigger("click");

        expect(tree.find("[data-json-count]").text()).toBe("2");
        expect(tree.text()).not.toContain("true");
    });

    it("shows a text that is no JSON as it is", () => {
        const tree = mount(JsonTree, { props: { heading: "Output", text: "plain words" } });

        expect(tree.find("[data-json-branch]").exists()).toBe(false);
        expect(tree.text()).toContain("plain words");
    });
});
