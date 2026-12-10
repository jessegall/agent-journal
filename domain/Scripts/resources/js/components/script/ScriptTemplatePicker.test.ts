// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { ref } from "vue";

const reload = vi.fn();
const props = { savedTemplates: ref<unknown>(undefined), templateExamples: ref<unknown>(undefined) };

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    router: { reload: (options: unknown) => reload(options) },
    useProp: (name: "savedTemplates" | "templateExamples") => ({ value: props[name] }),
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

function savedPage(page: number, search = "") {
    return {
        search,
        saved: {
            data: [{ key: `saved-${page}`, name: `My review ${page}`, description: "A saved script" }],
            meta: { current_page: page, prev_page_url: null, next_page_url: `/scripts?template_page=${page + 1}` },
            links: [],
        },
    };
}

const examples = [
    { key: "review-tree", name: "Review a working tree", description: "Beginner" },
    { key: "incident", name: "Work through an incident", description: "Expert" },
];

function picker() {
    props.savedTemplates.value = savedPage(1);
    props.templateExamples.value = examples;

    return mount(ScriptTemplatePicker, { attachTo: document.body, props: { texts, busy: false, error: "" } });
}

function option(label: string): HTMLElement | undefined {
    const options = Array.from(document.body.querySelectorAll<HTMLElement>('[role="option"]'));

    return options.find((element) => element.textContent?.includes(label));
}

function button(label: string): HTMLButtonElement {
    const buttons = Array.from(document.body.querySelectorAll<HTMLButtonElement>("button"));

    return buttons.find((element) => element.textContent?.trim() === label) as HTMLButtonElement;
}

afterEach(() => {
    reload.mockReset();
    props.savedTemplates.value = undefined;
    props.templateExamples.value = undefined;
    document.body.innerHTML = "";
});

describe("ScriptTemplatePicker", () => {
    it("reads both template roots when it opens and lists the saved scripts and the examples", async () => {
        picker();
        await flushPromises();

        expect(reload).toHaveBeenCalledWith(
            expect.objectContaining({
                only: ["savedTemplates", "templateExamples"],
                data: { template_search: "", template_page: 1 },
                preserveErrors: true,
            }),
        );
        expect(option("My review 1")).toBeDefined();
        expect(document.querySelector('a[href="/scripts?template_page=2"]')).not.toBeNull();
        expect(option("Review a working tree")).toBeDefined();
        expect(option("Work through an incident")).toBeDefined();
    });

    it("inserts nothing until an example is chosen, then replaces or adds the chosen one", async () => {
        const view = picker();
        await flushPromises();

        expect(button(texts.replaceTemplate).disabled).toBe(true);

        option("Work through an incident")?.click();
        await flushPromises();
        button(texts.replaceTemplate).click();
        option("Review a working tree")?.click();
        await flushPromises();
        button(texts.appendTemplate).click();

        expect(view.emitted("insert")).toEqual([
            ["incident", "replace"],
            ["review-tree", "append"],
        ]);
    });

    it("clears the selection when the saved page changes", async () => {
        picker();
        await flushPromises();
        option("My review 1")?.click();
        await flushPromises();

        expect(button(texts.replaceTemplate).disabled).toBe(false);

        props.savedTemplates.value = savedPage(2);
        await flushPromises();

        expect(button(texts.replaceTemplate).disabled).toBe(true);
    });

    it("clears the selection when the search changes", async () => {
        picker();
        await flushPromises();
        option("Review a working tree")?.click();
        await flushPromises();

        props.savedTemplates.value = savedPage(1, "review");
        await flushPromises();

        expect(button(texts.replaceTemplate).disabled).toBe(true);
    });

    it("clears the selection when the chosen choice is no longer listed", async () => {
        picker();
        await flushPromises();
        option("Work through an incident")?.click();
        await flushPromises();

        props.templateExamples.value = [examples[0]];
        await flushPromises();

        expect(button(texts.replaceTemplate).disabled).toBe(true);
    });

    it("keeps the selection while the same choices stay listed", async () => {
        picker();
        await flushPromises();
        option("Work through an incident")?.click();
        await flushPromises();

        props.savedTemplates.value = savedPage(1);
        await flushPromises();

        expect(button(texts.replaceTemplate).disabled).toBe(false);
    });
});
