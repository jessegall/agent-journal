// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    usePage: () => ({ props: {} }),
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

function highlighted(view: ReturnType<typeof select>): string[] {
    return view.findAll('[role="option"][data-highlighted]').map((option) => option.text());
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

    it("says which option is chosen, and gives one that opens a dialog no circle", async () => {
        const dialog = { url: "/colors/new" } as never;
        const view = mount(Select<string>, {
            attachTo: document.body,
            props: { options: [...colors, { value: "new", label: "New color", dialog }], modelValue: "green" },
        });

        await view.get("button").trigger("click");
        await flushPromises();

        const options = view.findAll('[role="option"]');

        expect(options.map((option) => option.attributes("aria-selected"))).toEqual([
            "false",
            "true",
            "false",
            "false",
        ]);
        expect(options.map((option) => option.find("[data-choice-mark]").exists())).toEqual([true, true, true, false]);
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

    it("keeps one highlighted row, moved alike by the pointer and the keys, and wraps at the ends", async () => {
        const view = select(colors);
        const button = view.get("button");

        await button.trigger("click");
        await flushPromises();
        await view.findAll('[role="option"]')[2].trigger("mouseenter");

        expect(highlighted(view)).toEqual(["Blue"]);

        await button.trigger("keydown", { key: "ArrowDown" });

        expect(highlighted(view)).toEqual(["Red"]);

        await button.trigger("keydown", { key: "End" });

        expect(highlighted(view)).toEqual(["Blue"]);
    });

    it("draws an option's icon and line, finds it by its line and marks the chosen one", async () => {
        const projects = [
            { value: "", label: "No project", note: "Start without", icon: "dash" as const },
            ...fruits.map((fruit) => ({ ...fruit, note: `${fruit.value} source`, icon: "branch" as const })),
        ];
        const view = mount(Select<string>, {
            attachTo: document.body,
            props: { options: projects, modelValue: "fig" },
        });

        expect(view.get("[data-select-field]").text()).toContain("fig source");

        await view.get("button").trigger("click");
        await flushPromises();
        await view.get('[role="combobox"]').setValue("kiwi source");

        expect(view.findAll('[role="option"]')).toHaveLength(1);
        expect(view.get("[data-select-option-note]").text()).toBe("kiwi source");

        await view.get('[role="combobox"]').setValue("");

        const chosen = view.findAll('[role="option"]').find((option) => option.text().startsWith("Fig"));

        expect(chosen?.find(".font-medium").exists()).toBe(true);
    });

    it("asks the server once typing stops, and keeps showing the chosen one that the answer leaves out", async () => {
        vi.useFakeTimers();
        const view = mount(Select<string>, {
            attachTo: document.body,
            props: { options: colors, modelValue: "green", searchesServer: true },
        });

        await view.get("button").trigger("click");
        await view.get('[role="combobox"]').setValue("re");

        expect(shownLabels(view)).toEqual(["Red", "Green", "Blue"]);

        vi.runAllTimers();
        await view.setProps({ options: colors.slice(0, 1) });

        expect(view.emitted("search")).toEqual([["re"]]);
        expect(shownLabels(view)).toEqual(["Red"]);
        expect(view.get("[data-select-field]").text()).toContain("Green");

        vi.useRealTimers();
    });
});
