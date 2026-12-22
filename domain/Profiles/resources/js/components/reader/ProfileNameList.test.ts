// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from "vitest";
import { h } from "vue";

const posts: { data: unknown }[] = [];

vi.mock("@inertiajs/vue3", () => ({ router: { post: (_url: string, data: unknown) => posts.push({ data }) } }));

const { mountInProfile } = await import("../../testing/profileHost");
const { default: ProfileNameList } = await import("./ProfileNameList.vue");

const OPTIONS = [
    { value: "tasks_read", label: "tasks_read" },
    { value: "messages_create", label: "messages_create" },
];

function mountList(chosen: string[], allLabel?: string) {
    return mountInProfile(
        ProfileNameList,
        {
            title: "Journal tools",
            chosen,
            options: OPTIONS,
            allLabel,
            changeOf: (values: string[]) => ({ tools: values }),
        },
        { add: () => h("span", { "data-adder": "" }) },
    ).view;
}

describe("a list of what a profile allows", () => {
    beforeEach(() => (posts.length = 0));

    it("allows everything while it is empty, and turning All off opens it to add to without saving", async () => {
        const view = mountList([], "All journal tools");

        expect(view.find("[data-profile-all-line]").exists()).toBe(true);
        expect(view.find("[data-adder]").exists()).toBe(false);

        await view.get("[data-profile-all]").trigger("click");

        expect(view.find("[data-adder]").exists()).toBe(true);
        expect(posts).toEqual([]);
    });

    it("saves an empty list when All is turned on", async () => {
        const view = mountList(["tasks_read"], "All journal tools");

        await view.get("[data-profile-all]").trigger("click");

        expect(posts).toEqual([{ data: { tools: [] } }]);
    });

    it("removes an item at once and keeps the last one of a list that has All", async () => {
        const many = mountList(["tasks_read", "messages_create"], "All journal tools");

        await many.get("[data-profile-item] button").trigger("click");
        expect(posts).toEqual([{ data: { tools: ["messages_create"] } }]);

        const one = mountList(["tasks_read"], "All journal tools");
        expect(one.find("[data-profile-item] button").exists()).toBe(false);
    });

    it("lets a list without All be emptied", async () => {
        const view = mountList(["tasks_read"]);

        await view.get("[data-profile-item] button").trigger("click");

        expect(posts).toEqual([{ data: { tools: [] } }]);
    });
});
