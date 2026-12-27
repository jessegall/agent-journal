// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { nextTick, ref } from "vue";

const reload = vi.fn();
const values = ref<Record<string, unknown>>({});

vi.mock("@shared/useHostValues", () => ({ useHostValues: () => ({ values, reload }) }));

const { default: NewProjectStep } = await import("./NewProjectStep.vue");

const LAYOUT = { title: "New", line: "", options: [], isCentred: false, isWide: false, isFinished: false } as never;
const CHOICE = { value: "https://gitlab.com/ada/Garden.git", label: "gitlab.com/ada/Garden", note: "" };

function openStep() {
    return mount(NewProjectStep, {
        props: { layout: LAYOUT, form: {} as never, createHref: "/new", createdStep: { href: "/", dialog: null } },
        global: { renderStubDefaultSlot: true },
    });
}

describe("NewProjectStep", () => {
    it("asks for the repositories once and shows no choice without them", async () => {
        const step = openStep();

        expect(reload).toHaveBeenCalledExactlyOnceWith(expect.objectContaining({ only: ["repositoryChoices"] }));

        values.value = { repositoryChoices: { choices: [], failure: null } };
        await nextTick();

        expect(step.find("[data-repository-choice]").exists()).toBe(false);
    });

    it("fills in the address of the repository that is chosen and its name", async () => {
        values.value = { repositoryChoices: { choices: [CHOICE], failure: null } };

        const step = openStep();

        step.findComponent({ name: "Select" }).vm.$emit("update:modelValue", CHOICE.value);
        await nextTick();

        expect(step.find<HTMLInputElement>("[data-new-project-remote] input").element.value).toBe(CHOICE.value);
        expect(step.find<HTMLInputElement>("[data-new-project-name] input").element.value).toBe("Garden");
    });
});
