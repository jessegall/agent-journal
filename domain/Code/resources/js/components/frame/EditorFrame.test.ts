// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { firstLayout, type EditorLayout } from "../../editorLayout";
import type { EditorPanel } from "./editorPanel";

vi.mock("@inertiajs/vue3", () => ({ Link: { template: "<a><slot /></a>" }, usePage: () => ({ props: {} }) }));

const { default: EditorFrame } = await import("./EditorFrame.vue");

const PANELS: EditorPanel[] = [
    { key: "files", place: "left", label: "Files", icon: "folder" },
    { key: "changes", place: "right", label: "Changes", icon: "lines" },
];

function frame() {
    const view = mount(EditorFrame, {
        props: {
            panels: PANELS,
            modelValue: firstLayout(PANELS),
            "onUpdate:modelValue": (layout: EditorLayout) => view.setProps({ modelValue: layout }),
        },
        slots: {
            default: "<p data-code>code</p>",
            panel: `<template #panel="{ panel }"><i>{{ panel }}</i></template>`,
        },
    });

    return view;
}

it("folds and opens a panel from the rail, and the code stays", async () => {
    const view = frame();
    const button = view.get('[data-editor-panel="files"]');

    expect(button.attributes("aria-pressed")).toBe("true");
    expect(view.get('[data-editor-place="left"]').text()).toContain("files");

    await button.trigger("click");

    expect(view.find('[data-editor-place="left"]').exists()).toBe(false);
    expect(button.attributes("aria-pressed")).toBe("false");
    expect(view.find("[data-code]").exists()).toBe(true);

    await button.trigger("click");

    expect(view.find('[data-editor-place="left"]').exists()).toBe(true);
});

it("moves its edges with the arrow keys and gives a place its first size back at a double press", async () => {
    const view = frame();
    const edge = view.get('[role="separator"][aria-orientation="vertical"]');
    const first = view.props("modelValue").left.size;

    await edge.trigger("keydown", { key: "ArrowRight" });

    const wider = view.props("modelValue").left.size ?? 0;

    await edge.trigger("dblclick");

    expect(first).toBeNull();
    expect(wider).toBeGreaterThan(view.props("modelValue").left.size ?? 0);
});
