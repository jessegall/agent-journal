// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
}));

const { default: Select } = await import("@components/form/Select.vue");

const colors = ["Red", "Green", "Blue"].map((label) => ({ value: label.toLowerCase(), label }));
const fruits = ["Apple", "Banana", "Cherry", "Date", "Elderberry", "Fig", "Grape", "Kiwi", "Lemon"].map((label) => ({
    value: label.toLowerCase(),
    label,
}));

function select(options: readonly { value: string; label: string }[]) {
    return mount(Select<string>, { attachTo: document.body, props: { options, modelValue: null } });
}

function shownLabels(view: ReturnType<typeof select>): string[] {
    return view.findAll('[role="option"]').map((option) => option.text());
}

afterEach(() => {
    document.body.innerHTML = "";
});

describe("Select", () => {
    it("opens a short list without a search field and chooses an option", async () => {
        const view = select(colors);

        await view.get("button").trigger("click");
        await flushPromises();

        expect(view.find('[role="combobox"]').exists()).toBe(false);
        expect(shownLabels(view)).toEqual(["Red", "Green", "Blue"]);

        await view.findAll('[role="option"]')[1].trigger("click");

        expect(view.emitted("update:modelValue")?.[0]).toEqual(["green"]);
        expect(view.get("button").attributes("aria-expanded")).toBe("false");
    });

    it("opens a long list with a search field that narrows it and says when nothing matches", async () => {
        const view = select(fruits);

        await view.get("button").trigger("click");
        await flushPromises();
        const search = view.get('[role="combobox"]');

        await search.setValue("er");

        expect(shownLabels(view)).toEqual(["Cherry", "Elderberry"]);

        await search.setValue("mango");

        expect(shownLabels(view)).toEqual([]);
        expect(view.find("[data-select-no-match]").exists()).toBe(true);
    });

    it("chooses the active option of a search with Enter and forgets the search when it closes", async () => {
        const view = select(fruits);

        await view.get("button").trigger("click");
        await flushPromises();
        await view.get('[role="combobox"]').setValue("gra");
        await view.get('[role="combobox"]').trigger("keydown", { key: "Enter" });

        expect(view.emitted("update:modelValue")?.[0]).toEqual(["grape"]);

        await view.get("button").trigger("click");
        await flushPromises();

        expect(shownLabels(view)).toHaveLength(fruits.length);
    });

    it("stays open while its own list scrolls and closes when the page scrolls", async () => {
        const view = select(fruits);

        await view.get("button").trigger("click");
        await flushPromises();
        view.get("[data-select-options]").element.dispatchEvent(new Event("scroll"));
        await flushPromises();

        expect(view.get("button").attributes("aria-expanded")).toBe("true");

        document.dispatchEvent(new Event("scroll"));
        await flushPromises();

        expect(view.get("button").attributes("aria-expanded")).toBe("false");
    });

    it("closes with Escape and gives the focus back to its button, and closes with Tab", async () => {
        const view = select(colors);
        const button = view.get("button");
        button.element.focus();

        await button.trigger("click");
        await flushPromises();
        await view.get('[role="listbox"]').trigger("keydown", { key: "Escape" });

        expect(button.attributes("aria-expanded")).toBe("false");
        expect(document.activeElement).toBe(button.element);

        await button.trigger("click");
        await flushPromises();
        await button.trigger("keydown", { key: "Tab" });

        expect(button.attributes("aria-expanded")).toBe("false");
    });

    it("closes on a press outside it", async () => {
        const view = select(colors);

        await view.get("button").trigger("click");
        await flushPromises();
        document.body.dispatchEvent(new PointerEvent("pointerdown", { bubbles: true }));
        await flushPromises();

        expect(view.get("button").attributes("aria-expanded")).toBe("false");
    });
});
