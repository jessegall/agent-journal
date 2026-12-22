// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";

const posts: { data: unknown }[] = [];

vi.mock("@inertiajs/vue3", () => ({ router: { post: (_url: string, data: unknown) => posts.push({ data }) } }));
vi.mock("@components/form/QuietSelect.vue", () => ({
    default: defineComponent({
        emits: ["update:modelValue"],
        setup:
            (_props, { emit }) =>
            () =>
                h("button", { "data-choose": "", onClick: () => emit("update:modelValue", "codex") }),
    }),
}));

const { mountInProfile } = await import("../../testing/profileHost");
const { default: ProfilePick } = await import("./ProfilePick.vue");

const DRIVERS = [
    { value: "claude", label: "Claude" },
    { value: "codex", label: "Codex" },
];

describe("a choice of what a profile runs on", () => {
    beforeEach(() => (posts.length = 0));

    it("saves the new driver alone, so the server brings its model and effort", async () => {
        const view = mountInProfile(ProfilePick, {
            name: "driver",
            label: "Driver",
            value: "claude",
            options: DRIVERS,
        }).view;

        await view.get("[data-choose]").trigger("click");

        expect(posts).toEqual([{ data: { driver: "codex" } }]);
    });

    it("saves nothing when the same value is chosen", async () => {
        const view = mountInProfile(ProfilePick, {
            name: "driver",
            label: "Driver",
            value: "codex",
            options: DRIVERS,
        }).view;

        await view.get("[data-choose]").trigger("click");

        expect(posts).toEqual([]);
    });
});
