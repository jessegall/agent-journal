// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { ref } from "vue";

const reload = vi.fn();
const pages: Record<string, ReturnType<typeof ref>> = {};

vi.mock("@inertiajs/vue3", () => ({
    router: { reload: (options: unknown) => reload(options) },
    useProp: (path: string) => ({ value: pages[path] }),
}));

const { default: PhaseTasks } = await import("./PhaseTasks.vue");

function cachedPage(revision: number) {
    return { revision, isRevisionChanged: false, tasks: [], after: null };
}

describe("a phase's tasks", () => {
    beforeEach(() => {
        reload.mockClear();
        pages["phaseTasks.phase1"] = ref(cachedPage(3));
        pages["phaseTasks.phase2"] = ref(cachedPage(5));
    });

    it("reads its tasks again on mount when the heading shows a newer revision than the cached tasks", () => {
        mount(PhaseTasks, { props: { number: "1", revision: 4 }, shallow: true });

        expect(reload).toHaveBeenCalledOnce();
        expect(reload.mock.calls[0][0]).toMatchObject({ only: ["phaseTasks.phase1"], data: { phase: "1", revision: 4 } });
    });

    it("reads again when the heading's revision moves on, and leaves a phase that is current alone", async () => {
        const reordered = mount(PhaseTasks, { props: { number: "1", revision: 3 }, shallow: true });
        mount(PhaseTasks, { props: { number: "2", revision: 5 }, shallow: true });

        expect(reload).not.toHaveBeenCalled();

        await reordered.setProps({ revision: 4 });

        expect(reload).toHaveBeenCalledOnce();
        expect(reload.mock.calls[0][0]).toMatchObject({ only: ["phaseTasks.phase1"] });
    });
});
