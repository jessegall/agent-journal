// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";

const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    router: { reload: (options: unknown) => reload(options) },
}));

const { default: ScriptTemplatePicker } = await import("./ScriptTemplatePicker.vue");

const texts = {
    loadTemplate: "Start from an example",
    savedTemplates: "Saved",
    builtInTemplates: "Examples",
    templateSearch: "Search",
    noTemplates: "No templates",
    loadingTemplates: "Loading",
    previousTemplates: "Previous",
    nextTemplates: "Next",
    appendTemplate: "Add below",
    replaceTemplate: "Replace",
};

const choices = {
    saved: {
        data: [{ key: "saved-review", name: "My review", description: "A saved script" }],
        meta: { prev_page_url: null, next_page_url: "/scripts?template_page=2" },
        links: [],
    },
    examples: [
        { key: "review-tree", name: "Review a working tree", description: "Beginner" },
        { key: "incident", name: "Work through an incident", description: "Expert" },
    ],
};

function picker() {
    return mount(ScriptTemplatePicker, { attachTo: document.body, props: { choices, texts, busy: false, error: "" } });
}

function option(label: string): HTMLElement {
    const options = Array.from(document.body.querySelectorAll<HTMLElement>('[role="option"]'));

    return options.find((element) => element.textContent?.includes(label)) as HTMLElement;
}

function button(label: string): HTMLButtonElement {
    const buttons = Array.from(document.body.querySelectorAll<HTMLButtonElement>("button"));

    return buttons.find((element) => element.textContent?.trim() === label) as HTMLButtonElement;
}

afterEach(() => {
    reload.mockReset();
    document.body.innerHTML = "";
});

describe("ScriptTemplatePicker", () => {
    it("reads the template choices when it opens and lists the saved scripts and the examples", async () => {
        picker();
        await flushPromises();

        expect(reload).toHaveBeenCalledWith(expect.objectContaining({ only: ["templates"] }));
        expect(option("My review")).toBeDefined();
        expect(document.querySelector('a[href="/scripts?template_page=2"]')).not.toBeNull();
        expect(option("Review a working tree")).toBeDefined();
        expect(option("Work through an incident")).toBeDefined();
    });

    it("inserts nothing until an example is chosen, then replaces or adds the chosen one", async () => {
        const view = picker();
        await flushPromises();

        expect(button(texts.replaceTemplate).disabled).toBe(true);

        option("Work through an incident").click();
        await flushPromises();
        button(texts.replaceTemplate).click();
        option("Review a working tree").click();
        await flushPromises();
        button(texts.appendTemplate).click();

        expect(view.emitted("insert")).toEqual([
            ["incident", "replace"],
            ["review-tree", "append"],
        ]);
    });
});
