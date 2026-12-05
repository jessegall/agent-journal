// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { defineComponent, h, reactive } from "vue";

const props = reactive<Record<string, unknown>>({});

vi.mock("@inertiajs/vue3", () => ({ usePage: () => ({ props }) }));
vi.mock("@shared/protectedView", () => ({ isRevealed: () => true }));
vi.mock("../components/problems/ProblemConsole.vue", () => ({
    default: defineComponent({ setup: () => () => h("div", { "data-stub": "ProblemConsole" }) }),
}));

const { default: ShellSection } = await import("./ShellSection.vue");
const { useShellOverlays } = await import("@shared/shellOverlays");

describe("the problems section of the shell", () => {
    it("gives the owner the console and lets the shell offer problems", () => {
        Object.assign(props, { viewer: { type: "owner", id: "owner" }, problemSummary: { ownerId: "owner" } });

        const view = mount(ShellSection);

        expect(view.find('[data-stub="ProblemConsole"]').exists()).toBe(true);
        expect(useShellOverlays().canOpenProblems.value).toBe(true);
    });

    it("gives an inbox member no console and no problems to offer", () => {
        Object.assign(props, { viewer: { type: "inbox-member", id: "sam" }, problemSummary: undefined });

        const view = mount(ShellSection);

        expect(view.find('[data-stub="ProblemConsole"]').exists()).toBe(false);
        expect(useShellOverlays().canOpenProblems.value).toBe(false);
    });
});
