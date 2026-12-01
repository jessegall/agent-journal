// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import { defineComponent, h, ref } from "vue";
import type { ProjectLocationData } from "@library/CoreTypes";
import FilesChoice from "./FilesChoice.vue";

function project(sourceId: string, label: string, hasWorktree: boolean): ProjectLocationData {
    return {
        sourceType: "binding",
        sourceId,
        label,
        environment: "Main",
        machine: "Owner laptop",
        isReady: true,
        hasWorktree,
        modes: hasWorktree ? ["direct", "worktree"] : ["direct"],
        refusal: null,
        worktreeRefusal: hasWorktree ? null : "Not a Git folder.",
        containerRefusal: null,
    } as unknown as ProjectLocationData;
}

const gitProject = project("binding-1", "Shop", true);
const plainProject = project("binding-2", "Notes", false);

/** The choice in a host that keeps its mode and Allow writes, as the New chat dialog does. */
function choiceFor(location: ProjectLocationData | null, asksWrites = true) {
    const chosen = ref(location);
    const mode = ref<"direct" | "worktree" | null>(null);
    const writesDirectly = ref(false);
    const view = mount(
        defineComponent({
            setup: () => () =>
                h(FilesChoice, {
                    location: chosen.value,
                    agentName: "Agent 4",
                    disabled: false,
                    asksWrites,
                    mode: mode.value,
                    writesDirectly: writesDirectly.value,
                    "onUpdate:mode": (value: "direct" | "worktree" | null) => (mode.value = value),
                    "onUpdate:writesDirectly": (value: boolean) => (writesDirectly.value = value),
                }),
        }),
    );

    return { view, chosen, mode, writesDirectly };
}

describe("the Files choice", () => {
    it("chooses Worktree on a project with a Git commit, its own branch in the line under it", async () => {
        const { view, mode } = choiceFor(gitProject);
        await view.vm.$nextTick();

        expect(mode.value).toBe("worktree");
        expect(view.get('[data-segment="worktree"]').attributes("aria-checked")).toBe("true");
        expect(view.get('[data-files-line="worktree"]').text()).toBe(
            "Its own branch, journal/agent-4, in the project's .journal folder.",
        );
    });

    it("chooses Project files where no worktree can be made, with Worktree disabled and its reason", async () => {
        const { view, mode } = choiceFor(plainProject);
        await view.vm.$nextTick();

        expect(mode.value).toBe("direct");
        expect(view.get('[data-segment="worktree"]').attributes("disabled")).toBeDefined();
        expect(view.get('[data-segment="worktree"]').attributes("title")).toBe("Not a Git folder.");
        expect(view.get("[data-worktree-refusal]").text()).toBe("Not a Git folder.");
        expect(view.get('[data-files-line="direct"]').text()).toBe(
            "Works in Notes itself: its edits and yours are the same files.",
        );
    });

    it("keeps Allow writes off until it is turned on", async () => {
        const { view, writesDirectly } = choiceFor(plainProject);
        await view.vm.$nextTick();

        expect(view.get('[role="switch"]').attributes("aria-checked")).toBe("false");
        await view.get('[role="switch"]').trigger("click");

        expect(writesDirectly.value).toBe(true);
    });

    it("asks nothing about writes where the place chooses read only or writes itself", async () => {
        const { view } = choiceFor(plainProject, false);
        await view.vm.$nextTick();

        expect(view.find("[data-allow-writes]").exists()).toBe(false);
    });

    it("applies the default again and turns Allow writes off when the project changes", async () => {
        const { view, chosen, mode, writesDirectly } = choiceFor(plainProject);
        await view.vm.$nextTick();
        await view.get('[role="switch"]').trigger("click");

        chosen.value = gitProject;
        await view.vm.$nextTick();
        await view.vm.$nextTick();

        expect(mode.value).toBe("worktree");
        expect(writesDirectly.value).toBe(false);
    });

    it("is shown but disabled until a project is chosen, with nothing chosen yet", async () => {
        const { view, mode } = choiceFor(null);
        await view.vm.$nextTick();

        expect(mode.value).toBeNull();
        expect(view.findAll("[data-segment]").every((segment) => segment.attributes("disabled") !== undefined)).toBe(
            true,
        );
        expect(view.find("[data-files-line]").exists()).toBe(false);
    });
});
