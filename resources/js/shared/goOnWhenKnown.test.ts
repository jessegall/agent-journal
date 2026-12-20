// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { defineComponent, h, nextTick, ref } from "vue";
import type { NextStepData } from "@generated/types/core";

const goToStep = vi.fn();

vi.mock("@shared/nextStep", () => ({ goToStep }));

const { goOnWhenKnown } = await import("./goOnWhenKnown");

it("goes on once, as soon as the next step is known", async () => {
    const step = ref<NextStepData | null>(null);
    const next = { href: "/setup/ready", dialog: null };

    mount(defineComponent({ setup: () => (goOnWhenKnown(() => step.value), () => h("div")) }));
    expect(goToStep).not.toHaveBeenCalled();

    step.value = next;
    await nextTick();
    step.value = { ...next };
    await nextTick();

    expect(goToStep).toHaveBeenCalledOnce();
    expect(goToStep).toHaveBeenCalledWith(next);
});
