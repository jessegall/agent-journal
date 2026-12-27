// @vitest-environment happy-dom
import { mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import type { HelpToolData, ToolFieldData } from "@/generated/types/core";

vi.mock("@inertiajs/vue3", async () => (await import("@shared/testing/inertiaPage")).standInInertia());

const { default: HelpTool } = await import("./HelpTool.vue");

function field(name: string, changes: Partial<ToolFieldData> = {}): ToolFieldData {
    return {
        name,
        typeLabel: "text",
        isRequired: false,
        isList: false,
        mark: null,
        description: null,
        values: [],
        fields: [],
        choices: [],
        example: { text: `The ${name}`, type: "words" },
        ...changes,
    };
}

const TOOL: HelpToolData = {
    name: "automations_create",
    description: `Creates an automation. Read it with <a href="/help/tools/automations_read">automations_read</a>.`,
    answer: null,
    related: [],
    fields: [
        field("name", { isRequired: true }),
        field("trigger", {
            isRequired: true,
            typeLabel: "one of 2",
            example: null,
            choices: [
                {
                    label: "at",
                    fields: [
                        field("type", { isRequired: true, values: ["at"], example: { text: "at", type: "value" } }),
                        field("time", { isRequired: true }),
                    ],
                },
                {
                    label: "said",
                    fields: [
                        field("type", { isRequired: true, values: ["said"], example: { text: "said", type: "value" } }),
                        field("phrase", { isRequired: true }),
                    ],
                },
            ],
        }),
        field("repeat", {
            typeLabel: "1 field",
            example: null,
            fields: [field("every", { example: { text: "1", type: "literal" } })],
        }),
    ],
};

let view: VueWrapper;

beforeEach(() => {
    window.localStorage.clear();
    view = mount(HelpTool, { props: { tool: TOOL } });
});

afterEach(() => view.unmount());

function call(): string {
    return view
        .findAll("[data-tool-call] .call-line")
        .map((line) => line.text())
        .join(" ");
}

it("shows what the tool does with its links, and its fields with how many there are", () => {
    expect(view.get("h1").text()).toBe("automations_create");
    expect(view.get("header a").attributes("href")).toBe("/help/tools/automations_read");
    expect(view.get("h2").text()).toBe("Fields 3");
});

it("gives an example call with only what a call needs, and with everything when asked", async () => {
    expect(call()).toContain(`"name": "The name"`);
    expect(call()).not.toContain("repeat");

    await view.findAll("[data-tool-call] [role=tab]")[1].trigger("click");

    expect(call()).toContain(`"every": 1`);
});

it("shows the fields of the chosen shape, also in the example call", async () => {
    expect(call()).toContain(`"type": "at"`);

    await view.get("[data-tool-field] [role=tab][aria-selected=false]").trigger("click");

    expect(call()).toContain(`"phrase": "The phrase"`);
    expect(call()).not.toContain("time");
});

it("folds the fields inside a field no call needs, until somebody opens it", async () => {
    const fold = view.get("[data-tool-field] [aria-expanded]");

    expect(fold.attributes("aria-expanded")).toBe("false");
    await fold.trigger("click");
    expect(fold.attributes("aria-expanded")).toBe("true");
});
