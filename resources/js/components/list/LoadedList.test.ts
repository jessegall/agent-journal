// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import LoadedList from "./LoadedList.vue";

const empty = { icon: "file" as const, title: "No files yet", text: "Files show here" };
const slots = { default: ({ items }: { items: string[] }) => items.join(", ") };

describe("LoadedList", () => {
    it("waits for its items, says when there are none, and hands them on once there are", async () => {
        const list = mount(LoadedList<string>, { props: { items: undefined, empty }, slots });
        expect(list.text()).not.toContain("No files yet");

        await list.setProps({ items: [] });
        expect(list.text()).toContain("No files yet");

        await list.setProps({ items: ["a.txt", "b.txt"] });
        expect(list.text()).toBe("a.txt, b.txt");
    });
});
