// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";

const withdraw = vi.hoisted(() => vi.fn());

vi.mock("@inertiajs/vue3", () => ({ useForm: () => ({ delete: withdraw }) }));
vi.mock("@shared/useHostValues", () => ({ useHostValues: () => ({ reload: vi.fn() }) }));
vi.mock("@shared/nextStep", () => ({ goToStep: vi.fn() }));

const { default: LocalProjectStep } = await import("./LocalProjectStep.vue");

function openStep(isLinked: boolean) {
    return shallowMount(LocalProjectStep, {
        props: {
            layout: {} as never,
            linkCommand: { steps: [], isLinked, cancelHref: "/setup/local" } as never,
            nextStep: { href: "/next", dialog: null },
        },
    });
}

describe("LocalProjectStep", () => {
    beforeEach(() => withdraw.mockClear());

    it("withdraws its project when the step is left before the folder is linked", () => {
        const step = openStep(false);

        expect(withdraw).not.toHaveBeenCalled();

        step.unmount();

        expect(withdraw).toHaveBeenCalledExactlyOnceWith("/setup/local", expect.objectContaining({ async: true }));
    });

    it("keeps a project whose folder was linked while the step stood open", async () => {
        const step = openStep(false);

        await step.setProps({ linkCommand: { steps: [], isLinked: true, cancelHref: "/setup/local" } as never });
        step.unmount();

        expect(withdraw).not.toHaveBeenCalled();
    });
});
